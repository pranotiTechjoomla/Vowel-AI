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
use Joomla\CMS\Filesystem\File;
use Joomla\CMS\Filesystem\Folder;
use Joomla\CMS\Uri\Uri;

/**
 * Helper that generates AI lesson content from one or more Knowledge Artefacts.
 * Implements the TL;DR text, TL;DR audio, Podcast, and Ready Reckoner lesson types.
 *
 * @since  5.0.3
 */
class TjlmsHelperAilesson
{
	/**
	 * TEMPORARY testing guard: while true, only a short ~10-20 second clip of the podcast
	 * script is actually sent to ElevenLabs' paid text-to-dialogue endpoint, instead of the
	 * full dialogue - avoids running up TTS costs on every test generation. The full script
	 * still drives the transcript/show notes/assets. Flip to false to restore full-length
	 * podcast audio.
	 *
	 * @var  bool
	 *
	 * @since  5.0.4
	 */
	const TESTING_SHORT_PODCAST_AUDIO = true;

	/**
	 * Fixed turn budget for the Summative Simulation engine. Baked into the [MAX_TURNS] data block
	 * generateSimSummativePrompt() appends at lesson-creation time, and read by
	 * components/com_tjlms/controllers/ailesson.php::simsummativeturn() to clamp the incoming turn
	 * number and decide when to force the debrief - the two must stay in sync, which is why this is
	 * a shared constant rather than a literal repeated in both places (unlike Formative Simulation's
	 * turn budget, which only needs to match a literal already baked into its own generated prompt
	 * text by the AI, not a second PHP file).
	 *
	 * @var  int
	 *
	 * @since  5.0.7
	 */
	const SIM_SUMMATIVE_MAX_TURNS = 6;

	/**
	 * Generate a TL;DR text summary from the supplied Knowledge Artefact content, and render
	 * it into the 3-column HTML layout ("What is this about?" / "Why is this important for
	 * you?" / "What you'll be able to do").
	 *
	 * @param   string  $kaContent  Concatenated markdown content of the selected Knowledge Artefact(s)
	 * @param   string  $title      Course/artefact title, given to the AI as context
	 *
	 * @return  array  array('success' => bool, 'html' => string, 'error' => string)
	 *
	 * @since  5.0.3
	 */
	public function generateTldrText($kaContent, $title = '')
	{
		$kaContent = trim((string) $kaContent);

		if ($kaContent === '')
		{
			return array('success' => false, 'html' => '', 'error' => 'No Knowledge Artefact content provided.');
		}

		$tjlmsparams  = ComponentHelper::getParams('com_tjlms');
		$aiModel      = $tjlmsparams->get('ai_model', 'openai');
		$apiKey       = trim((string) $tjlmsparams->get('ai_api_key', ''));
		$llmModel     = trim((string) $tjlmsparams->get('ai_llm_model', ''));
		$systemPrompt = trim((string) $tjlmsparams->get('ai_prompt_tldr_text', ''));

		if ($apiKey === '')
		{
			return array('success' => false, 'html' => '', 'error' => 'No AI API key configured. Set one under Global Configuration > AI Settings.');
		}

		if ($aiModel !== 'openai')
		{
			return array('success' => false, 'html' => '', 'error' => 'The configured AI model "' . $aiModel . '" is not supported yet. Please select OpenAI in AI Settings.');
		}

		if ($llmModel === '')
		{
			return array('success' => false, 'html' => '', 'error' => 'No LLM Model configured. Set one under Global Configuration > AI Settings.');
		}

		if ($systemPrompt === '')
		{
			return array(
				'success' => false,
				'html'    => '',
				'error'   => 'No TL;DR prompt configured. Set one under Global Configuration > AI Settings > TL;DR Text Prompt.',
			);
		}

		$userMessage = ($title !== '' ? "Course Title: {$title}\n\n" : '') . $kaContent;

		$result = $this->callOpenAiForText($systemPrompt, $userMessage, $llmModel, $apiKey);

		if (!$result['success'])
		{
			return array('success' => false, 'html' => '', 'error' => $result['error']);
		}

		$sections = $this->parseTldrMarkdownSections($result['text']);

		if (empty($sections['what_is_this_about']) || empty($sections['why_important']) || empty($sections['what_youll_do']))
		{
			return array(
				'success' => false,
				'html'    => '',
				'error'   => 'Could not find the expected "What Is This About" / "Why Is This Important" / '
					. '"What You\'ll Be Able To Do" sections in the AI response. Check that the TL;DR Text '
					. 'Prompt asks for markdown headings containing those phrases.',
			);
		}

		return array('success' => true, 'html' => $this->renderTldrHtml($sections), 'error' => '');
	}

	/**
	 * Parse the markdown headings the TL;DR Text prompt is expected to produce
	 * ("What Is This About?", "Why Is This Important...", "What You'll Be Able To Do") into
	 * the section shape renderTldrHtml() expects. Matches headings by keyword rather than exact
	 * text, since the admin-configured prompt's exact wording may vary.
	 *
	 * @param   string  $text  Raw markdown response from the AI
	 *
	 * @return  array  array('what_is_this_about' => string, 'why_important' => string, 'what_youll_do' => array)
	 *
	 * @since  5.0.4
	 */
	private function parseTldrMarkdownSections($text)
	{
		$text  = trim((string) $text);
		$parts = preg_split('/^#{1,6}\s*(.+)$/m', $text, -1, PREG_SPLIT_DELIM_CAPTURE);

		$sections = array();

		for ($i = 1; $i < count($parts); $i += 2)
		{
			$header      = strtolower(trim($parts[$i]));
			$body        = isset($parts[$i + 1]) ? trim($parts[$i + 1]) : '';

			if (strpos($header, 'about') !== false && !isset($sections['what_is_this_about']))
			{
				$sections['what_is_this_about'] = $body;
			}
			elseif ((strpos($header, 'important') !== false || strpos($header, 'wiifm') !== false) && !isset($sections['why_important']))
			{
				$sections['why_important'] = $body;
			}
			elseif (
				(strpos($header, 'able to do') !== false || strpos($header, 'youll') !== false
					|| strpos($header, "you'll") !== false || strpos($header, 'what you') !== false)
				&& !isset($sections['what_youll_do'])
			)
			{
				$sections['what_youll_do'] = $this->parseMarkdownListItems($body);
			}
		}

		return $sections;
	}

	/**
	 * Parse a markdown bullet/numbered list into a plain array of item strings. Falls back to
	 * treating the whole block as a single item if no list markers are found.
	 *
	 * @param   string  $text  Markdown block
	 *
	 * @return  array
	 *
	 * @since  5.0.4
	 */
	private function parseMarkdownListItems($text)
	{
		$items = array();

		foreach (preg_split('/\r\n|\r|\n/', (string) $text) as $line)
		{
			$line = trim($line);

			if ($line === '')
			{
				continue;
			}

			$items[] = preg_replace('/^[-*•]\s+|^\d+[.)]\s+/', '', $line);
		}

		if (empty($items) && trim($text) !== '')
		{
			$items[] = trim($text);
		}

		return $items;
	}

	/**
	 * Generate a Ready Reckoner (a quick-reference job aid of checklists, if/then rules, step
	 * guides, calculations, frameworks and FAQs) from the supplied Knowledge Artefact content,
	 * using the admin-configured Ready Reckoner prompt as the full system prompt. Each ## / ###
	 * heading in the response becomes one reference item; the heading text decides which of the
	 * widgets it renders as (see classifyReadyReckonerType()), and the body is parsed
	 * tolerantly - it degrades gracefully to a single plain item when the AI returns a flowing
	 * paragraph instead of a structured list/table, so this works whether the configured prompt
	 * asks for rich sub-structure or plain "heading + paragraph" pairs.
	 *
	 * @param   string  $kaContent  Concatenated markdown content of the selected Knowledge Artefact(s)
	 * @param   string  $title      Course/artefact title, given to the AI as context
	 * @param   int     $courseId   Course id (unused beyond validation - Ready Reckoner has no media file)
	 *
	 * @return  array  array('success' => bool, 'html' => string, 'error' => string)
	 *
	 * @since  5.0.4
	 */
	public function generateReadyReckoner($kaContent, $title, $courseId)
	{
		$kaContent = trim((string) $kaContent);
		$courseId  = (int) $courseId;

		if ($kaContent === '' || !$courseId)
		{
			return array('success' => false, 'html' => '', 'error' => 'No Knowledge Artefact content provided.');
		}

		$tjlmsparams  = ComponentHelper::getParams('com_tjlms');
		$aiModel      = $tjlmsparams->get('ai_model', 'openai');
		$apiKey       = trim((string) $tjlmsparams->get('ai_api_key', ''));
		$llmModel     = trim((string) $tjlmsparams->get('ai_llm_model', ''));
		$systemPrompt = trim((string) $tjlmsparams->get('ai_prompt_ready_reckoner', ''));

		if ($apiKey === '')
		{
			return array('success' => false, 'html' => '', 'error' => 'No AI API key configured. Set one under Global Configuration > AI Settings.');
		}

		if ($aiModel !== 'openai')
		{
			return array('success' => false, 'html' => '', 'error' => 'The configured AI model "' . $aiModel . '" is not supported yet. Please select OpenAI in AI Settings.');
		}

		if ($llmModel === '')
		{
			return array('success' => false, 'html' => '', 'error' => 'No LLM Model configured. Set one under Global Configuration > AI Settings.');
		}

		if ($systemPrompt === '')
		{
			return array(
				'success' => false,
				'html'    => '',
				'error'   => 'No Ready Reckoner prompt configured. Set one under Global Configuration > AI Settings > Ready Reckoner Prompt.',
			);
		}

		$userMessage = ($title !== '' ? "Course Title: {$title}\n\n" : '') . mb_substr($kaContent, 0, 5000);

		// If the configured prompt itself asks for JSON, force OpenAI's own json_object response
		// mode - a guarantee that the response is syntactically valid JSON, rather than trusting
		// the model to remember to escape every quote inside a natural-language string value.
		$wantsJson = stripos($systemPrompt, 'json') !== false;

		$result = $this->callOpenAiForText($systemPrompt, $userMessage, $llmModel, $apiKey, $wantsJson);

		if (!$result['success'])
		{
			return array('success' => false, 'html' => '', 'error' => $result['error']);
		}

		// The configured prompt may ask for either shape - a strict JSON contract
		// ({"course_title", "sections": [{"type", "title", "content"}]}) or markdown ## / ###
		// headings. Try JSON first (parseReadyReckonerJsonResponse() returns empty sections,
		// not an error, when the response isn't shaped that way) and fall back to heading-based
		// parsing on the very same raw response.
		$parsed = $this->parseReadyReckonerJsonResponse($result['text']);

		if (empty($parsed['sections']))
		{
			$parsed = $this->parseReadyReckonerSections($result['text']);
		}

		$sections = $parsed['sections'];

		if (empty($sections))
		{
			// Include a preview of what the AI actually sent back - the two schemas above cover
			// the prompt as configured, but the model may not have followed it exactly (extra
			// prose around the JSON, a different key name, headings that aren't ## / ###, etc.),
			// and there's no way to tell which without seeing the raw text.
			$rawPreview = trim((string) $result['text']);
			$rawPreview = mb_substr($rawPreview, 0, 800) . (mb_strlen($rawPreview) > 800 ? '...' : '');

			return array(
				'success' => false,
				'html'    => '',
				'error'   => 'Could not find any sections in the AI response. Check that the Ready Reckoner Prompt '
					. 'asks for either a {"sections": [{"type", "title", "content"}]} JSON contract or markdown '
					. '## / ### headed sections (checklist, rule, calculation, etc.). Raw AI response (first 800 '
					. 'chars): ' . $rawPreview,
			);
		}

		return array('success' => true, 'html' => $this->renderReadyReckonerHtml($sections, $parsed['cover']), 'error' => '');
	}

	/**
	 * Try to parse the Ready Reckoner response as a strict JSON contract -
	 * {"course_title": "...", "sections": [{"type", "title", "content"}]} - which the
	 * admin-configured prompt may ask for instead of markdown headings. Returns empty sections
	 * (not an error) when the response isn't shaped like this at all, so generateReadyReckoner()
	 * can fall back to parseReadyReckonerSections() on the same raw response. A section's 'type'
	 * is trusted when it's one of the known widget types; anything else (missing, misspelled, or
	 * a type this prompt doesn't declare, like "dodont") falls back to the same keyword/body
	 * classifier the markdown path uses, so both parsing paths degrade the same way.
	 *
	 * @param   string  $text  Raw response from the AI
	 *
	 * @return  array  array('sections' => array of array('type', 'title', 'body'),
	 *                  'cover' => array('title', 'intro', 'calloutLead', 'calloutText'))
	 *
	 * @since  5.0.6
	 */
	private function parseReadyReckonerJsonResponse($text)
	{
		$sections = array();
		$cover    = array('title' => '', 'intro' => '', 'calloutLead' => '', 'calloutText' => '');

		$cleaned = trim(preg_replace('/```json|```/', '', (string) $text));

		// The prompt asks for nothing but the JSON object, but a model may still wrap it in a
		// sentence or two ("Here's the Ready Reckoner:" / trailing commentary) despite that -
		// grab everything from the first "{" to the last "}" rather than requiring the whole
		// response to be valid JSON on its own.
		$firstBrace = strpos($cleaned, '{');
		$lastBrace  = strrpos($cleaned, '}');

		if ($firstBrace !== false && $lastBrace !== false && $lastBrace > $firstBrace)
		{
			$cleaned = substr($cleaned, $firstBrace, $lastBrace - $firstBrace + 1);
		}

		$json = json_decode($cleaned, true);

		if (!is_array($json) || empty($json['sections']) || !is_array($json['sections']))
		{
			return array('sections' => $sections, 'cover' => $cover);
		}

		$cover['title'] = trim($this->stripHtmlTagsOnly((string) ($json['course_title'] ?? '')));

		$validTypes = array('checklist', 'if_then', 'steps', 'faq', 'calculation', 'framework', 'dodont', 'info');

		foreach ($json['sections'] as $row)
		{
			if (!is_array($row))
			{
				continue;
			}

			$rowTitle = trim($this->stripHtmlTagsOnly((string) ($row['title'] ?? '')));
			$rowBody  = trim((string) ($row['content'] ?? $row['body'] ?? ''));

			if ($rowTitle === '' || $rowBody === '')
			{
				continue;
			}

			$aiType        = strtolower(str_replace(array(' ', '-'), '_', trim((string) ($row['type'] ?? ''))));
			$classifiedType = $this->classifyReadyReckonerType($rowTitle, $rowBody);

			// The AI's own "type" field is unreliable in practice (e.g. it has been observed
			// labelling a "Common Mistakes & Do's/Don'ts" heading as "checklist") - prefer the
			// title-keyword classifier whenever it recognises a specific shape, and only fall
			// back to the AI-declared type when the title gives the classifier no clue at all
			// (it returns the generic 'info' in that case).
			if ($classifiedType !== 'info')
			{
				$rowType = $classifiedType;
			}
			elseif (in_array($aiType, $validTypes, true))
			{
				$rowType = $aiType;
			}
			else
			{
				$rowType = $classifiedType;
			}

			$sections[] = array('type' => $rowType, 'title' => $rowTitle, 'body' => $rowBody);
		}

		return array('sections' => $sections, 'cover' => $cover);
	}

