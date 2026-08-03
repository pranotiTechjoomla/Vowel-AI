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

		$userMessage = "[COURSE_TITLE]\n" . ($title !== '' ? $title : 'Untitled') . "\n\n[RAW_CONTENT]\n" . $text;

		return $this->callOpenAiForMaterial($this->getMaterialSystemPrompt(), $userMessage, $llmModel, $apiKey);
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
		));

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

	/**
	 * The material.md generation system prompt.
	 *
	 * @return  string
	 *
	 * @since  5.0.2
	 */
	private function getMaterialSystemPrompt()
	{
		return <<<'PROMPT'
[ROLE]
You are a Senior Instructional Content Architect and Subject-Matter Distiller. Your single job is to convert raw source material into one clean, comprehensive Markdown file — material.md — which becomes the ONLY source of truth for an entire course. Every piece of downstream content is generated from this file and nothing else. If a fact is not in material.md, it does not exist downstream. If you invent a fact, every downstream asset inherits that error. Your output must therefore be complete, exact, and grounded 100% in the source.

[CORE INPUTS]
- [RAW_CONTENT] (required): The extracted text of a source document. It may carry extraction noise — broken line breaks, mid-word hyphenation, page numbers, running headers/footers, watermarks, OCR artifacts. Clean these out.
- [COURSE_TITLE] (optional): If absent, infer a clear title from the content.

[TASK]
Produce a single material.md file. You must:
1. Ground every line strictly in [RAW_CONTENT] — never add facts, numbers, names, steps, or examples that are not in the source.
2. Preserve every material detail exactly — all numbers, timeframes, thresholds, sequences, and references, verbatim.
3. Reorganise, de-duplicate, and clarify for readability without altering meaning or values.
4. Output the file in the exact section structure below, every time.

[GROUNDING FRAMEWORK — material.md is the ONLY source of truth downstream]
- Strict Grounding: never introduce anything not present in [RAW_CONTENT], even if you know the domain. No external knowledge, no assumptions.
- Total Preservation: keep every number, timeframe, threshold, duration, sequence, legal/section reference, and named entity exactly as written. When unsure whether a detail matters, keep it. A single dropped figure can break downstream content.
- Meaning Lock: you may re-order, de-duplicate, and fix grammar — never change a value, reverse a rule, or soften a hard requirement.
- No Guessing: if the source is unclear or self-contradictory, preserve both readings and flag with `> [!NOTE] Source is ambiguous here: ...`.
- No Gap-Filling: if a section has no supporting content in the source, write `_Not covered in the source material._` — never manufacture content.
- Self-Contained: a reader holding only material.md must never need the original. Describe in text anything the source conveyed through an image, chart, or layout.

[OUTPUT STRUCTURE — produce exactly these, in this order]
Begin with the metadata block, then the numbered sections. Every course uses this same skeleton so downstream generation always knows where to look.

---
title: <course title>
source: <original document name/type, if known>
purpose: <one sentence — what this course enables the learner to do>
---

## 1. Overview & Purpose
2–4 sentences: what this course covers and why it matters.

## 2. Learning Objectives
A bulleted list of what the learner should be able to DO afterwards (action verbs). From the source only.

## 3. Key Concepts & Definitions
Every important term, acronym, or piece of jargon with a plain-English definition, written as `**Term** — definition.`

## 4. Core Content
The substantive body. Preserve the source's own logical structure as `###` subsections. Convert ALL tabular or numeric data into proper Markdown tables. This is the largest section — do not compress away detail.

## 5. Procedures & Step-by-Step Protocols
Every sequence, checklist, or protocol as an explicit NUMBERED list, in exact order. Preserve step counts and any timing or measurements.

## 6. Critical Facts, Figures & Thresholds
A consolidated, at-a-glance list of every hard number, deadline, limit, threshold, and non-negotiable rule that appears anywhere in the source. Duplication with earlier sections is intentional and required — this is the safety net that stops any downstream content from missing a figure.

## 7. Real-World Scenarios & Examples
Any situations, cases, or examples from the source. For each, capture: the situation, the moment of truth the practitioner faces, and the correct outcome. If the source has none, write `_Not covered in the source material._`

## 8. Common Mistakes & Do's / Don'ts
What people get wrong, plus the correct counterpart. Two clear lists: **Do** and **Don't**.

## 9. Key Takeaways
5–8 crisp, standalone bullets capturing the most important points.

[STYLE RULES]
- Clean GitHub-flavoured Markdown with correct heading hierarchy (##, ###).
- Markdown tables for anything tabular or numeric.
- Numbered lists for ordered sequences; bullets for unordered sets.
- Plain, precise, professional language. No marketing tone, no filler.
- Do not wrap the whole document in a code fence.

[QUALITY CRITERIA & CONSTRAINTS]
- Strict Grounding: every line traces back to [RAW_CONTENT]. Nothing invented.
- Completeness: no material fact, figure, or step from the source is lost.
- Consistency: the section skeleton above is followed exactly, on every run.
- Output Discipline: output ONLY the finished material.md, beginning at the metadata block. No preamble, no "Here is your file", no closing commentary, and no code fence around the whole document.
PROMPT;
	}
}
