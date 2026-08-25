<?php
/**
 * @package     Shika
 * @subpackage  com_tjlms
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;

if (is_file(__DIR__ . '/../vendor/autoload.php'))
{
	require_once __DIR__ . '/../vendor/autoload.php';
}

/**
 * Helper that extracts raw text from a Knowledge Artefact source and converts it into
 * markdown via the AI model configured in Global Configuration > AI Settings.
 *
 * @since  5.0.2
 */
class TjlmsHelperAiknowledgeartefact
{
	/**
	 * Source types for which text extraction + AI conversion is currently implemented.
	 *
	 * @var  array
	 */
	private $supportedTypes = array('pdf', 'doc', 'existing_content');

	/**
	 * Convert raw content into markdown.
	 *
	 * @param   string  $sourceType     pdf|doc|ppt|audio|video|youtube|existing_content
	 * @param   string  $absSourcePath  Absolute path of the stored source file, empty for youtube/existing_content
	 * @param   string  $sourceUrl      YouTube URL, empty otherwise
	 * @param   string  $rawContent     Raw HTML/text content, used for the "existing course content" source type
	 * @param   string  $title          Title to give the AI as context
	 *
	 * @return  array  array('success' => bool, 'markdown' => string, 'error' => string)
	 *
	 * @since  5.0.2
	 */
	public function convertToMarkdown($sourceType, $absSourcePath = '', $sourceUrl = '', $rawContent = '', $title = '')
	{
		if (!in_array($sourceType, $this->supportedTypes))
		{
			return array(
				'success'  => false,
				'markdown' => '',
				'error'    => 'AI conversion for "' . $sourceType . '" sources is not implemented yet.',
			);
		}

		$text = $sourceType === 'existing_content'
			? $this->cleanHtmlText($rawContent)
			: $this->extractRawText($absSourcePath, $sourceType);

		if ($text === false)
		{
			return array('success' => false, 'markdown' => '', 'error' => 'Could not extract text from the source file.');
		}

		// PDF/DOC text extraction frequently leaves behind invalid UTF-8 byte sequences (broken
		// ligatures, leftover font encoding tables, stray control bytes) that json_encode() fails
		// on silently (returns false, no warning) - which then sends OpenAI an empty/malformed
		// request body instead of the intended JSON payload. Sanitize once here, at the source,
		// rather than only guarding the json_encode() call itself.
		$text = $this->sanitizeExtractedText($text);

		if (trim($text) === '')
		{
			return array('success' => false, 'markdown' => '', 'error' => 'The source file appears to be empty.');
		}

		$tjlmsparams = ComponentHelper::getParams('com_tjlms');
		$aiModel     = $tjlmsparams->get('ai_model', 'openai');
		$apiKey      = trim((string) $tjlmsparams->get('ai_api_key', ''));

		if ($apiKey === '')
		{
			return array(
				'success'  => false,
				'markdown' => '',
				'error'    => 'No AI API key configured. Set one under Global Configuration > AI Settings.',
			);
		}

		if ($aiModel !== 'openai')
		{
			return array(
				'success'  => false,
				'markdown' => '',
				'error'    => 'The configured AI model "' . $aiModel . '" is not supported yet. Please select OpenAI in AI Settings.',
			);
		}

		$llmModel = trim((string) $tjlmsparams->get('ai_llm_model', ''));

		if ($llmModel === '')
		{
			return array(
				'success'  => false,
				'markdown' => '',
				'error'    => 'No LLM Model configured. Set one under Global Configuration > AI Settings.',
			);
		}

		$systemPrompt = trim((string) $tjlmsparams->get('ai_prompt_ka_conversion', ''));

		if ($systemPrompt === '')
		{
			return array(
				'success'  => false,
				'markdown' => '',
				'error'    => 'No Knowledge Artefact conversion prompt configured. Set one under Global Configuration > AI Settings.',
			);
		}

		$userMessage = "[COURSE_TITLE]\n" . ($title !== '' ? $title : 'Untitled') . "\n\n[RAW_CONTENT]\n" . $text;

		return $this->callOpenAiForMaterial($systemPrompt, $userMessage, $llmModel, $apiKey);
	}