	/**
	 * Split a Ready Reckoner response into one section per ## / ### markdown heading, plus a
	 * separate "cover" (the leading # H1's body, if any - typically a one-line subtitle and/or a
	 * bold-led callout like "**Key principle:** ..."). Each section's raw body is kept as-is (not
	 * yet flattened) - the type-specific parsers below decide how to break it down.
	 *
	 * @param   string  $text  Raw markdown response from the AI
	 *
	 * @return  array  array('sections' => array of array('type', 'title', 'body'),
	 *                  'cover' => array('title', 'intro', 'calloutLead', 'calloutText'))
	 *
	 * @since  5.0.4
	 */
	private function parseReadyReckonerSections($text)
	{
		$text  = trim((string) $text);
		$parts = preg_split('/^(#{1,6})\s*(.+)$/m', $text, -1, PREG_SPLIT_DELIM_CAPTURE);

		$sections = array();
		$cover    = array('title' => '', 'intro' => '', 'calloutLead' => '', 'calloutText' => '');
		$coverSet = false;

		for ($i = 1; $i < count($parts); $i += 3)
		{
			$depth = strlen($parts[$i]);
			$title = trim($this->stripHtmlTagsOnly($parts[$i + 1]));
			$body  = isset($parts[$i + 2]) ? trim($parts[$i + 2]) : '';

			if ($depth <= 1)
			{
				if (!$coverSet && ($title !== '' || $body !== ''))
				{
					$cover           = array_merge(array('title' => $title), $this->parseReadyReckonerCoverIntro($body));
					$coverSet        = true;
				}

				continue;
			}

			if ($title === '' || $body === '')
			{
				continue;
			}

			$sections[] = array(
				'type'  => $this->classifyReadyReckonerType($title, $body),
				'title' => $title,
				'body'  => $body,
			);
		}

		return array('sections' => $sections, 'cover' => $cover);
	}

	/**
	 * Split the leading H1's body into a plain subtitle ("intro") and an optional bold-led callout
	 * ("**Key principle:** IQ gets you considered, EQ gets you chosen...") - the same lead/text
	 * split used for checklist/step items, applied here to whichever paragraph first starts with a
	 * bold label. Everything before that paragraph is the intro; everything from it onward
	 * (including any wrapped continuation lines) is the callout.
	 *
	 * @param   string  $body  The leading H1 heading's raw markdown body
	 *
	 * @return  array  array('intro' => string, 'calloutLead' => string, 'calloutText' => string)
	 *
	 * @since  5.0.6
	 */
	private function parseReadyReckonerCoverIntro($body)
	{
		$introLines   = array();
		$calloutLines = array();
		$calloutLead  = '';
		$inCallout    = false;

		foreach (preg_split('/\r\n|\r|\n/', (string) $body) as $line)
		{
			$trimmed = trim($line);

			if (!$inCallout && preg_match('/^\*\*(.+?)\*\*:?\s*(.*)$/', $trimmed, $m))
			{
				$inCallout   = true;
				$calloutLead = rtrim($this->flattenMarkdownToPlainText($m[1]), ': ');

				if (trim($m[2]) !== '')
				{
					$calloutLines[] = $m[2];
				}

				continue;
			}

			if ($inCallout)
			{
				$calloutLines[] = $line;
			}
			else
			{
				$introLines[] = $line;
			}
		}

		return array(
			'intro'       => $this->flattenMarkdownToPlainText(trim(implode("\n", $introLines))),
			'calloutLead' => $calloutLead,
			'calloutText' => $this->flattenMarkdownToPlainText(trim(implode("\n", $calloutLines))),
		);
	}

	/**
	 * Decide which Ready Reckoner widget a heading's reference item should render as, by keyword.
	 * 'checklist' (with checkboxes) is reserved for headings that actually say so - everything
	 * that doesn't match a more specific shape below is generic reference material ('info': a
	 * card with no checkbox), not a to-do list. Rendering every section as a checkbox list
	 * regardless of content was the original design's core flaw.
	 *
	 * @param   string  $title  The heading text
	 * @param   string  $body   The heading's body - only consulted as a fallback signal (a
	 *                          numbered list reads as 'steps') when the title itself gives no clue
	 *
	 * @return  string  'if_then'|'faq'|'dodont'|'calculation'|'checklist'|'framework'|'steps'|'info'
	 *
	 * @since  5.0.4
	 */
	private function classifyReadyReckonerType($title, $body = '')
	{
		$t = strtolower($title);

		if ((strpos($t, 'if') !== false && strpos($t, 'then') !== false) || strpos($t, 'if/then') !== false || strpos($t, 'if-then') !== false)
		{
			return 'if_then';
		}

		if (strpos($t, 'faq') !== false || strpos($t, 'troubleshoot') !== false || strpos($t, 'q&a') !== false || strpos($t, 'frequently asked') !== false)
		{
			return 'faq';
		}

		// Normalise away punctuation/spacing so "Do's/Don'ts", "Dos and Don'ts", "Do's & Don'ts"
		// etc. all reduce to a substring check for "dont" (which itself only ever appears as part
		// of "don't"/"don'ts" - it isn't a false-positive risk against ordinary words).
		if (strpos(preg_replace('/[^a-z]/', '', $t), 'dont') !== false)
		{
			return 'dodont';
		}

		if (strpos($t, 'calculat') !== false || strpos($t, 'formula') !== false)
		{
			return 'calculation';
		}

		if (strpos($t, 'checklist') !== false || strpos($t, 'check list') !== false)
		{
			return 'checklist';
		}

		if (strpos($t, 'framework') !== false || strpos($t, 'strategy') !== false || strpos($t, 'summary') !== false
			|| strpos($t, 'principle') !== false || strpos($t, 'model') !== false)
		{
			return 'framework';
		}

		if (strpos($t, 'step') !== false || strpos($t, 'guide') !== false || strpos($t, 'process') !== false
			|| strpos($t, 'procedure') !== false || strpos($t, 'workflow') !== false)
		{
			return 'steps';
		}

		// The title gave no clue - a heading like "The Three-Beat Rhythm of Every Winning Deal"
		// says nothing about structure, but a body that's actually a numbered list (1. ... 2. ...)
		// is still a step sequence and should render as one instead of falling back to a single
		// flattened info paragraph (parseChecklistItems() only recognises "-"/"*" bullets).
		if ($body !== '' && preg_match_all('/^\s*\d+[.)]\s+/m', $body) >= 2)
		{
			return 'steps';
		}

		return 'info';
	}

	/**
	 * When a section's body arrives as one flowing paragraph (no real line breaks - the shape the
	 * JSON contract's "content" string tends to take, as opposed to markdown responses which
	 * naturally use one line per bullet/number) instead of markdown-list-shaped text, synthesize
	 * newline-delimited pseudo-list lines so the existing line-based item parsers below
	 * (parseChecklistItems(), parseStepItems(), parseDodontItems(), ...) can still find one item
	 * per line, rather than swallowing the whole paragraph into their single-item fallback. Left
	 * untouched when the body already has 2+ real list/table/heading lines.
	 *
	 * @param   string  $body
	 *
	 * @return  string
	 *
	 * @since   5.0.7
	 */
	private function normalizeFlowingReadyReckonerBody($body)
	{
		$body = (string) $body;

		$markedLines = 0;

		foreach (preg_split('/\r\n|\r|\n/', $body) as $line)
		{
			if ($this->looksLikeReadyReckonerStructureLine($line))
			{
				$markedLines++;
			}
		}

		// Already list-shaped (2+ real bullet/number/table/heading/Do-Don't-label lines) - the
		// existing line-based parsers already handle this, leave it alone.
		if ($markedLines >= 2)
		{
			return $body;
		}

		// "Do: ... Don't: ..." buckets folded into one paragraph - break each label onto its own
		// line, followed by one bullet per sentence, so parseDodontItems() can bucket + itemise
		// them exactly as if the AI had written real bulleted markdown.
		if (preg_match('/\bDo\'?s?\s*:\s*\S/i', $body) && preg_match('/\bDon\'?ts?\s*:\s*\S/i', $body))
		{
			$rebuilt = preg_replace_callback(
				'/\b(Do\'?s?|Don\'?ts?)\s*:\s*(.*?)(?=\bDo\'?s?\s*:|\bDon\'?ts?\s*:|$)/is',
				function ($m)
				{
					$bare  = strtolower(str_replace("'", '', $m[1]));
					$label = (strpos($bare, 'don') === 0) ? "Don't:" : 'Do:';
					$out   = $label . "\n";

					foreach ($this->splitReadyReckonerSentences($m[2]) as $sentence)
					{
						$out .= '- ' . $sentence . "\n";
					}

					return $out;
				},
				$body
			);

			if (trim((string) $rebuilt) !== '')
			{
				return $rebuilt;
			}
		}

		// Inline numbered list ("1. ... 2. ... 3. ...") folded into one paragraph - break before
		// each marker except one already sitting at the very start.
		if (preg_match_all('/(?:^|\s)\d{1,2}[.)]\s+/', $body) >= 2)
		{
			return trim(preg_replace('/\s+(\d{1,2}[.)]\s+)/', "\n$1", $body));
		}

		// Inline "Label: text." items folded into one paragraph - a short title-case label
		// immediately followed by a colon, repeated at least twice (e.g. "Stage Identification:
		// ... Buyer Map: ..."), reads as one checklist/info row per label.
		if (preg_match_all('/(?:^|(?<=[.!?]\s))([A-Z][A-Za-z0-9 \/\'-]{2,48}):\s+/', $body) >= 2)
		{
			$rebuilt = preg_replace('/(?:^|(?<=[.!?]\s))([A-Z][A-Za-z0-9 \/\'-]{2,48}):\s+/', "\n- **$1**: ", $body);

			return trim((string) $rebuilt);
		}

		$sentences = $this->splitReadyReckonerSentences($body);

		// Q&A pairs folded into one paragraph (each question ends in "?", immediately followed by
		// its answer sentence(s)) - reconstruct as "**Q:** .../**A:** ..." lines so parseFaqItems()
		// can pair them up the same way it already handles real markdown FAQ content, instead of
		// treating every sentence (including the answers) as its own unpaired question.
		$questionSentences = 0;

		foreach ($sentences as $sentence)
		{
			if (substr(rtrim($sentence), -1) === '?')
			{
				$questionSentences++;
			}
		}

		if ($questionSentences >= 2)
		{
			$out = '';

			foreach ($sentences as $sentence)
			{
				$out .= (substr(rtrim($sentence), -1) === '?' ? '**Q:** ' : '**A:** ') . $sentence . "\n";
			}

			return trim($out);
		}

		// No structural markers at all - if it's multiple sentences, still give each its own
		// bullet line rather than swallowing the whole paragraph into a single flattened item.
		if (count($sentences) >= 2)
		{
			return '- ' . implode("\n- ", $sentences);
		}

		return $body;
	}

	/**
	 * Split plain text into sentence-like chunks on ". "/"! "/"? " boundaries followed by a capital
	 * letter or digit. A simple heuristic (it doesn't understand abbreviations like "e.g.") that's
	 * good enough for the plain, short business sentences these JSON "content" fields tend to hold -
	 * consistent with this file's general graceful-degradation approach to arbitrary AI text.
	 *
	 * @param   string  $text
	 *
	 * @return  array
	 *
	 * @since   5.0.7
	 */
	private function splitReadyReckonerSentences($text)
	{
		$text = trim((string) $text);

		if ($text === '')
		{
			return array();
		}

		$parts = preg_split('/(?<=[.!?])\s+(?=[A-Z0-9])/', $text);

		return array_values(array_filter(array_map('trim', $parts), function ($p) {
			return $p !== '';
		}));
	}

	/**
	 * Pull a section's leading, non-structured text (its "intro" - e.g. "Run this checklist every
	 * 90 days...") away from its actual list/table content, so the two can be rendered separately
	 * (matching the reference design's intro paragraph above each widget). If the intro contains a
	 * backtick-wrapped formula, that's split out too so it can render in its own box. If nothing in
	 * the body looks structured at all, everything is treated as the "items" text instead of intro,
	 * so the type-specific parser's single-item fallback still has content to work with.
	 *
	 * @param   string  $body  A section's raw markdown body
	 *
	 * @return  array  array(0 => introText, 1 => introFormula, 2 => itemsBody)
	 *
	 * @since  5.0.4
	 */
	private function splitSectionIntro($body)
	{
		$body = $this->normalizeFlowingReadyReckonerBody($body);

		$introLines = array();
		$rest       = array();
		$inIntro    = true;

		foreach (preg_split('/\r\n|\r|\n/', (string) $body) as $line)
		{
			if ($inIntro && $this->looksLikeReadyReckonerStructureLine($line))
			{
				$inIntro = false;
			}

			if ($inIntro)
			{
				$introLines[] = $line;
			}
			else
			{
				$rest[] = $line;
			}
		}

		$introText = trim(implode("\n", $introLines));
		$itemsBody = trim(implode("\n", $rest));

		if ($itemsBody === '')
		{
			$itemsBody = $introText;
			$introText = '';
		}

		$formula = '';

		if ($introText !== '' && preg_match('/`([^`]+)`/', $introText, $m))
		{
			$formula   = trim($m[1]);
			$introText = trim(str_replace($m[0], '', $introText));
			$introText = trim(preg_replace('/\bformula\s*:?\s*$/i', '', $introText));
		}

		return array($this->flattenMarkdownToPlainText($introText), $formula, $itemsBody);
	}

	/**
	 * Whether a single line looks like the start of a list item, table row, sub-heading, or a
	 * standalone "Do:"/"Don't:" label - i.e. "structured" content rather than a plain intro
	 * sentence. Recognising the Do/Don't labels here (rather than letting them fall through as
	 * intro prose) is what lets parseDodontItems() see them at all.
	 *
	 * @param   string  $line  A single line
	 *
	 * @return  bool
	 *
	 * @since  5.0.4
	 */
	private function looksLikeReadyReckonerStructureLine($line)
	{
		$line = trim($line);

		return $line !== ''
			&& (
				preg_match('/^[-*]\s+/', $line)
				|| preg_match('/^\d+[.)]\s+/', $line)
				|| preg_match('/^\|.*\|/', $line)
				|| preg_match('/^#{1,6}\s+/', $line)
				|| $this->readyReckonerDoDontLabel($line) !== null
			);
	}

	/**
	 * Whether a whole line is nothing but a "Do:" or "Don't:" label - however the AI happened to
	 * wrap it in markdown emphasis ("Do:", "**Do:**", "**Do**:", "Dos:", ...). Bold emphasis is
	 * stripped before matching rather than accounted for positionally, because the model is just
	 * as likely to write the colon inside the asterisks ("**Don't:**") as outside them
	 * ("**Don't**:") - trying to match both marker placements with one regex is exactly what broke
	 * this the first time (a line like "**Don't:**" was silently swallowed by the bullet-item
	 * regex instead, since it also starts with "*").
	 *
	 * @param   string  $line  A single, already-trimmed line
	 *
	 * @return  string|null  'do'|'dont'|null
	 *
	 * @since  5.0.5
	 */
	private function readyReckonerDoDontLabel($line)
	{
		$bare = trim(str_replace('*', '', $line));

		if (preg_match('/^Don\'?ts?\s*:\s*$/i', $bare))
		{
			return 'dont';
		}

		if (preg_match('/^Do\'?s?\s*:\s*$/i', $bare))
		{
			return 'do';
		}

		return null;
	}

	/**
	 * Parse a checklist section's items body into rows of (bold lead-in, item text, aside note).
	 * Each "- " / "- [ ] " bullet is one item; a bold "**Lead:** rest" prefix becomes the lead-in;
	 * any non-bullet line immediately after (e.g. an indented <details> aside) is folded into that
	 * item's note. Falls back to a single item holding the whole flattened body when no bullets
	 * are found at all.
	 *
	 * @param   string  $itemsBody  The section's body with its intro already removed
	 *
	 * @return  array  array of array('lead' => string, 'text' => string, 'note' => string)
	 *
	 * @since  5.0.4
	 */
	private function parseChecklistItems($itemsBody)
	{
		$items   = array();
		$current = null;

		foreach (preg_split('/\r\n|\r|\n/', (string) $itemsBody) as $line)
		{
			$trimmed = trim($line);

			if ($trimmed === '')
			{
				continue;
			}

			// Requires real whitespace after the marker (not "\s*"), so a standalone bold-only
			// aside line like "**Note:**" - which also starts with "*" - doesn't get misread as
			// an empty bullet itself; it falls through to the "note" branch below instead.
			if (preg_match('/^[-*]\s+(?:\[[ xX]\]\s*)?(.+)$/', $trimmed, $m))
			{
				if ($current !== null)
				{
					$items[] = $current;
				}

				$itemText = $m[1];
				$lead     = '';

				if (preg_match('/^\*\*(.+?)\*\*:?\s*(.*)$/', $itemText, $lm))
				{
					// The colon is often written *inside* the bold markers ("**Lead:**"), so strip
					// any trailing one here - the renderer always adds its own single colon.
					$lead     = rtrim($this->flattenMarkdownToPlainText($lm[1]), ': ');
					$itemText = $lm[2];
				}

				$current = array('lead' => $lead, 'text' => $this->flattenMarkdownToPlainText($itemText), 'note' => '');
			}
			elseif ($current !== null)
			{
				$note = $this->flattenMarkdownToPlainText($line);

				if ($note !== '')
				{
					$current['note'] = trim($current['note'] . ' ' . $note);
				}
			}
		}

		if ($current !== null)
		{
			$items[] = $current;
		}

		if (empty($items))
		{
			$fallback = $this->flattenMarkdownToPlainText($itemsBody);

			if ($fallback !== '')
			{
				$items[] = array('lead' => '', 'text' => $fallback, 'note' => '');
			}
		}

		return $items;
	}

	/**
	 * Parse an if/then section's items body into (condition, action) rows - either from a markdown
	 * table ("| IF... | THEN... |"), from "If X, then Y" sentences, or (falling back) a single row
	 * with an empty condition holding the whole flattened body when neither pattern is found.
	 *
	 * @param   string  $itemsBody  The section's body with its intro already removed
	 *
	 * @return  array  array of array('condition' => string, 'action' => string)
	 *
	 * @since  5.0.4
	 */
	private function parseIfThenRows($itemsBody)
	{
		$rows = array();

		foreach (preg_split('/\r\n|\r|\n/', (string) $itemsBody) as $line)
		{
			$trimmed = trim($line);

			if ($trimmed === '' || preg_match('/^\|?[\s:|-]+\|?$/', $trimmed))
			{
				continue;
			}

			if (preg_match('/^\|\s*(.+?)\s*\|\s*(.+?)\s*\|\s*$/', $trimmed, $m))
			{
				$condition = $this->flattenMarkdownToPlainText($m[1]);
				$action    = $this->flattenMarkdownToPlainText($m[2]);

				$conditionKey = rtrim(strtolower($condition), '. ');
				$actionKey    = rtrim(strtolower($action), '. ');

				if (in_array($conditionKey, array('if', 'condition'), true) || in_array($actionKey, array('then', 'action'), true))
				{
					continue;
				}

				$rows[] = array('condition' => $condition, 'action' => $action);
				continue;
			}

			if (preg_match('/^(?:[-*]\s*)?if\s+(.+?),?\s+then\s+(.+)$/i', $trimmed, $m))
			{
				$rows[] = array(
					'condition' => $this->flattenMarkdownToPlainText($m[1]),
					'action'    => $this->flattenMarkdownToPlainText($m[2]),
				);
				continue;
			}

			// A rule phrased as "If X, Y" with no literal "then" at all - a very common way to
			// state a condition/action pair in plain prose.
			if (preg_match('/^(?:[-*]\s*)?if\s+(.+?),\s*(.+)$/i', $trimmed, $m))
			{
				$rows[] = array(
					'condition' => $this->flattenMarkdownToPlainText($m[1]),
					'action'    => $this->flattenMarkdownToPlainText($m[2]),
				);
				continue;
			}

			// A bulleted line that doesn't fit either if/then shape - still keep it as its own row
			// (empty condition) rather than losing this line's own boundary entirely.
			if (preg_match('/^[-*]\s+(.+)$/', $trimmed, $m))
			{
				$rows[] = array('condition' => '', 'action' => $this->flattenMarkdownToPlainText($m[1]));
			}
		}

		if (empty($rows))
		{
			$fallback = $this->flattenMarkdownToPlainText($itemsBody);

			if ($fallback !== '')
			{
				$rows[] = array('condition' => '', 'action' => $fallback);
			}
		}

		return $rows;
	}

	/**
	 * Parse a steps/calculation/framework section's items body into an ordered list of
	 * (name, body, formula) - from numbered ("1. ") or bulleted ("- ") lines, with a bold
	 * "**Name:** rest" prefix becoming the name and any backtick-wrapped text on a continuation
	 * line becoming that step's formula. Falls back to a single step holding the whole flattened
	 * body when no list markers are found.
	 *
	 * @param   string  $itemsBody  The section's body with its intro already removed
	 *
	 * @return  array  array of array('name' => string, 'body' => string, 'formula' => string)
	 *
	 * @since  5.0.4
	 */
	private function parseStepItems($itemsBody)
	{
		$items   = array();
		$current = null;

		foreach (preg_split('/\r\n|\r|\n/', (string) $itemsBody) as $line)
		{
			$trimmed = trim($line);

			if ($trimmed === '')
			{
				continue;
			}

			// The bullet branch requires real whitespace after its marker (not "\s*"), so a
			// standalone bold-only line like "**Note:**" - which also starts with "*" - doesn't
			// get misread as an empty bullet; the numbered branch keeps "\s*" since "1." is
			// unambiguous on its own.
			if (preg_match('/^(?:\d+[.)]\s*|[-*]\s+)(.+)$/', $trimmed, $m))
			{
				if ($current !== null)
				{
					$items[] = $current;
				}

				$itemText = $m[1];
				$name     = '';

				if (preg_match('/^\*\*(.+?)\*\*:?\s*(.*)$/', $itemText, $lm))
				{
					// The colon is often written *inside* the bold markers ("**Name:**"), so strip
					// any trailing one here - the renderer always adds its own single colon.
					$name     = rtrim($this->flattenMarkdownToPlainText($lm[1]), ': ');
					$itemText = $lm[2];
				}

				$current = array('name' => $name, 'body' => $this->flattenMarkdownToPlainText($itemText), 'formula' => '');
			}
			elseif ($current !== null)
			{
				if (preg_match('/`([^`]+)`/', $line, $m))
				{
					$current['formula'] = trim($current['formula'] . ' ' . trim($m[1]));
				}
				else
				{
					$note = $this->flattenMarkdownToPlainText($line);

					if ($note !== '')
					{
						$current['body'] = trim($current['body'] . ' ' . $note);
					}
				}
			}
		}

		if ($current !== null)
		{
			$items[] = $current;
		}

		if (empty($items))
		{
			$fallback = $this->flattenMarkdownToPlainText($itemsBody);

			if ($fallback !== '')
			{
				$items[] = array('name' => '', 'body' => $fallback, 'formula' => '');
			}
		}

		return $items;
	}

	/**
	 * Parse an FAQ section's items body into (question, answer) pairs - from bold-prefixed
	 * "**Problem:**"/"**Q:**" and "**Solution:**"/"**A:**" line pairs. Falls back to a single
	 * item using the section's own title as the question when no such pairs are found, so the
	 * FAQ widget's clickable header is never left blank.
	 *
	 * @param   string  $itemsBody         The section's body with its intro already removed
	 * @param   string  $fallbackQuestion  Question text to use for the fallback single item (the section's title)
	 *
	 * @return  array  array of array('question' => string, 'answer' => string)
	 *
	 * @since  5.0.4
	 */
	private function parseFaqItems($itemsBody, $fallbackQuestion)
	{
		$items   = array();
		$current = null;

		foreach (preg_split('/\r\n|\r|\n/', (string) $itemsBody) as $line)
		{
			$trimmed = trim($line);

			if ($trimmed === '')
			{
				continue;
			}

			if (preg_match('/^(?:[-*]\s*)?\*\*(?:Problem|Q|Question)\.?:?\*\*\s*(.*)$/i', $trimmed, $m))
			{
				if ($current !== null)
				{
					$items[] = $current;
				}

				$current = array('question' => $this->flattenMarkdownToPlainText($m[1]), 'answer' => '');
			}
			elseif (preg_match('/^(?:[-*]\s*)?\*\*(?:Solution|A|Answer)\.?:?\*\*\s*(.*)$/i', $trimmed, $m))
			{
				if ($current === null)
				{
					$current = array('question' => '', 'answer' => '');
				}

				$current['answer'] = trim($current['answer'] . ' ' . $this->flattenMarkdownToPlainText($m[1]));
			}
			elseif (preg_match('/^[-*]\s+(.+)$/', $trimmed, $m))
			{
				// A bulleted line that isn't a "**Q:**"/"**A:**" label at all - split it on its
				// own first "?" into a question/answer pair when there is one, otherwise keep the
				// whole line as its own question (empty answer), rather than silently dropping it.
				if ($current !== null)
				{
					$items[] = $current;
				}

				if (preg_match('/^(.+?\?)\s*(.*)$/', $m[1], $qm))
				{
					$current = array('question' => $this->flattenMarkdownToPlainText($qm[1]), 'answer' => $this->flattenMarkdownToPlainText($qm[2]));
				}
				else
				{
					$current = array('question' => $this->flattenMarkdownToPlainText($m[1]), 'answer' => '');
				}
			}
			elseif ($current !== null)
			{
				$extra = $this->flattenMarkdownToPlainText($line);

				if ($extra !== '')
				{
					$key            = $current['answer'] === '' ? 'question' : 'answer';
					$current[$key] = trim($current[$key] . ' ' . $extra);
				}
			}
		}

		if ($current !== null)
		{
			$items[] = $current;
		}

		$items = array_values(array_filter($items, function ($item) {
			return $item['question'] !== '';
		}));

		if (empty($items))
		{
			$fallback = $this->flattenMarkdownToPlainText($itemsBody);

			if ($fallback !== '')
			{
				$items[] = array('question' => $fallbackQuestion, 'answer' => $fallback);
			}
		}

		return $items;
	}

	/**
	 * Parse a Do's/Don'ts section's items body into rows of (kind, bold lead-in, item text, aside
	 * note) - same item shape as parseChecklistItems(), plus a 'kind' of 'do'/'dont'/'neutral'.
	 * Items are only ever coloured 'do'/'dont' when the body clearly separates them with its own
	 * standalone "Do:" / "Don't:" labels (or an inline "**Do:** ..." / "**Don't:** ..." prefix on
	 * the item itself) AND both buckets end up with at least one item - in practice, the
	 * configured prompt often only emits a single "Do:" label above a flat list that actually
	 * mixes dos and don'ts (no real per-item signal), and colouring all of those items green would
	 * misrepresent items that are actually don'ts. Whenever that signal isn't clearly there, every
	 * item's kind is normalised to 'neutral' so the widget renders as a plain, uncoloured list
	 * instead of guessing.
	 *
	 * @param   string  $itemsBody  The section's body with its intro already removed
	 *
	 * @return  array  array of array('kind' => string, 'lead' => string, 'text' => string, 'note' => string)
	 *
	 * @since  5.0.5
	 */
	private function parseDodontItems($itemsBody)
	{
		$items   = array();
		$current = null;
		$bucket  = null;

		foreach (preg_split('/\r\n|\r|\n/', (string) $itemsBody) as $line)
		{
			$trimmed = trim($line);

			if ($trimmed === '')
			{
				continue;
			}

			$label = $this->readyReckonerDoDontLabel($trimmed);

			if ($label !== null)
			{
				$bucket = $label;
				continue;
			}

			// Requires real whitespace after the marker (not just "\s*"), so a standalone bold
			// line like "**Don't:**" - which also starts with "*" - is never misread as a bullet
			// itself; it's already been handled above by readyReckonerDoDontLabel().
			if (preg_match('/^[-*]\s+(?:\[[ xX]\]\s*)?(.+)$/', $trimmed, $m))
			{
				if ($current !== null)
				{
					$items[] = $current;
				}

				$itemText = $m[1];
				$kind     = $bucket;
				$lead     = '';

				// A bullet whose own bold lead-in is itself "Do:"/"Don't:" ("- **Do:** Implement
				// ...") overrides the section-level bucket for just this item.
				if (preg_match('/^\*\*(.+?)\*\*:?\s*(.*)$/', $itemText, $lm))
				{
					$bareLead = trim(str_replace('*', '', $lm[1]));

					if (preg_match('/^Don\'?ts?\s*:?\s*$/i', $bareLead))
					{
						$kind     = 'dont';
						$itemText = $lm[2];
					}
					elseif (preg_match('/^Do\'?s?\s*:?\s*$/i', $bareLead))
					{
						$kind     = 'do';
						$itemText = $lm[2];
					}
					else
					{
						$lead     = rtrim($this->flattenMarkdownToPlainText($lm[1]), ': ');
						$itemText = $lm[2];
					}
				}

				$current = array('kind' => $kind, 'lead' => $lead, 'text' => $this->flattenMarkdownToPlainText($itemText), 'note' => '');
			}
			elseif ($current !== null)
			{
				$note = $this->flattenMarkdownToPlainText($line);

				if ($note !== '')
				{
					$current['note'] = trim($current['note'] . ' ' . $note);
				}
			}
		}

		if ($current !== null)
		{
			$items[] = $current;
		}

		if (empty($items))
		{
			$fallback = $this->flattenMarkdownToPlainText($itemsBody);

			if ($fallback !== '')
			{
				$items[] = array('kind' => 'neutral', 'lead' => '', 'text' => $fallback, 'note' => '');
			}

			return $items;
		}

		$doCount   = count(array_filter($items, function ($item) { return $item['kind'] === 'do'; }));
		$dontCount = count(array_filter($items, function ($item) { return $item['kind'] === 'dont'; }));

		foreach ($items as &$item)
		{
			$item['kind'] = ($doCount > 0 && $dontCount > 0 && $item['kind'] !== null) ? $item['kind'] : 'neutral';
		}

		unset($item);

		return $items;
	}

	/**
	 * Render the full set of Ready Reckoner sections into simple, extractable admin-preview HTML.
	 * This is NOT styled to match the frontend's rich reference design - it only needs to be
	 * legible in the small admin preview box and unambiguous to parse back out (see
	 * TjlmsModelAilesson::extractReadyReckonerSectionsFromHtml()) once the admin confirms it,
	 * possibly after light editing. The frontend renders the real, richly-styled widgets itself
	 * from that extracted structured data.
	 *
	 * @param   array  $sections  array of array('type' => string, 'title' => string, 'body' => string)
	 *
	 * @return  string
	 *
	 * @since  5.0.4
	 */
	private function renderReadyReckonerHtml($sections, $cover = array())
	{
		$secStyle   = 'border:1px solid #e5e5e5; border-radius:8px; padding:14px 16px; margin-bottom:12px; font-family:Arial,Helvetica,sans-serif;';
		$titleStyle = 'font-size:13px; font-weight:700; color:#202020; margin-bottom:6px;';
		$introStyle = 'font-size:12.5px; color:#666; margin:0 0 8px;';
		$formulaStyle = 'font-family:monospace; font-size:12px; color:#1a56db; background:#f6f8fe; border:1px solid #e5e5e5; '
			. 'border-radius:6px; padding:6px 10px; margin-bottom:8px;';

		$html = '';

		$coverTitle       = !empty($cover['title']) ? $cover['title'] : '';
		$coverIntro       = !empty($cover['intro']) ? $cover['intro'] : '';
		$coverCalloutLead = !empty($cover['calloutLead']) ? $cover['calloutLead'] : '';
		$coverCalloutText = !empty($cover['calloutText']) ? $cover['calloutText'] : '';

		if ($coverTitle !== '' || $coverIntro !== '' || $coverCalloutText !== '')
		{
			// Purely extraction anchors, same convention as the rr-sec markers below - the
			// frontend renders its own richly styled cover title/intro/callout from this data.
			$coverInner = '';

			if ($coverTitle !== '')
			{
				$coverInner .= '<div class="rr-cover-title" style="' . $titleStyle . '">' . htmlspecialchars($coverTitle, ENT_QUOTES, 'UTF-8') . '</div>';
			}

			if ($coverIntro !== '')
			{
				$coverInner .= '<p class="rr-cover-intro" style="' . $introStyle . '">' . htmlspecialchars($coverIntro, ENT_QUOTES, 'UTF-8') . '</p>';
			}

			if ($coverCalloutText !== '')
			{
				$leadEsc = htmlspecialchars($coverCalloutLead, ENT_QUOTES, 'UTF-8');
				$textEsc = htmlspecialchars($coverCalloutText, ENT_QUOTES, 'UTF-8');

				$coverInner .= '<div class="rr-cover-callout" style="' . $formulaStyle . '">'
					. ($leadEsc !== '' ? '<strong>' . $leadEsc . ':</strong> ' : '')
					. '<span class="rr-cover-callout-text">' . $textEsc . '</span></div>';
			}

			$html .= '<div class="rr-cover" style="' . $secStyle . '">' . $coverInner . '</div>';
		}

		foreach ($sections as $section)
		{
			list($introText, $introFormula, $itemsBody) = $this->splitSectionIntro($section['body']);

			$titleEsc = htmlspecialchars((string) $section['title'], ENT_QUOTES, 'UTF-8');

			// The class="rr-..." markers below carry no styling of their own - they exist purely
			// so extractReadyReckonerSectionsFromHtml() (models/ailesson.php) can walk this back
			// out unambiguously once the admin confirms it, possibly after light editing. All
			// visible styling is inline, per the file's usual "stored raw" convention.
			$inner = '<div class="rr-title" style="' . $titleStyle . '">' . $titleEsc . '</div>';

			if ($introText !== '')
			{
				$inner .= '<p class="rr-intro" style="' . $introStyle . '">' . htmlspecialchars($introText, ENT_QUOTES, 'UTF-8') . '</p>';
			}

			if ($introFormula !== '')
			{
				$inner .= '<div class="rr-formula" style="' . $formulaStyle . '">' . htmlspecialchars($introFormula, ENT_QUOTES, 'UTF-8') . '</div>';
			}

			switch ($section['type'])
			{
				case 'if_then':
					$inner .= $this->renderReadyReckonerIfThenPreview($this->parseIfThenRows($itemsBody));
					break;

				case 'faq':
					$inner .= $this->renderReadyReckonerFaqPreview($this->parseFaqItems($itemsBody, $section['title']));
					break;

				case 'dodont':
					$inner .= $this->renderReadyReckonerDodontPreview($this->parseDodontItems($itemsBody));
					break;

				case 'calculation':
				case 'framework':
				case 'steps':
					$inner .= $this->renderReadyReckonerStepsPreview($this->parseStepItems($itemsBody));
					break;

				default:
					$inner .= $this->renderReadyReckonerChecklistPreview($this->parseChecklistItems($itemsBody));
					break;
			}

			$html .= '<div class="rr-sec" data-rr-type="' . htmlspecialchars($section['type'], ENT_QUOTES, 'UTF-8') . '" style="' . $secStyle . '">' . $inner . '</div>';
		}

		return '<div>' . $html . '</div>';
	}