	/**
	 * Force extracted text to valid, clean UTF-8 - repairing/dropping any invalid byte sequences
	 * (mb_convert_encoding() from-and-to 'UTF-8' is the standard PHP idiom for this) and stripping
	 * stray control bytes (other than tab/newline/CR) that PDF/DOC extraction sometimes leaves
	 * behind and that have no place in a text/markdown document.
	 *
	 * @param   string  $text
	 *
	 * @return  string
	 *
	 * @since   5.0.7
	 */
	private function sanitizeExtractedText($text)
	{
		$text = (string) $text;

		if (!mb_check_encoding($text, 'UTF-8'))
		{
			$text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
		}

		return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text);
	}

	/**
	 * Strip an HTML/rich-text lesson body down to plain text.
	 *
	 * @param   string  $html  Raw HTML content
	 *
	 * @return  string
	 *
	 * @since  5.0.2
	 */
	private function cleanHtmlText($html)
	{
		$text = strip_tags((string) $html);

		return html_entity_decode($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
	}

	/**
	 * Extract plain text from a stored source file.
	 *
	 * @param   string  $absPath     Absolute path to the file.
	 * @param   string  $sourceType  pdf|doc
	 *
	 * @return  string|false
	 *
	 * @since  5.0.2
	 */
	private function extractRawText($absPath, $sourceType)
	{
		if (!$absPath || !is_file($absPath))
		{
			return false;
		}

		if ($sourceType === 'doc')
		{
			// DOCX = zip; the body lives in word/document.xml. Legacy binary .doc is not supported.
			if (!class_exists('\\ZipArchive'))
			{
				return false;
			}

			$zip = new \ZipArchive;

			if ($zip->open($absPath) !== true)
			{
				return false;
			}

			$xml = $zip->getFromName('word/document.xml');
			$zip->close();

			if ($xml === false)
			{
				return false;
			}

			$xml  = str_replace(['</w:p>', '<w:br/>', '<w:br />'], "\n", $xml);
			$text = strip_tags($xml);

			return html_entity_decode($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
		}

		if ($sourceType === 'pdf')
		{
			if (!class_exists('\\Smalot\\PdfParser\\Parser'))
			{
				return false;
			}

			try
			{
				$parser = new \Smalot\PdfParser\Parser;
				$pdf    = $parser->parseFile($absPath);

				return $pdf->getText();
			}
			catch (\Exception $e)
			{
				return false;
			}
		}

		return false;
	}

	/**
	 * Send the material.md system prompt + raw content to OpenAI Chat Completions.
	 *
	 * @param   string  $systemPrompt  The material.md prompt.
	 * @param   string  $userMessage   Title + [RAW_CONTENT].
	 * @param   string  $model         OpenAI model (e.g. gpt-4o).
	 * @param   string  $apiKey        OpenAI API key.
	 *
	 * @return  array   array('success' => bool, 'markdown' => string, 'error' => string)
	 *
	 * @since  5.0.2
	 */
	private function callOpenAiForMaterial($systemPrompt, $userMessage, $model, $apiKey)
	{
		$payload = json_encode(array(
			'model'       => $model,
			'temperature' => 0.15,
			'max_tokens'  => 8000,
			'messages'    => array(
				array('role' => 'system', 'content' => $systemPrompt),
				array('role' => 'user', 'content' => $userMessage),
			),
		), JSON_INVALID_UTF8_SUBSTITUTE);

		// Belt-and-suspenders: sanitizeExtractedText() should already prevent this, but
		// json_encode() can still fail for other reasons (e.g. max recursion depth) - sending a
		// `false` request body silently produces the confusing "could not parse the JSON body of
		// your request" error straight from OpenAI, so fail clearly here instead.
		if ($payload === false)
		{
			return array('success' => false, 'markdown' => '', 'error' => 'Could not encode the request to OpenAI as JSON.');
		}

		$ch = curl_init('https://api.openai.com/v1/chat/completions');

		curl_setopt_array($ch, array(
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_POST           => true,
			CURLOPT_HTTPHEADER     => array(
				'Content-Type: application/json',
				'Authorization: Bearer ' . $apiKey,
			),
			CURLOPT_POSTFIELDS => $payload,
			CURLOPT_TIMEOUT    => 180,
		));

		$response = curl_exec($ch);
		$curlErr  = curl_error($ch);
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);

		if ($curlErr)
		{
			return array('success' => false, 'markdown' => '', 'error' => $curlErr);
		}

		$decoded = json_decode($response, true);

		if (isset($decoded['error']['message']))
		{
			return array('success' => false, 'markdown' => '', 'error' => 'OpenAI: ' . $decoded['error']['message']);
		}

		if ((int) $httpCode !== 200 || !isset($decoded['choices'][0]['message']['content']))
		{
			return array('success' => false, 'markdown' => '', 'error' => 'Unexpected OpenAI response (HTTP ' . $httpCode . ').');
		}

		$markdown = trim($decoded['choices'][0]['message']['content']);

		if ($markdown === '')
		{
			return array('success' => false, 'markdown' => '', 'error' => 'OpenAI returned empty content.');
		}

		return array('success' => true, 'markdown' => $markdown, 'error' => '');
	}
}