	/**
	 * @param   array  $items  array of array('lead' => string, 'text' => string, 'note' => string)
	 *
	 * @return  string
	 *
	 * @since  5.0.4
	 */
	private function renderReadyReckonerChecklistPreview($items)
	{
		$li = '';

		foreach ($items as $item)
		{
			$leadEsc = htmlspecialchars((string) $item['lead'], ENT_QUOTES, 'UTF-8');
			$textEsc = htmlspecialchars((string) $item['text'], ENT_QUOTES, 'UTF-8');
			$noteEsc = htmlspecialchars((string) $item['note'], ENT_QUOTES, 'UTF-8');

			$li .= '<li style="margin-bottom:6px;">'
				. ($leadEsc !== '' ? '<strong>' . $leadEsc . ':</strong> ' : '')
				. '<span class="rr-text">' . $textEsc . '</span>'
				. ($noteEsc !== '' ? '<div class="rr-note" style="font-size:11.5px; color:#888; margin-top:2px;">' . $noteEsc . '</div>' : '')
				. '</li>';
		}

		return '<ul class="rr-checklist" style="margin:0; padding-left:18px; font-size:13px; color:#333;">' . $li . '</ul>';
	}

	/**
	 * @param   array  $rows  array of array('condition' => string, 'action' => string)
	 *
	 * @return  string
	 *
	 * @since  5.0.4
	 */
	private function renderReadyReckonerIfThenPreview($rows)
	{
		$tr = '';

		foreach ($rows as $row)
		{
			$condEsc   = htmlspecialchars((string) $row['condition'], ENT_QUOTES, 'UTF-8');
			$actionEsc = htmlspecialchars((string) $row['action'], ENT_QUOTES, 'UTF-8');

			$tr .= '<tr>'
				. '<td class="rr-cond" style="padding:6px 10px; border:1px solid #e5e5e5; font-weight:700; font-size:12.5px; color:#202020;">' . $condEsc . '</td>'
				. '<td class="rr-action" style="padding:6px 10px; border:1px solid #e5e5e5; font-size:12.5px; color:#444;">' . $actionEsc . '</td>'
				. '</tr>';
		}

		return '<table class="rr-ifthen" style="width:100%; border-collapse:collapse; margin-top:4px;">' . $tr . '</table>';
	}

	/**
	 * @param   array  $items  array of array('name' => string, 'body' => string, 'formula' => string)
	 *
	 * @return  string
	 *
	 * @since  5.0.4
	 */
	private function renderReadyReckonerStepsPreview($items)
	{
		$li = '';

		foreach ($items as $item)
		{
			$nameEsc    = htmlspecialchars((string) $item['name'], ENT_QUOTES, 'UTF-8');
			$bodyEsc    = htmlspecialchars((string) $item['body'], ENT_QUOTES, 'UTF-8');
			$formulaEsc = htmlspecialchars((string) $item['formula'], ENT_QUOTES, 'UTF-8');

			$li .= '<li style="margin-bottom:6px;">'
				. ($nameEsc !== '' ? '<strong>' . $nameEsc . ':</strong> ' : '')
				. '<span class="rr-text">' . $bodyEsc . '</span>'
				. ($formulaEsc !== '' ? '<div class="rr-step-formula" style="font-family:monospace; font-size:11.5px; color:#1a56db; margin-top:2px;">' . $formulaEsc . '</div>' : '')
				. '</li>';
		}

		return '<ol class="rr-steps" style="margin:0; padding-left:18px; font-size:13px; color:#333;">' . $li . '</ol>';
	}

	/**
	 * @param   array  $items  array of array('question' => string, 'answer' => string)
	 *
	 * @return  string
	 *
	 * @since  5.0.4
	 */
	private function renderReadyReckonerFaqPreview($items)
	{
		$blocks = '';

		foreach ($items as $item)
		{
			$qEsc = htmlspecialchars((string) $item['question'], ENT_QUOTES, 'UTF-8');
			$aEsc = htmlspecialchars((string) $item['answer'], ENT_QUOTES, 'UTF-8');

			$blocks .= '<div class="rr-qa" style="margin-bottom:8px;">'
				. '<div class="rr-q" style="font-weight:700; font-size:13px; color:#202020;">' . $qEsc . '</div>'
				. '<div class="rr-a" style="font-size:12.5px; color:#444; margin-top:2px;">' . $aEsc . '</div>'
				. '</div>';
		}

		return '<div class="rr-faq">' . $blocks . '</div>';
	}

	/**
	 * @param   array  $items  array of array('kind' => string, 'lead' => string, 'text' => string, 'note' => string)
	 *
	 * @return  string
	 *
	 * @since  5.0.5
	 */
	private function renderReadyReckonerDodontPreview($items)
	{
		$li = '';

		foreach ($items as $item)
		{
			$kindEsc = htmlspecialchars((string) $item['kind'], ENT_QUOTES, 'UTF-8');
			$leadEsc = htmlspecialchars((string) $item['lead'], ENT_QUOTES, 'UTF-8');
			$textEsc = htmlspecialchars((string) $item['text'], ENT_QUOTES, 'UTF-8');
			$noteEsc = htmlspecialchars((string) $item['note'], ENT_QUOTES, 'UTF-8');

			// rr-di-item is the shared extraction anchor; rr-do/rr-dont/rr-neutral (never more than
			// one per item) is what extractReadyReckonerSectionsFromHtml() reads back as 'kind'.
			$li .= '<li class="rr-di-item rr-' . $kindEsc . '" style="margin-bottom:6px;">'
				. ($leadEsc !== '' ? '<strong>' . $leadEsc . ':</strong> ' : '')
				. '<span class="rr-text">' . $textEsc . '</span>'
				. ($noteEsc !== '' ? '<div class="rr-note" style="font-size:11.5px; color:#888; margin-top:2px;">' . $noteEsc . '</div>' : '')
				. '</li>';
		}

		return '<ul class="rr-dodont" style="margin:0; padding-left:18px; font-size:13px; color:#333;">' . $li . '</ul>';
	}

	/**
	 * Remove only genuine HTML tags (e.g. <details>, </summary>) - unlike strip_tags(), a lone
	 * "<" or ">" used as a comparison operator in the source material (e.g. "<5%", "RM >2%",
	 * both entirely plausible in real training content) is left untouched rather than being
	 * misread as the start of an unclosed tag, which would otherwise silently swallow everything
	 * up to the next literal ">" found anywhere later in the text. Replaces each tag with a space
	 * so removing it doesn't glue the surrounding words together.
	 *
	 * @param   string  $html  Text that may contain real HTML tags
	 *
	 * @return  string
	 *
	 * @since  5.0.4
	 */
	private function stripHtmlTagsOnly($html)
	{
		return preg_replace('/<\/?[a-zA-Z][a-zA-Z0-9]*(?:\s[^<>]*)?>/', ' ', (string) $html);
	}

	/**
	 * Flatten a markdown block down to a single line of plain, readable text: strips raw HTML
	 * tags (e.g. <details>/<summary>, keeping their inner text), checklist/bullet/numbered list
	 * markers, blockquote markers, table pipes/separators, horizontal rules, and bold/italic/code
	 * emphasis markers - then collapses all whitespace to single spaces. Used for Ready Reckoner
	 * row values, which are stored in a plain <td> with no markdown rendering.
	 *
	 * @param   string  $markdown  Markdown (and possibly inline HTML) block
	 *
	 * @return  string
	 *
	 * @since  5.0.4
	 */
	private function flattenMarkdownToPlainText($markdown)
	{
		$text = $this->stripHtmlTagsOnly((string) $markdown);

		$text = preg_replace('/^\|?[\s:|-]+\|?$/m', ' ', $text);
		$text = preg_replace('/^\s*[-*]\s*\[[ xX]\]\s*/m', '', $text);
		$text = preg_replace('/^\s*[-*]\s+/m', '', $text);
		$text = preg_replace('/^\s*\d+[.)]\s+/m', '', $text);
		$text = preg_replace('/^\s*>\s*/m', '', $text);
		$text = preg_replace('/^\s*-{3,}\s*$/m', ' ', $text);
		$text = str_replace('|', ' - ', $text);
		$text = preg_replace('/\*\*(.+?)\*\*/', '$1', $text);
		$text = preg_replace('/(?<!\w)\*(.+?)\*(?!\w)/', '$1', $text);
		$text = preg_replace('/`([^`]+)`/', '$1', $text);
		$text = preg_replace('/\s+/', ' ', $text);

		return trim($text);
	}

	/**
	 * Generate a Glossary (plain-English definitions of the jargon/acronyms/terms used in the
	 * course) from the supplied Knowledge Artefact content, using the admin-configured Glossary
	 * prompt as the full system prompt and a strict JSON contract (matching
	 * administrator/nodetask/glossary.mjs: {"course_title": "...", "terms": [{"term", "definition"}]}).
	 *
	 * @param   string  $kaContent  Concatenated markdown content of the selected Knowledge Artefact(s)
	 * @param   string  $title      Course/artefact title, given to the AI as context
	 * @param   int     $courseId   Course id (unused beyond validation - Glossary has no media file)
	 *
	 * @return  array  array('success' => bool, 'html' => string, 'error' => string)
	 *
	 * @since  5.0.5
	 */
	public function generateGlossary($kaContent, $title, $courseId)
	{
		$kaContent = trim((string) $kaContent);
		$courseId  = (int) $courseId;

		if ($kaContent === '' || !$courseId)
		{
			return array('success' => false, 'html' => '', 'error' => 'No Knowledge Artefact content provided.');
		}

		$tjlmsparams  = ComponentHelper::getParams('com_tjlms');
		$aiModel      = $tjlmsparams->get('ai_model', 'openai');
		$apiKey       = trim((string) $tjlmsparams->get('ai_api_key', ''));
		$llmModel     = trim((string) $tjlmsparams->get('ai_llm_model', ''));
		$systemPrompt = trim((string) $tjlmsparams->get('ai_prompt_glossary', ''));

		if ($apiKey === '')
		{
			return array('success' => false, 'html' => '', 'error' => 'No AI API key configured. Set one under Global Configuration > AI Settings.');
		}

		if ($aiModel !== 'openai')
		{
			return array('success' => false, 'html' => '', 'error' => 'The configured AI model "' . $aiModel . '" is not supported yet. Please select OpenAI in AI Settings.');
		}

		if ($llmModel === '')
		{
			return array('success' => false, 'html' => '', 'error' => 'No LLM Model configured. Set one under Global Configuration > AI Settings.');
		}

		if ($systemPrompt === '')
		{
			return array(
				'success' => false,
				'html'    => '',
				'error'   => 'No Glossary prompt configured. Set one under Global Configuration > AI Settings > Glossary Prompt.',
			);
		}

		$userMessage = ($title !== '' ? "Course key: {$title}\n\n" : '') . 'Material:' . "\n" . mb_substr($kaContent, 0, 5000);

		$result = $this->callOpenAiForJson($systemPrompt, $userMessage, $llmModel, $apiKey);

		if (!$result['success'])
		{
			return array('success' => false, 'html' => '', 'error' => $result['error']);
		}

		$terms = $this->parseGlossaryTerms($result['json']);

		if (empty($terms))
		{
			return array(
				'success' => false,
				'html'    => '',
				'error'   => 'The AI response did not contain any glossary terms. Check that the Glossary Prompt '
					. 'asks for the {"terms": [{"term", "definition"}]} JSON schema.',
			);
		}

		return array('success' => true, 'html' => $this->renderGlossaryHtml($terms), 'error' => '');
	}

	/**
	 * Pull (term, definition) pairs out of the Glossary JSON response, tolerating a 'term'/'word'
	 * key and a 'definition'/'explanation'/'meaning' key (in case the configured prompt drifts
	 * from the exact schema wording), and dropping any entry missing either half.
	 *
	 * @param   array  $json  Decoded JSON response
	 *
	 * @return  array  array of array('term' => string, 'definition' => string)
	 *
	 * @since  5.0.5
	 */
	private function parseGlossaryTerms($json)
	{
		$terms = array();

		if (empty($json['terms']) || !is_array($json['terms']))
		{
			return $terms;
		}

		foreach ($json['terms'] as $row)
		{
			if (!is_array($row))
			{
				continue;
			}

			$term       = trim((string) ($row['term'] ?? $row['word'] ?? ''));
			$definition = trim((string) ($row['definition'] ?? $row['explanation'] ?? $row['meaning'] ?? ''));

			if ($term === '' || $definition === '')
			{
				continue;
			}

			$terms[] = array('term' => $term, 'definition' => $definition);
		}

		return $terms;
	}

	/**
	 * Render the Glossary terms into simple, extractable admin-preview HTML. As with the other AI
	 * lesson types, the gl-* classes exist purely as extraction anchors for
	 * TjlmsModelAilesson::extractGlossaryTermsFromHtml() - the frontend renders its own richly
	 * styled widget from the extracted data, independent of this preview's inline styling.
	 *
	 * @param   array  $terms  array of array('term' => string, 'definition' => string)
	 *
	 * @return  string
	 *
	 * @since  5.0.5
	 */
	private function renderGlossaryHtml($terms)
	{
		$rowStyle  = 'border:1px solid #e5e5e5; border-radius:8px; padding:10px 14px; margin-bottom:8px; font-family:Arial,Helvetica,sans-serif;';
		$termStyle = 'font-size:13px; font-weight:700; color:#202020;';
		$defStyle  = 'font-size:12.5px; color:#444; margin-top:4px;';

		$html = '';

		foreach ($terms as $row)
		{
			$termEsc = htmlspecialchars($row['term'], ENT_QUOTES, 'UTF-8');
			$defEsc  = htmlspecialchars($row['definition'], ENT_QUOTES, 'UTF-8');

			$html .= '<div class="gl-term" style="' . $rowStyle . '">'
				. '<div class="gl-term-name" style="' . $termStyle . '">' . $termEsc . '</div>'
				. '<div class="gl-term-def" style="' . $defStyle . '">' . $defEsc . '</div>'
				. '</div>';
		}

		return '<div class="gl-list">' . $html . '</div>';
	}

	/**
	 * Build the stored content for a Summative/Formative Simulation lesson. Unlike every other AI
	 * lesson type, a simulation has no static content to generate up front - the actual AI-guided
	 * conversation happens live when a learner plays the lesson (a separate, not-yet-built feature).
	 * This just records which Knowledge Artefact(s) the simulation is scoped to, as a minimal,
	 * non-AI-generated HTML fragment, so the lesson still fits the existing "stored raw HTML"
	 * lesson/media convention without a real preview/generation step.
	 *
	 * @param   string  $subtype      'summative'|'formative'
	 * @param   string  $sourceTitle  Selected Knowledge Artefact title(s), comma-separated
	 *
	 * @return  string
	 *
	 * @since  5.0.5
	 */
	public function renderSimulationPlaceholderHtml($subtype, $sourceTitle)
	{
		$label = $subtype === 'summative' ? 'Summative Simulation' : 'Formative Simulation';

		$labelEsc = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
		$titleEsc = htmlspecialchars((string) $sourceTitle, ENT_QUOTES, 'UTF-8');

		return '<div class="sim-meta" style="font-family:Arial,Helvetica,sans-serif; font-size:13px; color:#444;">'
			. '<strong>' . $labelEsc . '</strong> &mdash; live AI-guided simulation scoped to: ' . $titleEsc . '</div>';
	}

	/**
	 * Generate a bespoke Formative Simulation system prompt, grounded in the selected Knowledge
	 * Artefact content, at lesson-creation time. The admin-configured "Simulation Prompt (Formative
	 * Mode)" field (ai_prompt_simulation_evaluation - the internal field name says "evaluation", but
	 * its label in Global Configuration is "Formative Mode", and it's the field this feature reads)
	 * is a complete, hand-written example prompt for one fixed scenario (a POSH workplace-inquiry
	 * roleplay) - not a generic template. Rather than splicing the new KA content into that specific
	 * scenario (which would leave its persona/roles/scoring-dimension text nonsensically mismatched
	 * for any other topic), this asks the model to author a brand new prompt for the new topic that
	 * keeps the reference prompt's exact structural contract - the {{TURN}} placeholder, the
	 * <formative_feedback>/<roleplay_response> tag names, the 5-turn budget, and the final Markdown
	 * scorecard format - since components/com_tjlms/controllers/ailesson.php::simformativeturn() and
	 * the learner-facing template both parse those exact tags.
	 *
	 * @param   string  $kaContent    Concatenated markdown content of the selected Knowledge Artefact(s)
	 * @param   string  $sourceTitle  Knowledge Artefact title(s), given to the AI as context
	 *
	 * @return  array  array('success' => bool, 'prompt' => string, 'error' => string)
	 *
	 * @since  5.0.7
	 */
	public function generateSimFormativePrompt($kaContent, $sourceTitle = '')
	{
		$kaContent = trim((string) $kaContent);

		if ($kaContent === '')
		{
			return array('success' => false, 'prompt' => '', 'error' => 'No Knowledge Artefact content provided.');
		}

		$tjlmsparams     = ComponentHelper::getParams('com_tjlms');
		$aiModel         = $tjlmsparams->get('ai_model', 'openai');
		$apiKey          = trim((string) $tjlmsparams->get('ai_api_key', ''));
		$llmModel        = trim((string) $tjlmsparams->get('ai_llm_model', ''));
		$referencePrompt = trim((string) $tjlmsparams->get('ai_prompt_simulation_evaluation', ''));

		if ($apiKey === '')
		{
			return array('success' => false, 'prompt' => '', 'error' => 'No AI API key configured. Set one under Global Configuration > AI Settings.');
		}

		if ($aiModel !== 'openai')
		{
			return array('success' => false, 'prompt' => '', 'error' => 'The configured AI model "' . $aiModel . '" is not supported yet. Please select OpenAI in AI Settings.');
		}

		if ($llmModel === '')
		{
			return array('success' => false, 'prompt' => '', 'error' => 'No LLM Model configured. Set one under Global Configuration > AI Settings.');
		}

		if ($referencePrompt === '')
		{
			return array(
				'success' => false,
				'prompt'  => '',
				'error'   => 'No Formative Simulation prompt configured. Set one under Global Configuration > AI Settings > Simulation Prompt (Formative Mode) first.',
			);
		}

		$metaSystemPrompt = <<<PROMPT
You are an instructional designer who writes system prompts for an AI-driven, turn-based
formative roleplay training simulation.

You will be given:
1. A REFERENCE PROMPT below - a fully-working example of this kind of simulation, written for a
   different topic. It shows the exact structural contract every simulation of this kind must
   follow: a dual-persona setup (an in-character roleplay actor + an observing coach), a fixed
   turn budget, the literal tags <formative_feedback> and <roleplay_response> wrapping every
   non-final turn, a {{TURN}} placeholder for turn tracking, strict grounding rules (never
   inventing facts beyond the given source material), and a final turn that drops both personas
   and outputs ONLY a Markdown performance scorecard (using #/## headings, **bold**, and - bullets).
2. NEW SOURCE CONTENT below (from a different course) that the new simulation must be about instead.

Write a brand new system prompt, in the same overall shape as the reference, but entirely about
the new source content: invent an appropriate roleplay persona, scenario, and assessment
dimensions grounded in that content. Do not reuse the reference's persona, scenario, or
subject-matter specifics - only its structure.

Requirements (must match the reference exactly, since a downstream parser depends on these):
- Keep the same turn budget the reference uses (do not change the number of turns).
- Keep the literal tag names <formative_feedback> and <roleplay_response> for every turn before
  the final one.
- Keep a literal {{TURN}} placeholder wherever the reference tracks the current turn number.
- Keep the final turn's format: drop both personas and output ONLY a Markdown scorecard with
  heading(s), a scores section, strengths, development areas, and next steps - no roleplay tags.
- Ground every fact, rule, or scoring dimension in the new source content - never invent anything
  beyond it, mirroring the reference's own "strict grounding" requirement.

Output ONLY the new system prompt text. No commentary before or after it.

[REFERENCE PROMPT]
{$referencePrompt}
PROMPT;

		$userMessage = ($sourceTitle !== '' ? "New course/topic: {$sourceTitle}\n\n" : '') . "[NEW SOURCE CONTENT]\n" . $kaContent;

		$result = $this->callOpenAiForText($metaSystemPrompt, $userMessage, $llmModel, $apiKey);

		if (!$result['success'])
		{
			return array('success' => false, 'prompt' => '', 'error' => $result['error']);
		}

		$generatedPrompt = trim($result['text']);

		if ($generatedPrompt === '')
		{
			return array('success' => false, 'prompt' => '', 'error' => 'The AI did not return a usable simulation prompt.');
		}

		return array('success' => true, 'prompt' => $generatedPrompt, 'error' => '');
	}

	/**
	 * Build a KA-grounded Summative Simulation system prompt at lesson-creation time. Unlike
	 * Formative Simulation's reference prompt (a fully hand-written example written for one fixed
	 * scenario, which generateSimFormativePrompt() asks the AI to rewrite from scratch per topic),
	 * the admin-configured "Simulation Prompt (Summative Mode)" field (ai_prompt_simulation_coaching
	 * - again, the internal field name and its Global Configuration label don't match) is already a
	 * generic, reusable simulation ENGINE: its own text says it expects to be handed
	 * [LEARNING_MATERIAL], [GOAL_SHEET], [SIMULATION_CONTEXT], [MAX_TURNS] and, per turn,
	 * [CURRENT_TURN] as external data - it is not meant to be rewritten per topic. So this method
	 * keeps the reference prompt's instructional text 100% verbatim, and only generates the two
	 * pieces of data the engine needs but a KA doesn't hand over directly: a concise GOAL_SHEET
	 * (learner objectives) and a one/two-sentence SIMULATION_CONTEXT (the realistic on-the-job
	 * moment), both grounded in the selected KA content. LEARNING_MATERIAL, GOAL_SHEET,
	 * SIMULATION_CONTEXT and MAX_TURNS are then appended as a labelled data block after the
	 * reference prompt and stored once; CURRENT_TURN is appended fresh every turn by
	 * components/com_tjlms/controllers/ailesson.php::simsummativeturn() instead (the same reason
	 * simformativeturn() substitutes {{TURN}} at request time rather than at creation time) - it
	 * changes every request, so it can't be baked in here.
	 *
	 * @param   string  $kaContent    Concatenated markdown content of the selected Knowledge Artefact(s)
	 * @param   string  $sourceTitle  Knowledge Artefact title(s), given to the AI as context
	 *
	 * @return  array  array('success' => bool, 'prompt' => string, 'error' => string)
	 *
	 * @since  5.0.7
	 */
	public function generateSimSummativePrompt($kaContent, $sourceTitle = '')
	{
		$kaContent = trim((string) $kaContent);

		if ($kaContent === '')
		{
			return array('success' => false, 'prompt' => '', 'error' => 'No Knowledge Artefact content provided.');
		}

		$tjlmsparams     = ComponentHelper::getParams('com_tjlms');
		$aiModel         = $tjlmsparams->get('ai_model', 'openai');
		$apiKey          = trim((string) $tjlmsparams->get('ai_api_key', ''));
		$llmModel        = trim((string) $tjlmsparams->get('ai_llm_model', ''));
		$referencePrompt = trim((string) $tjlmsparams->get('ai_prompt_simulation_coaching', ''));

		if ($apiKey === '')
		{
			return array('success' => false, 'prompt' => '', 'error' => 'No AI API key configured. Set one under Global Configuration > AI Settings.');
		}

		if ($aiModel !== 'openai')
		{
			return array('success' => false, 'prompt' => '', 'error' => 'The configured AI model "' . $aiModel . '" is not supported yet. Please select OpenAI in AI Settings.');
		}

		if ($llmModel === '')
		{
			return array('success' => false, 'prompt' => '', 'error' => 'No LLM Model configured. Set one under Global Configuration > AI Settings.');
		}

		if ($referencePrompt === '')
		{
			return array(
				'success' => false,
				'prompt'  => '',
				'error'   => 'No Summative Simulation prompt configured. Set one under Global Configuration > AI Settings > Simulation Prompt (Summative Mode) first.',
			);
		}

		$metaSystemPrompt = <<<PROMPT
You are helping configure a training simulation engine. Given a course's source material, produce
ONLY a JSON object with exactly two keys:

- "goal_sheet": a concise, newline-separated list of 3-6 concrete learner objectives/success
  criteria for a roleplay simulation based on this material (what a learner should be able to
  demonstrate by the end).
- "simulation_context": one or two sentences describing the realistic on-the-job moment where this
  material would actually get used and tested.

Ground both strictly in the given source material - never invent objectives or a scenario the
material doesn't support. Output ONLY the JSON object, no commentary before or after it.
PROMPT;

		$userMessage = ($sourceTitle !== '' ? "Course/topic: {$sourceTitle}\n\n" : '') . "[SOURCE MATERIAL]\n" . $kaContent;

		$result = $this->callOpenAiForText($metaSystemPrompt, $userMessage, $llmModel, $apiKey, true);

		if (!$result['success'])
		{
			return array('success' => false, 'prompt' => '', 'error' => $result['error']);
		}

		$decoded = json_decode($result['text'], true);

		if (!is_array($decoded) || empty($decoded['goal_sheet']) || empty($decoded['simulation_context']))
		{
			return array('success' => false, 'prompt' => '', 'error' => 'The AI did not return a usable goal sheet/scenario context.');
		}

		$goalSheet         = trim((string) $decoded['goal_sheet']);
		$simulationContext = trim((string) $decoded['simulation_context']);

		$dataBlock = "\n\n----------------------------------------------------------------\n"
			. "[SESSION DATA - for this course; do not ask the learner for these, they are already provided]\n"
			. "----------------------------------------------------------------\n\n"
			. "[LEARNING_MATERIAL]\n" . $kaContent . "\n\n"
			. "[GOAL_SHEET]\n" . $goalSheet . "\n\n"
			. "[SIMULATION_CONTEXT]\n" . $simulationContext . "\n\n"
			. "[MAX_TURNS]\n" . self::SIM_SUMMATIVE_MAX_TURNS;

		return array('success' => true, 'prompt' => $referencePrompt . $dataBlock, 'error' => '');
	}

	/**
	 * Run one turn of a live, multi-turn chat conversation (system prompt + running history)
	 * against OpenAI. Unlike callOpenAiForText()/callOpenAiForJson() (one system + one user
	 * message, used to generate static AI lesson content once at creation time), this forwards a
	 * full alternating user/assistant history - used by the live Formative Simulation player
	 * (components/com_tjlms/controllers/ailesson.php::simformativeturn()) where each learner
	 * message needs the whole conversation so far as context.
	 *
	 * @param   string  $systemPrompt  System prompt (the lesson's stored, per-turn prompt)
	 * @param   array   $messages      Running history: array of array('role' => 'user'|'assistant', 'content' => string)
	 * @param   int     $maxTokens     Max tokens for this reply
	 *
	 * @return  array  array('success' => bool, 'text' => string, 'error' => string)
	 *
	 * @since  5.0.7
	 */
	public function chatTurn($systemPrompt, array $messages, $maxTokens = 1000)
	{
		$tjlmsparams = ComponentHelper::getParams('com_tjlms');
		$aiModel     = $tjlmsparams->get('ai_model', 'openai');
		$apiKey      = trim((string) $tjlmsparams->get('ai_api_key', ''));
		$llmModel    = trim((string) $tjlmsparams->get('ai_llm_model', ''));

		if ($apiKey === '' || $aiModel !== 'openai' || $llmModel === '')
		{
			return array('success' => false, 'text' => '', 'error' => 'AI is not fully configured. Set the API key and LLM model under Global Configuration > AI Settings.');
		}

		$chatMessages = array(array('role' => 'system', 'content' => (string) $systemPrompt));

		foreach ($messages as $message)
		{
			if (!isset($message['role'], $message['content']) || !in_array($message['role'], array('user', 'assistant'), true))
			{
				continue;
			}

			$chatMessages[] = array('role' => $message['role'], 'content' => (string) $message['content']);
		}

		$payload = json_encode(array(
			'model'       => $llmModel,
			'temperature' => 0.6,
			'max_tokens'  => (int) $maxTokens,
			'messages'    => $chatMessages,
		), JSON_INVALID_UTF8_SUBSTITUTE);

		if ($payload === false)
		{
			return array('success' => false, 'text' => '', 'error' => 'Could not encode the request to OpenAI as JSON.');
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
			CURLOPT_TIMEOUT    => 120,
		));

		$response = curl_exec($ch);
		$curlErr  = curl_error($ch);
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);

		if ($curlErr)
		{
			return array('success' => false, 'text' => '', 'error' => $curlErr);
		}

		$decoded = json_decode($response, true);

		if (isset($decoded['error']['message']))
		{
			return array('success' => false, 'text' => '', 'error' => 'OpenAI: ' . $decoded['error']['message']);
		}

		if ((int) $httpCode !== 200 || !isset($decoded['choices'][0]['message']['content']))
		{
			return array('success' => false, 'text' => '', 'error' => 'Unexpected OpenAI response (HTTP ' . $httpCode . ').');
		}

		return array('success' => true, 'text' => trim($decoded['choices'][0]['message']['content']), 'error' => '');
	}

	/**
	 * Generate a Micro Learning flashcard deck (alternating CONCEPT/ASSESSMENT cards) from the
	 * supplied Knowledge Artefact content, using the admin-configured Micro Learning prompt as the
	 * full system prompt and a strict JSON contract: {"course_title": "...", "cards": [{"type":
	 * "CONCEPT"|"ASSESSMENT", "headline", "body", "bullets": [...], "options": [...], "answer": n}]}.
	 *
	 * @param   string  $kaContent  Concatenated markdown content of the selected Knowledge Artefact(s)
	 * @param   string  $title      Course/artefact title, given to the AI as context
	 * @param   int     $courseId   Course id (unused beyond validation - Micro Learning has no media file)
	 *
	 * @return  array  array('success' => bool, 'html' => string, 'error' => string)
	 *
	 * @since  5.0.5
	 */
	public function generateMicroLearning($kaContent, $title, $courseId)
	{
		$kaContent = trim((string) $kaContent);
		$courseId  = (int) $courseId;

		if ($kaContent === '' || !$courseId)
		{
			return array('success' => false, 'html' => '', 'error' => 'No Knowledge Artefact content provided.');
		}

		$tjlmsparams  = ComponentHelper::getParams('com_tjlms');
		$aiModel      = $tjlmsparams->get('ai_model', 'openai');
		$apiKey       = trim((string) $tjlmsparams->get('ai_api_key', ''));
		$llmModel     = trim((string) $tjlmsparams->get('ai_llm_model', ''));
		$systemPrompt = trim((string) $tjlmsparams->get('ai_prompt_micro_learning', ''));

		if ($apiKey === '')
		{
			return array('success' => false, 'html' => '', 'error' => 'No AI API key configured. Set one under Global Configuration > AI Settings.');
		}

		if ($aiModel !== 'openai')
		{
			return array('success' => false, 'html' => '', 'error' => 'The configured AI model "' . $aiModel . '" is not supported yet. Please select OpenAI in AI Settings.');
		}

		if ($llmModel === '')
		{
			return array('success' => false, 'html' => '', 'error' => 'No LLM Model configured. Set one under Global Configuration > AI Settings.');
		}

		if ($systemPrompt === '')
		{
			return array(
				'success' => false,
				'html'    => '',
				'error'   => 'No Micro Learning prompt configured. Set one under Global Configuration > AI Settings > Micro Learning Prompt.',
			);
		}

		$userMessage = ($title !== '' ? "Course Title: {$title}\n\n" : '') . mb_substr($kaContent, 0, 5000);

		$result = $this->callOpenAiForJson($systemPrompt, $userMessage, $llmModel, $apiKey);

		if (!$result['success'])
		{
			return array('success' => false, 'html' => '', 'error' => $result['error']);
		}

		$cards = $this->parseMicroLearningCards($result['json']);

		if (empty($cards))
		{
			return array(
				'success' => false,
				'html'    => '',
				'error'   => 'The AI response did not contain any flashcards. Check that the Micro Learning Prompt '
					. 'asks for the {"cards": [{"type", "headline", "body", ...}]} JSON schema.',
			);
		}

		return array('success' => true, 'html' => $this->renderMicroLearningHtml($cards), 'error' => '');
	}

	/**
	 * Normalise the Micro Learning JSON response's cards into a consistent shape - 'bullets' and
	 * 'options' are always arrays (empty when not applicable) and 'answer' is always an int (-1
	 * when not applicable), so the renderer/frontend never have to guess which keys exist. A card
	 * claiming type ASSESSMENT without at least 2 usable options and a valid answer index is
	 * downgraded to CONCEPT rather than rendering a broken, unanswerable question. Drops any card
	 * with no headline and no body.
	 *
	 * @param   array  $json  Decoded JSON response
	 *
	 * @return  array  array of array('type', 'headline', 'body', 'bullets', 'options', 'answer')
	 *
	 * @since  5.0.5
	 */
	private function parseMicroLearningCards($json)
	{
		$cards = array();

		if (empty($json['cards']) || !is_array($json['cards']))
		{
			return $cards;
		}

		foreach ($json['cards'] as $row)
		{
			if (!is_array($row))
			{
				continue;
			}

			$headline = trim((string) ($row['headline'] ?? ''));
			$body     = trim((string) ($row['body'] ?? ''));

			if ($headline === '' && $body === '')
			{
				continue;
			}

			$bullets = array();

			foreach ((array) ($row['bullets'] ?? array()) as $bullet)
			{
				$bullet = trim((string) $bullet);

				if ($bullet !== '')
				{
					$bullets[] = $bullet;
				}
			}

			$options = array();

			foreach ((array) ($row['options'] ?? array()) as $option)
			{
				$option = trim((string) $option);

				if ($option !== '')
				{
					$options[] = $option;
				}
			}

			$answer = is_numeric($row['answer'] ?? null) ? (int) $row['answer'] : -1;
			$type   = strtoupper(trim((string) ($row['type'] ?? '')));

			if ($type !== 'ASSESSMENT' || count($options) < 2 || $answer < 0 || $answer >= count($options))
			{
				$type = 'CONCEPT';
			}

			$cards[] = array(
				'type'     => $type,
				'headline' => $headline,
				'body'     => $body,
				'bullets'  => $bullets,
				'options'  => $type === 'ASSESSMENT' ? $options : array(),
				'answer'   => $type === 'ASSESSMENT' ? $answer : -1,
			);
		}

		return $cards;
	}

	/**
	 * Render the Micro Learning flashcard deck into simple, extractable admin-preview HTML. As
	 * with the other AI lesson types, the ml-* classes exist purely as extraction anchors for
	 * TjlmsModelAilesson::extractMicroLearningCardsFromHtml() - the frontend renders its own richly
	 * styled, navigable deck from the extracted data. The correct option (if any) is marked with
	 * the ml-correct class rather than encoded positionally, so extraction doesn't have to trust
	 * option ordering surviving an admin edit.
	 *
	 * @param   array  $cards  array of array('type', 'headline', 'body', 'bullets', 'options', 'answer')
	 *
	 * @return  string
	 *
	 * @since  5.0.5
	 */
	private function renderMicroLearningHtml($cards)
	{
		$cardStyle    = 'border:1px solid #e5e5e5; border-radius:8px; padding:12px 16px; margin-bottom:10px; font-family:Arial,Helvetica,sans-serif;';
		$typeStyle    = 'font-size:11px; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#888; margin-bottom:6px;';
		$headlineStyle = 'font-size:14px; font-weight:700; color:#202020; margin-bottom:6px;';
		$bodyStyle    = 'font-size:12.5px; color:#444; margin-bottom:6px;';
		$optStyle     = 'font-size:12.5px; color:#333; padding:4px 0;';

		$html = '';

		foreach ($cards as $card)
		{
			$typeEsc     = htmlspecialchars($card['type'], ENT_QUOTES, 'UTF-8');
			$headlineEsc = htmlspecialchars($card['headline'], ENT_QUOTES, 'UTF-8');
			$bodyEsc     = htmlspecialchars($card['body'], ENT_QUOTES, 'UTF-8');

			$inner = '<div class="ml-type" style="' . $typeStyle . '">' . $typeEsc . '</div>'
				. '<div class="ml-headline" style="' . $headlineStyle . '">' . $headlineEsc . '</div>'
				. '<div class="ml-body" style="' . $bodyStyle . '">' . $bodyEsc . '</div>';

			if (!empty($card['bullets']))
			{
				$li = '';

				foreach ($card['bullets'] as $bullet)
				{
					$li .= '<li>' . htmlspecialchars($bullet, ENT_QUOTES, 'UTF-8') . '</li>';
				}

				$inner .= '<ul class="ml-bullets" style="margin:0 0 6px; padding-left:18px; font-size:12.5px; color:#444;">' . $li . '</ul>';
			}

			if ($card['type'] === 'ASSESSMENT' && !empty($card['options']))
			{
				$li = '';

				foreach ($card['options'] as $i => $option)
				{
					$optClass = 'ml-opt' . ($i === (int) $card['answer'] ? ' ml-correct' : '');
					$li      .= '<li class="' . $optClass . '" style="' . $optStyle . '">' . htmlspecialchars($option, ENT_QUOTES, 'UTF-8') . '</li>';
				}

				$inner .= '<ul class="ml-options" style="margin:0; padding-left:18px; list-style:none;">' . $li . '</ul>';
			}

			$html .= '<div class="ml-card" data-ml-type="' . $typeEsc . '" style="' . $cardStyle . '">' . $inner . '</div>';
		}

		return '<div class="ml-deck">' . $html . '</div>';
	}

	/**
	 * Generate a Nano Learning deck (a series of standalone, chat-sized "learning titbits", one
	 * idea per tip) from the supplied Knowledge Artefact content, using the admin-configured Nano
	 * Learning prompt as the full system prompt and a strict JSON contract matching
	 * administrator/nodetask/nanolearning.mjs: {"course_title", "tips": [{"day", "emoji", "tip",
	 * "why_it_matters", "think_about_it"}]}.
	 *
	 * @param   string  $kaContent  Concatenated markdown content of the selected Knowledge Artefact(s)
	 * @param   string  $title      Course/artefact title, given to the AI as context
	 * @param   int     $courseId   Course id (unused beyond validation - Nano Learning has no media file)
	 *
	 * @return  array  array('success' => bool, 'html' => string, 'error' => string)
	 *
	 * @since  5.0.7
	 */
	public function generateNanoLearning($kaContent, $title, $courseId)
	{
		$kaContent = trim((string) $kaContent);
		$courseId  = (int) $courseId;

		if ($kaContent === '' || !$courseId)
		{
			return array('success' => false, 'html' => '', 'error' => 'No Knowledge Artefact content provided.');
		}

		$tjlmsparams  = ComponentHelper::getParams('com_tjlms');
		$aiModel      = $tjlmsparams->get('ai_model', 'openai');
		$apiKey       = trim((string) $tjlmsparams->get('ai_api_key', ''));
		$llmModel     = trim((string) $tjlmsparams->get('ai_llm_model', ''));
		$systemPrompt = trim((string) $tjlmsparams->get('ai_prompt_nano_learning', ''));

		if ($apiKey === '')
		{
			return array('success' => false, 'html' => '', 'error' => 'No AI API key configured. Set one under Global Configuration > AI Settings.');
		}

		if ($aiModel !== 'openai')
		{
			return array('success' => false, 'html' => '', 'error' => 'The configured AI model "' . $aiModel . '" is not supported yet. Please select OpenAI in AI Settings.');
		}

		if ($llmModel === '')
		{
			return array('success' => false, 'html' => '', 'error' => 'No LLM Model configured. Set one under Global Configuration > AI Settings.');
		}

		if ($systemPrompt === '')
		{
			return array(
				'success' => false,
				'html'    => '',
				'error'   => 'No Nano Learning prompt configured. Set one under Global Configuration > AI Settings > Nano Learning Prompt.',
			);
		}

		$userMessage = ($title !== '' ? "Course Title: {$title}\n\n" : '') . mb_substr($kaContent, 0, 5000);

		$result = $this->callOpenAiForJson($systemPrompt, $userMessage, $llmModel, $apiKey);

		if (!$result['success'])
		{
			return array('success' => false, 'html' => '', 'error' => $result['error']);
		}

		$tips = $this->parseNanoLearningTips($result['json']);

		if (empty($tips))
		{
			return array(
				'success' => false,
				'html'    => '',
				'error'   => 'The AI response did not contain any tips. Check that the Nano Learning Prompt '
					. 'asks for the {"tips": [{"day", "emoji", "tip", "why_it_matters", "think_about_it"}]} JSON schema.',
			);
		}

		return array('success' => true, 'html' => $this->renderNanoLearningHtml($tips), 'error' => '');
	}

	/**
	 * Normalise the Nano Learning JSON response's tips into a consistent shape - 'day' is always an
	 * int (sequential position when missing/non-numeric, so the frontend never has to guess an
	 * ordering), and every text field is trimmed to a plain string. Drops any tip with no actual
	 * tip text (the one field the whole titbit is built around).
	 *
	 * @param   array  $json  Decoded JSON response
	 *
	 * @return  array  array of array('day' => int, 'emoji' => string, 'tip' => string,
	 *                  'why_it_matters' => string, 'think_about_it' => string)
	 *
	 * @since  5.0.7
	 */
	private function parseNanoLearningTips($json)
	{
		$tips = array();

		if (empty($json['tips']) || !is_array($json['tips']))
		{
			return $tips;
		}

		foreach ($json['tips'] as $row)
		{
			if (!is_array($row))
			{
				continue;
			}

			$tip = trim($this->stripHtmlTagsOnly((string) ($row['tip'] ?? '')));

			if ($tip === '')
			{
				continue;
			}

			$day = isset($row['day']) && is_numeric($row['day']) ? (int) $row['day'] : (count($tips) + 1);

			$tips[] = array(
				'day'            => $day,
				'emoji'          => trim((string) ($row['emoji'] ?? '')),
				'tip'            => $tip,
				'why_it_matters' => trim($this->stripHtmlTagsOnly((string) ($row['why_it_matters'] ?? ''))),
				'think_about_it' => trim($this->stripHtmlTagsOnly((string) ($row['think_about_it'] ?? ''))),
			);
		}

		return $tips;
	}

	/**
	 * Render the Nano Learning tip list into simple, extractable admin-preview HTML. As with the
	 * other AI lesson types, the nl-* classes exist purely as extraction anchors for
	 * TjlmsModelAilesson::extractNanoLearningTipsFromHtml() - the frontend renders its own richly
	 * styled tip list from the extracted data.
	 *
	 * @param   array  $tips  array of array('day', 'emoji', 'tip', 'why_it_matters', 'think_about_it')
	 *
	 * @return  string
	 *
	 * @since  5.0.7
	 */
	private function renderNanoLearningHtml($tips)
	{
		$tipStyle   = 'border:1px solid #e5e5e5; border-radius:8px; padding:12px 16px; margin-bottom:10px; font-family:Arial,Helvetica,sans-serif;';
		$dayStyle   = 'font-size:11px; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#888; margin-bottom:6px;';
		$tipTxtStyle = 'font-size:14px; font-weight:700; color:#202020; margin-bottom:6px;';
		$whyStyle   = 'font-size:12.5px; color:#1a56db; margin-bottom:4px;';
		$thinkStyle = 'font-size:12.5px; color:#666; font-style:italic;';

		$html = '';

		foreach ($tips as $tip)
		{
			$dayEsc   = htmlspecialchars('Day ' . (int) $tip['day'], ENT_QUOTES, 'UTF-8');
			$emojiEsc = htmlspecialchars($tip['emoji'], ENT_QUOTES, 'UTF-8');
			$tipEsc   = htmlspecialchars($tip['tip'], ENT_QUOTES, 'UTF-8');

			$inner = '<div class="nl-day" style="' . $dayStyle . '">' . $dayEsc . '</div>'
				. '<div class="nl-tip-text" style="' . $tipTxtStyle . '"><span class="nl-emoji">' . $emojiEsc . '</span> ' . $tipEsc . '</div>';

			if ($tip['why_it_matters'] !== '')
			{
				$inner .= '<div class="nl-why" style="' . $whyStyle . '">' . htmlspecialchars($tip['why_it_matters'], ENT_QUOTES, 'UTF-8') . '</div>';
			}

			if ($tip['think_about_it'] !== '')
			{
				$inner .= '<div class="nl-think" style="' . $thinkStyle . '">' . htmlspecialchars($tip['think_about_it'], ENT_QUOTES, 'UTF-8') . '</div>';
			}

			$html .= '<div class="nl-tip" data-nl-day="' . (int) $tip['day'] . '" style="' . $tipStyle . '">' . $inner . '</div>';
		}

		return '<div class="nl-deck">' . $html . '</div>';
	}

	/**
	 * Generate a TL;DR audio summary from the supplied Knowledge Artefact content: writes a
	 * spoken-word script via the LLM (using the admin-configured TL;DR Audio prompt as the
	 * system prompt), converts it to speech via the configured TTS provider, saves the MP3
	 * under the course's media folder, and renders an HTML player + script transcript.
	 *
	 * @param   string  $kaContent  Concatenated markdown content of the selected Knowledge Artefact(s)
	 * @param   string  $title      Course/artefact title, given to the AI as context
	 * @param   int     $courseId   Course id, used to place the generated audio file
	 *
	 * @return  array  array('success' => bool, 'html' => string, 'error' => string)
	 *
	 * @since  5.0.3
	 */
	public function generateTldrAudio($kaContent, $title, $courseId)
	{
		$kaContent = trim((string) $kaContent);
		$courseId  = (int) $courseId;

		if ($kaContent === '' || !$courseId)
		{
			return array('success' => false, 'html' => '', 'error' => 'No Knowledge Artefact content provided.');
		}

		$tjlmsparams  = ComponentHelper::getParams('com_tjlms');
		$aiModel      = $tjlmsparams->get('ai_model', 'openai');
		$apiKey       = trim((string) $tjlmsparams->get('ai_api_key', ''));
		$llmModel     = trim((string) $tjlmsparams->get('ai_llm_model', ''));
		$systemPrompt = trim((string) $tjlmsparams->get('ai_prompt_tldr_audio', ''));
		$ttsApiKey    = trim((string) $tjlmsparams->get('ai_tts_api_key', ''));
		$ttsVoiceId   = trim((string) $tjlmsparams->get('ai_tts_voice_id', ''));
		$ttsModel     = trim((string) $tjlmsparams->get('ai_tts_model', ''));

		if ($apiKey === '')
		{
			return array('success' => false, 'html' => '', 'error' => 'No AI API key configured. Set one under Global Configuration > AI Settings.');
		}

		if ($aiModel !== 'openai')
		{
			return array('success' => false, 'html' => '', 'error' => 'The configured AI model "' . $aiModel . '" is not supported yet. Please select OpenAI in AI Settings.');
		}

		if ($llmModel === '')
		{
			return array('success' => false, 'html' => '', 'error' => 'No LLM Model configured. Set one under Global Configuration > AI Settings.');
		}

		if ($systemPrompt === '')
		{
			return array(
				'success' => false,
				'html'    => '',
				'error'   => 'No TL;DR audio prompt configured. Set one under Global Configuration > AI Settings > TL;DR Audio Prompt.',
			);
		}

		if ($ttsApiKey === '' || $ttsVoiceId === '' || $ttsModel === '')
		{
			return array(
				'success' => false,
				'html'    => '',
				'error'   => 'Text-to-speech is not fully configured. Set the TTS API key, voice ID and model under Global Configuration > AI Settings.',
			);
		}

		$userMessage = ($title !== '' ? "Course Title: {$title}\n\n" : '') . $kaContent;

		$scriptResult = $this->callOpenAiForText($systemPrompt, $userMessage, $llmModel, $apiKey);

		if (!$scriptResult['success'])
		{
			return array('success' => false, 'html' => '', 'error' => $scriptResult['error']);
		}

		$script = $scriptResult['text'];

		if ($script === '')
		{
			return array('success' => false, 'html' => '', 'error' => 'The AI returned an empty script.');
		}

		$ttsResult = $this->generateSpeechAudio($script, $ttsApiKey, $ttsVoiceId, $ttsModel);

		if (!$ttsResult['success'])
		{
			return array('success' => false, 'html' => '', 'error' => $ttsResult['error']);
		}

		$courseFolder = 'media/com_tjlms/courses/' . $courseId . '/';
		$absFolder    = JPATH_SITE . '/' . $courseFolder;

		if (!Folder::exists($absFolder))
		{
			Folder::create($absFolder);
		}

		$filename     = 'tldr_audio_' . uniqid() . '.mp3';
		$relativePath = $courseFolder . $filename;

		if (!File::write($absFolder . $filename, $ttsResult['audio']))
		{
			return array('success' => false, 'html' => '', 'error' => 'Failed to save the generated audio file.');
		}

		$audioUrl = Uri::root(true) . '/' . $relativePath;

		return array('success' => true, 'html' => $this->renderTldrAudioHtml($audioUrl, $script), 'error' => '');
	}

	/**
	 * Generate a two-host teaching podcast from the supplied Knowledge Artefact content: writes
	 * a dialogue script via the LLM (parsing its [HOST_EXPERT]:/[HOST_LEARNER]: line format),
	 * converts it to speech via the TTS provider's multi-voice dialogue endpoint (batched to
	 * stay under its per-request character limit, mirroring administrator/nodetask/podcast.mjs),
	 * saves the combined MP3 under the course's media folder, and renders an HTML player.
	 * Optionally also generates Show Notes + HTML visual assets via a separate prompt/call.
	 *
	 * @param   string  $kaContent           Concatenated markdown content of the selected Knowledge Artefact(s)
	 * @param   string  $title               Course/artefact title, given to the AI as context
	 * @param   int     $courseId            Course id, used to place the generated audio file
	 * @param   bool    $generateNotesAssets Whether to also generate Show Notes + HTML visual assets
	 *
	 * @return  array  array('success' => bool, 'html' => string, 'error' => string)
	 *
	 * @since  5.0.4
	 */
	public function generatePodcast($kaContent, $title, $courseId, $generateNotesAssets = false)
	{
		$kaContent = trim((string) $kaContent);
		$courseId  = (int) $courseId;

		if ($kaContent === '' || !$courseId)
		{
			return array('success' => false, 'html' => '', 'error' => 'No Knowledge Artefact content provided.');
		}

		$tjlmsparams  = ComponentHelper::getParams('com_tjlms');
		$aiModel      = $tjlmsparams->get('ai_model', 'openai');
		$apiKey       = trim((string) $tjlmsparams->get('ai_api_key', ''));
		$llmModel     = trim((string) $tjlmsparams->get('ai_llm_model', ''));
		$systemPrompt = trim((string) $tjlmsparams->get('ai_prompt_podcast', ''));
		$ttsApiKey    = trim((string) $tjlmsparams->get('ai_tts_api_key', ''));
		$voiceHost1   = trim((string) $tjlmsparams->get('ai_podcast_voice_host1', ''));
		$voiceHost2   = trim((string) $tjlmsparams->get('ai_podcast_voice_host2', ''));

		if ($apiKey === '')
		{
			return array('success' => false, 'html' => '', 'error' => 'No AI API key configured. Set one under Global Configuration > AI Settings.');
		}

		if ($aiModel !== 'openai')
		{
			return array('success' => false, 'html' => '', 'error' => 'The configured AI model "' . $aiModel . '" is not supported yet. Please select OpenAI in AI Settings.');
		}

		if ($llmModel === '')
		{
			return array('success' => false, 'html' => '', 'error' => 'No LLM Model configured. Set one under Global Configuration > AI Settings.');
		}

		if ($systemPrompt === '')
		{
			return array(
				'success' => false,
				'html'    => '',
				'error'   => 'No Podcast prompt configured. Set one under Global Configuration > AI Settings > Podcast Prompt.',
			);
		}

		if ($ttsApiKey === '' || $voiceHost1 === '' || $voiceHost2 === '')
		{
			return array(
				'success' => false,
				'html'    => '',
				'error'   => 'Podcast text-to-speech is not fully configured. Set the TTS API key and both host voice IDs under Global Configuration > AI Settings.',
			);
		}

		// Match administrator/nodetask/podcast.mjs, which slices the extracted content to the
		// first 5000 characters before handing it to the LLM (extractedText.slice(0, 5000)).
		$userMessage = ($title !== '' ? "Course Title: {$title}\n\n" : '') . mb_substr($kaContent, 0, 500);

		$scriptResult = $this->callOpenAiForText($systemPrompt, $userMessage, $llmModel, $apiKey);

		if (!$scriptResult['success'])
		{
			return array('success' => false, 'html' => '', 'error' => $scriptResult['error']);
		}

		$turns = $this->parsePodcastScript($scriptResult['text']);

		if (empty($turns))
		{
			return array(
				'success' => false,
				'html'    => '',
				'error'   => 'Could not find any [HOST_EXPERT]:/[HOST_LEARNER]: lines in the AI response. Check '
					. 'that the Podcast Prompt asks for that script format.',
			);
		}

		$notesAssets = null;

		if ($generateNotesAssets)
		{
			$notesAssetsResult = $this->generatePodcastNotesAssets($kaContent, $title, $llmModel, $apiKey);

			if (!$notesAssetsResult['success'])
			{
				return array('success' => false, 'html' => '', 'error' => $notesAssetsResult['error']);
			}

			$notesAssets = $notesAssetsResult['data'];
		}

		$turnsForAudio = self::TESTING_SHORT_PODCAST_AUDIO ? $this->capTurnsForShortClip($turns) : $turns;

		$audioResult = $this->generateDialogueAudio($turnsForAudio, $ttsApiKey, $voiceHost1, $voiceHost2);

		if (!$audioResult['success'])
		{
			return array('success' => false, 'html' => '', 'error' => $audioResult['error']);
		}

		$courseFolder = 'media/com_tjlms/courses/' . $courseId . '/';
		$absFolder    = JPATH_SITE . '/' . $courseFolder;

		if (!Folder::exists($absFolder))
		{
			Folder::create($absFolder);
		}

		$filename     = 'podcast_' . uniqid() . '.mp3';
		$relativePath = $courseFolder . $filename;

		if (!File::write($absFolder . $filename, $audioResult['audio']))
		{
			return array('success' => false, 'html' => '', 'error' => 'Failed to save the generated audio file.');
		}

		$audioUrl = Uri::root(true) . '/' . $relativePath;

		return array('success' => true, 'html' => $this->renderPodcastHtml($audioUrl, $turns, $notesAssets), 'error' => '');
	}

	/**
	 * Parse the podcast script's [HOST_EXPERT]:/[HOST_LEARNER]: line format into the
	 * ('host' => 'Host 1'|'Host 2', 'text' => string) turns generateDialogueAudio() expects.
	 * Ignores [TIMESTAMP: ...] and [VISUAL_ASSET_REFERENCE: ...] cue lines, and drops
	 * everything from the "---[SHOW_NOTES..." section onward - that's handled by a separate
	 * prompt/call (see generatePodcastNotesAssets()) rather than parsed out of this script.
	 *
	 * @param   string  $text  Raw script response from the AI
	 *
	 * @return  array  array of array('host' => 'Host 1'|'Host 2', 'text' => string)
	 *
	 * @since  5.0.4
	 */
	private function parsePodcastScript($text)
	{
		$text  = (string) $text;
		$parts = preg_split('/-{2,}\s*\[\s*SHOW_NOTES/i', $text);
		$text  = $parts[0];

		$turns = array();

		foreach (preg_split('/\r\n|\r|\n/', $text) as $line)
		{
			$line = trim($line);

			if ($line === '' || preg_match('/^\[\s*(TIMESTAMP|VISUAL_ASSET_REFERENCE)\b/i', $line))
			{
				continue;
			}

			if (preg_match('/^\[\s*HOST_EXPERT\s*\]\s*:\s*(.+)$/i', $line, $m))
			{
				$turns[] = array('host' => 'Host 1', 'text' => trim($m[1]));
			}
			elseif (preg_match('/^\[\s*HOST_LEARNER\s*\]\s*:\s*(.+)$/i', $line, $m))
			{
				$turns[] = array('host' => 'Host 2', 'text' => trim($m[1]));
			}
		}

		return $turns;
	}

	/**
	 * Generate the podcast's Show Notes + HTML visual assets via a dedicated JSON-contract
	 * prompt, separate from the spoken dialogue script.
	 *
	 * @param   string  $kaContent  Concatenated markdown content of the selected Knowledge Artefact(s)
	 * @param   string  $title      Course/artefact title, given to the AI as context
	 * @param   string  $llmModel   OpenAI model name
	 * @param   string  $apiKey     OpenAI API key
	 *
	 * @return  array  array('success' => bool, 'data' => array|null, 'error' => string)
	 *
	 * @since  5.0.4
	 */
	private function generatePodcastNotesAssets($kaContent, $title, $llmModel, $apiKey)
	{
		$tjlmsparams  = ComponentHelper::getParams('com_tjlms');
		$systemPrompt = trim((string) $tjlmsparams->get('ai_prompt_podcast_notes_assets', ''));

		if ($systemPrompt === '')
		{
			return array(
				'success' => false,
				'data'    => null,
				'error'   => 'No Podcast Show Notes & Assets prompt configured. Set one under Global '
					. 'Configuration > AI Settings > Podcast Show Notes & Assets Prompt.',
			);
		}

		$userMessage = ($title !== '' ? "Course Title: {$title}\n\n" : '') . mb_substr($kaContent, 0, 5000);

		$result = $this->callOpenAiForJson($systemPrompt, $userMessage, $llmModel, $apiKey);

		if (!$result['success'])
		{
			return array('success' => false, 'data' => null, 'error' => $result['error']);
		}

		$data = $result['json'];

		if (empty($data['show_notes']) || !is_array($data['show_notes']) || empty($data['assets']) || !is_array($data['assets']))
		{
			return array(
				'success' => false,
				'data'    => null,
				'error'   => 'The AI response was missing show_notes or assets.',
			);
		}

		return array('success' => true, 'data' => $data, 'error' => '');
	}

	/**
	 * Strip <script> tags and inline event-handler attributes from AI-generated asset HTML
	 * before embedding it in a stored lesson, as a defensive measure - the prompt instructs the
	 * model not to include them, but this content may end up displayed to learners.
	 *
	 * @param   string  $html  Raw HTML fragment
	 *
	 * @return  string
	 *
	 * @since  5.0.4
	 */
	private function sanitizeAssetHtml($html)
	{
		$html = preg_replace('#<script\b[^>]*>.*?</script>#is', '', (string) $html);
		$html = preg_replace('/\son\w+\s*=\s*"[^"]*"/i', '', $html);
		$html = preg_replace("/\son\w+\s*=\s*'[^']*'/i", '', $html);

		return $html;
	}

	/**
	 * Trim a full podcast script down to the leading turns whose combined text is roughly
	 * enough for a ~10-20 second clip (at typical TTS speaking pace), so testing doesn't spend
	 * ElevenLabs credits generating the full-length podcast audio. See
	 * TESTING_SHORT_PODCAST_AUDIO.
	 *
	 * @param   array  $turns     array of array('host' => 'Host 1'|'Host 2', 'text' => string)
	 * @param   int    $maxChars  Approximate character budget for the clip
	 *
	 * @return  array
	 *
	 * @since  5.0.4
	 */
	private function capTurnsForShortClip($turns, $maxChars = 180)
	{
		$capped = array();
		$len    = 0;

		foreach ($turns as $turn)
		{
			if (!empty($capped) && $len >= $maxChars)
			{
				break;
			}

			$capped[] = $turn;
			$len     += strlen($turn['text']);
		}

		return $capped;
	}

	/**
	 * Call the TTS provider's multi-voice dialogue endpoint, batching turns to stay under its
	 * per-request character limit, and concatenate the resulting MP3 chunks.
	 *
	 * @param   array   $turns       array of array('host' => 'Host 1'|'Host 2', 'text' => string)
	 * @param   string  $apiKey      TTS provider API key
	 * @param   string  $voiceHost1  Voice id for Host 1
	 * @param   string  $voiceHost2  Voice id for Host 2
	 *
	 * @return  array  array('success' => bool, 'audio' => string, 'error' => string) - 'audio' is raw binary MP3 data
	 *
	 * @since  5.0.4
	 */
	private function generateDialogueAudio($turns, $apiKey, $voiceHost1, $voiceHost2)
	{
		$maxChars   = 4800;
		$batches    = array();
		$current    = array();
		$currentLen = 0;

		foreach ($turns as $turn)
		{
			$len = strlen($turn['text']);

			if (!empty($current) && ($currentLen + $len) > $maxChars)
			{
				$batches[]  = $current;
				$current    = array();
				$currentLen = 0;
			}

			$current[] = array(
				'text'     => $turn['text'],
				'voice_id' => $turn['host'] === 'Host 1' ? $voiceHost1 : $voiceHost2,
			);
			$currentLen += $len;
		}

		if (!empty($current))
		{
			$batches[] = $current;
		}

		$audio = '';

		foreach ($batches as $batch)
		{
			$payload = json_encode(array('inputs' => $batch), JSON_INVALID_UTF8_SUBSTITUTE);

			if ($payload === false)
			{
				return array('success' => false, 'audio' => '', 'error' => 'Could not encode the request to the text-to-speech provider as JSON.');
			}

			$ch = curl_init('https://api.elevenlabs.io/v1/text-to-dialogue');

			curl_setopt_array($ch, array(
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_POST           => true,
				CURLOPT_HTTPHEADER     => array(
					'Content-Type: application/json',
					'xi-api-key: ' . $apiKey,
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
				return array('success' => false, 'audio' => '', 'error' => $curlErr);
			}

			if ((int) $httpCode !== 200)
			{
				$errBody = json_decode((string) $response, true);
				$errMsg  = !empty($errBody['detail']['message']) ? $errBody['detail']['message'] : ('HTTP ' . $httpCode);

				return array('success' => false, 'audio' => '', 'error' => 'Text-to-speech provider: ' . $errMsg);
			}

			$audio .= $response;
		}

		return array('success' => true, 'audio' => $audio, 'error' => '');
	}

	/**
	 * Render the audio player + full transcript. Inline-styled throughout, since this HTML is
	 * stored raw and displayed wherever it ends up without any guarantee an external stylesheet
	 * is loaded.
	 *
	 * @param   string  $audioUrl  Public URL of the generated MP3
	 * @param   array   $turns     array of array('host' => 'Host 1'|'Host 2', 'text' => string)
	 *
	 * @return  string
	 *
	 * @since  5.0.4
	 */
	private function renderPodcastHtml($audioUrl, $turns, $notesAssets = null)
	{
		$audioUrlEsc = htmlspecialchars($audioUrl, ENT_QUOTES, 'UTF-8');
		$audioPlayer = '<audio controls style="width:100%; margin-bottom:16px;" src="' . $audioUrlEsc . '"></audio>';

		if (empty($notesAssets))
		{
			$headerStyle = 'font-size:12px; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#9a9a9a; margin:16px 0 10px;';
			$turnStyle   = 'margin:0 0 12px; line-height:1.6; font-size:15px; color:#333;';
			$hostStyle   = 'font-weight:700; color:#1a56db; margin-right:6px;';

			$transcript = '';

			foreach ($turns as $turn)
			{
				$hostEsc = htmlspecialchars($turn['host'], ENT_QUOTES, 'UTF-8');
				$textEsc = htmlspecialchars($turn['text'], ENT_QUOTES, 'UTF-8');

				$transcript .= '<p style="' . $turnStyle . '"><span style="' . $hostStyle . '">' . $hostEsc . ':</span> ' . $textEsc . '</p>';
			}

			return '<div style="border:1px solid #e5e5e5; border-radius:10px; padding:24px; background:#fff; font-family:Arial,Helvetica,sans-serif;">'
				. $audioPlayer
				. '<div style="' . $headerStyle . '">Transcript</div>'
				. $transcript
				. '</div>';
		}

		$uid = 'pod' . substr(md5(uniqid('', true)), 0, 8);

		$notesHtml = '';

		foreach ($notesAssets['show_notes'] as $note)
		{
			$titleEsc = htmlspecialchars((string) ($note['title'] ?? ''), ENT_QUOTES, 'UTF-8');
			$bodyEsc  = htmlspecialchars((string) ($note['body'] ?? ''), ENT_QUOTES, 'UTF-8');

			$notesHtml .= '<div style="border:1px solid #e3e6ec; border-radius:8px; padding:14px 16px; margin-bottom:12px; background:#fff;">'
				. '<div style="font-weight:700; font-size:14px; margin-bottom:6px; color:#202020;">' . $titleEsc . '</div>'
				. '<div style="font-size:13px; color:#444; line-height:1.5;">' . $bodyEsc . '</div>'
				. '</div>';
		}

		$assetCount = count($notesAssets['assets']);
		$assetsHtml = '';

		foreach ($notesAssets['assets'] as $asset)
		{
			$assetTitleEsc = htmlspecialchars((string) ($asset['title'] ?? ''), ENT_QUOTES, 'UTF-8');
			$badgeEsc      = htmlspecialchars((string) ($asset['badge'] ?? 'Visual'), ENT_QUOTES, 'UTF-8');
			$assetHtmlSafe = $this->sanitizeAssetHtml((string) ($asset['html'] ?? ''));

			$assetsHtml .= '<div style="border:1px solid #e3e6ec; border-radius:8px; padding:14px 16px; margin-bottom:16px; background:#fff;">'
				. '<div style="display:flex; align-items:center; gap:8px; margin-bottom:10px;">'
					. '<span style="font-weight:700; font-size:14px; color:#202020;">' . $assetTitleEsc . '</span>'
					. '<span style="font-size:11px; font-weight:700; text-transform:uppercase; color:#2563EB; background:#EBF1FD; border-radius:999px; padding:2px 10px;">' . $badgeEsc . '</span>'
				. '</div>'
				. $assetHtmlSafe
				. '</div>';
		}

		$tabActiveStyle   = 'padding:10px 4px; font-size:14px; font-weight:600; color:#1a56db; border-bottom:2px solid #1a56db; cursor:pointer;';
		$tabInactiveStyle = 'padding:10px 4px; font-size:14px; font-weight:600; color:#666; border-bottom:2px solid transparent; cursor:pointer;';

		$showTab = "document.getElementById('{$uid}_panel_notes').style.display=(this.id==='{$uid}_tab_notes')?'block':'none';"
			. "document.getElementById('{$uid}_panel_assets').style.display=(this.id==='{$uid}_tab_assets')?'block':'none';"
			. "document.getElementById('{$uid}_tab_notes').setAttribute('style', this.id==='{$uid}_tab_notes'?'{$tabActiveStyle}':'{$tabInactiveStyle}');"
			. "document.getElementById('{$uid}_tab_assets').setAttribute('style', this.id==='{$uid}_tab_assets'?'{$tabActiveStyle}':'{$tabInactiveStyle}');";

		return '<div style="border:1px solid #e5e5e5; border-radius:10px; padding:24px; background:#fff; font-family:Arial,Helvetica,sans-serif;">'
			. $audioPlayer
			. '<div style="display:flex; gap:24px; border-bottom:1px solid #e3e6ec; margin-bottom:16px;">'
				. '<div id="' . $uid . '_tab_notes" style="' . $tabActiveStyle . '" onclick="' . htmlspecialchars($showTab, ENT_QUOTES, 'UTF-8') . '">Show Notes</div>'
				. '<div id="' . $uid . '_tab_assets" style="' . $tabInactiveStyle . '" onclick="' . htmlspecialchars($showTab, ENT_QUOTES, 'UTF-8') . '">Assets (' . $assetCount . ')</div>'
			. '</div>'
			. '<div id="' . $uid . '_panel_notes">' . $notesHtml . '</div>'
			. '<div id="' . $uid . '_panel_assets" style="display:none;">' . $assetsHtml . '</div>'
			. '</div>';
	}

	/**
	 * Call OpenAI Chat Completions expecting a strict-JSON response, and parse it.
	 *
	 * @param   string  $systemPrompt  System prompt
	 * @param   string  $userMessage   User message
	 * @param   string  $model         OpenAI model name
	 * @param   string  $apiKey        OpenAI API key
	 *
	 * @return  array  array('success' => bool, 'json' => array, 'error' => string)
	 *
	 * @since  5.0.3
	 */
	private function callOpenAiForJson($systemPrompt, $userMessage, $model, $apiKey)
	{
		$payload = json_encode(array(
			'model'       => $model,
			'temperature' => 0.2,
			'messages'    => array(
				array('role' => 'system', 'content' => $systemPrompt),
				array('role' => 'user', 'content' => $userMessage),
			),
		), JSON_INVALID_UTF8_SUBSTITUTE);

		if ($payload === false)
		{
			return array('success' => false, 'json' => array(), 'error' => 'Could not encode the request to OpenAI as JSON.');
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
			CURLOPT_TIMEOUT    => 120,
		));

		$response = curl_exec($ch);
		$curlErr  = curl_error($ch);
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);

		if ($curlErr)
		{
			return array('success' => false, 'json' => array(), 'error' => $curlErr);
		}

		$decoded = json_decode($response, true);

		if (isset($decoded['error']['message']))
		{
			return array('success' => false, 'json' => array(), 'error' => 'OpenAI: ' . $decoded['error']['message']);
		}

		if ((int) $httpCode !== 200 || !isset($decoded['choices'][0]['message']['content']))
		{
			return array('success' => false, 'json' => array(), 'error' => 'Unexpected OpenAI response (HTTP ' . $httpCode . ').');
		}

		$raw     = trim($decoded['choices'][0]['message']['content']);
		$cleaned = trim(preg_replace('/```json|```/', '', $raw));
		$json    = json_decode($cleaned, true);

		if (!is_array($json))
		{
			return array('success' => false, 'json' => array(), 'error' => 'The AI did not return valid JSON.');
		}

		return array('success' => true, 'json' => $json, 'error' => '');
	}

	/**
	 * Call OpenAI Chat Completions expecting a plain-text response (no JSON contract), or -
	 * when $forceJsonMode is true - a syntactically guaranteed-valid JSON response. That
	 * guarantee comes from OpenAI's own `response_format: json_object` constraint on the model's
	 * token sampling, not from anything this method parses afterwards - it's the fix for the
	 * class of bug where a model asked (only in the prompt text) to "return only JSON" still
	 * emits a stray unescaped quote inside a string value and produces almost-but-not-quite-valid
	 * JSON. OpenAI requires the word "json" to appear somewhere in the messages before it will
	 * honour this, which every JSON-contract prompt already satisfies.
	 *
	 * @param   string  $systemPrompt   System prompt
	 * @param   string  $userMessage    User message
	 * @param   string  $model          OpenAI model name
	 * @param   string  $apiKey         OpenAI API key
	 * @param   bool    $forceJsonMode  Whether to constrain the response to valid JSON
	 *
	 * @return  array  array('success' => bool, 'text' => string, 'error' => string)
	 *
	 * @since  5.0.3
	 */
	private function callOpenAiForText($systemPrompt, $userMessage, $model, $apiKey, $forceJsonMode = false)
	{
		$payloadData = array(
			'model'       => $model,
			'temperature' => 0.4,
			'messages'    => array(
				array('role' => 'system', 'content' => $systemPrompt),
				array('role' => 'user', 'content' => $userMessage),
			),
		);

		if ($forceJsonMode)
		{
			$payloadData['response_format'] = array('type' => 'json_object');
		}

		$payload = json_encode($payloadData, JSON_INVALID_UTF8_SUBSTITUTE);

		if ($payload === false)
		{
			return array('success' => false, 'text' => '', 'error' => 'Could not encode the request to OpenAI as JSON.');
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
			CURLOPT_TIMEOUT    => 120,
		));

		$response = curl_exec($ch);
		$curlErr  = curl_error($ch);
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);

		if ($curlErr)
		{
			return array('success' => false, 'text' => '', 'error' => $curlErr);
		}

		$decoded = json_decode($response, true);

		if (isset($decoded['error']['message']))
		{
			return array('success' => false, 'text' => '', 'error' => 'OpenAI: ' . $decoded['error']['message']);
		}

		if ((int) $httpCode !== 200 || !isset($decoded['choices'][0]['message']['content']))
		{
			return array('success' => false, 'text' => '', 'error' => 'Unexpected OpenAI response (HTTP ' . $httpCode . ').');
		}

		$raw     = trim($decoded['choices'][0]['message']['content']);
		$cleaned = trim(preg_replace('/```[a-z]*|```/', '', $raw));

		return array('success' => true, 'text' => $cleaned, 'error' => '');
	}

	/**
	 * Call the configured TTS provider (ElevenLabs) to synthesize speech for the given script.
	 *
	 * @param   string  $script   Plain-text script to narrate
	 * @param   string  $apiKey   TTS provider API key
	 * @param   string  $voiceId  TTS provider voice id
	 * @param   string  $model    TTS provider model id
	 *
	 * @return  array  array('success' => bool, 'audio' => string, 'error' => string) - 'audio' is raw binary MP3 data
	 *
	 * @since  5.0.3
	 */
	private function generateSpeechAudio($script, $apiKey, $voiceId, $model)
	{
		$payload = json_encode(array(
			'text'           => $script,
			'model_id'       => $model,
			'voice_settings' => array('stability' => 0.5, 'similarity_boost' => 0.75),
		), JSON_INVALID_UTF8_SUBSTITUTE);

		if ($payload === false)
		{
			return array('success' => false, 'audio' => '', 'error' => 'Could not encode the request to the text-to-speech provider as JSON.');
		}

		$ch = curl_init('https://api.elevenlabs.io/v1/text-to-speech/' . rawurlencode($voiceId));

		curl_setopt_array($ch, array(
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_POST           => true,
			CURLOPT_HTTPHEADER     => array(
				'Content-Type: application/json',
				'xi-api-key: ' . $apiKey,
			),
			CURLOPT_POSTFIELDS => $payload,
			CURLOPT_TIMEOUT    => 120,
		));

		$response = curl_exec($ch);
		$curlErr  = curl_error($ch);
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);

		if ($curlErr)
		{
			return array('success' => false, 'audio' => '', 'error' => $curlErr);
		}

		if ((int) $httpCode !== 200)
		{
			$errBody = json_decode((string) $response, true);
			$errMsg  = !empty($errBody['detail']['message']) ? $errBody['detail']['message'] : ('HTTP ' . $httpCode);

			return array('success' => false, 'audio' => '', 'error' => 'Text-to-speech provider: ' . $errMsg);
		}

		return array('success' => true, 'audio' => $response, 'error' => '');
	}

	/**
	 * Render the generated audio + script into a simple HTML player + transcript. Inline-styled
	 * throughout, since this HTML is stored raw and displayed wherever it ends up without any
	 * guarantee an external stylesheet is loaded.
	 *
	 * @param   string  $audioUrl  Public URL of the generated MP3
	 * @param   string  $script    The narrated script text, for display as a transcript
	 *
	 * @return  string
	 *
	 * @since  5.0.3
	 */
	private function renderTldrAudioHtml($audioUrl, $script)
	{
		$audioUrlEsc = htmlspecialchars($audioUrl, ENT_QUOTES, 'UTF-8');
		$scriptEsc   = nl2br(htmlspecialchars($script, ENT_QUOTES, 'UTF-8'));

		$headerStyle = 'font-size:12px; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#9a9a9a; margin:16px 0 10px;';
		$textStyle   = 'margin:0; line-height:1.6; font-size:15px; color:#333;';

		return '<div style="border:1px solid #e5e5e5; border-radius:10px; padding:24px; background:#fff; font-family:Arial,Helvetica,sans-serif;">'
			. '<audio controls style="width:100%;" src="' . $audioUrlEsc . '"></audio>'
			. '<div style="' . $headerStyle . '">Script</div>'
			. '<p style="' . $textStyle . '">' . $scriptEsc . '</p>'
			. '</div>';
	}

	/**
	 * Render the AI's 3-section JSON into the fixed 3-column HTML layout. Inline-styled
	 * throughout, since this HTML is stored raw and displayed wherever it ends up without
	 * any guarantee an external stylesheet is loaded.
	 *
	 * @param   array  $sections  array('what_is_this_about', 'why_important', 'what_youll_do' => array)
	 *
	 * @return  string
	 *
	 * @since  5.0.3
	 */
	private function renderTldrHtml($sections)
	{
		$whatIsThisAbout = htmlspecialchars((string) $sections['what_is_this_about'], ENT_QUOTES, 'UTF-8');
		$whyImportant    = htmlspecialchars((string) $sections['why_important'], ENT_QUOTES, 'UTF-8');

		$bullets = '';

		foreach ((array) $sections['what_youll_do'] as $item)
		{
			$bullets .= '<li style="margin:0 0 14px; padding-left:22px; position:relative;">'
				. '<span style="position:absolute; left:0; color:#1a56db;">&#8594;</span>'
				. htmlspecialchars((string) $item, ENT_QUOTES, 'UTF-8')
				. '</li>';
		}

		$headerStyle = 'font-size:12px; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#9a9a9a; margin:0 0 14px;';
		$textStyle   = 'margin:0; line-height:1.6; font-size:15px; color:#333;';
		$colBase     = 'flex:1 1 220px; min-width:220px; padding:4px 24px;';

		return '<div style="display:flex; flex-wrap:wrap; border:1px solid #e5e5e5; border-radius:10px; padding:24px 4px; background:#fff; font-family:Arial,Helvetica,sans-serif;">'
			. '<div style="' . $colBase . ' border-right:1px solid #e5e5e5;">'
				. '<div style="' . $headerStyle . '">What is this about?</div>'
				. '<p style="' . $textStyle . '">' . $whatIsThisAbout . '</p>'
			. '</div>'
			. '<div style="' . $colBase . ' border-right:1px solid #e5e5e5;">'
				. '<div style="' . $headerStyle . '">Why is this important for you?</div>'
				. '<p style="' . $textStyle . '">' . $whyImportant . '</p>'
			. '</div>'
			. '<div style="' . $colBase . '">'
				. '<div style="' . $headerStyle . '">What you\'ll be able to do</div>'
				. '<ul style="margin:0; padding:0; list-style:none; font-size:15px; color:#333;">' . $bullets . '</ul>'
			. '</div>'
			. '</div>';
	}
}
