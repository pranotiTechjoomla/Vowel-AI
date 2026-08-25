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

use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/helpers/ailesson.php';

/**
 * AI Lesson model - generates and creates AI lesson types (currently: TL;DR text) from one
 * or more Knowledge Artefacts. Lessons are created with mod_id=0 to keep them segregated
 * from Structured Lessons (which always belong to a real module), and default to excluded
 * from completion (consider_marks=0) unless explicitly added to a Completion Rule group.
 *
 * @since  5.0.3
 */
class TjlmsModelAilesson extends BaseDatabaseModel
{
	/**
	 * Get the AI lessons created for a course.
	 *
	 * @param   int  $courseId  Course id
	 *
	 * @return  array
	 *
	 * @since  5.0.3
	 */
	public function getItemsForCourse($courseId)
	{
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select($db->quoteName(array('id', 'title', 'format', 'params', 'state', 'created_by')))
			->from($db->quoteName('#__tjlms_lessons'))
			->where($db->quoteName('course_id') . ' = ' . (int) $courseId)
			->where($db->quoteName('mod_id') . ' = 0')
			->order($db->quoteName('id') . ' DESC');

		$db->setQuery($query);
		$items = $db->loadObjectList();

		foreach ($items as $item)
		{
			$params                = json_decode($item->params, true);
			$item->ai_lesson_type  = !empty($params['ai_lesson_type']) ? $params['ai_lesson_type'] : '';
			$item->ai_created_on   = !empty($params['ai_created_on']) ? $params['ai_created_on'] : '';
		}

		return $items;
	}

	/**
	 * Find the existing AI lesson of a given type for a course, if any. Each AI lesson type
	 * (e.g. 'tldr_text', 'tldr_audio') is a singleton per course - creating a new one replaces it.
	 *
	 * @param   int     $courseId    Course id
	 * @param   string  $lessonType  AI lesson type key
	 *
	 * @return  object|null
	 *
	 * @since  5.0.3
	 */
	public function getExistingLessonOfType($courseId, $lessonType)
	{
		foreach ($this->getItemsForCourse($courseId) as $item)
		{
			if ($item->ai_lesson_type === $lessonType)
			{
				return $item;
			}
		}

		return null;
	}

	/**
	 * Delete an AI lesson (and its associated media row) ahead of replacing it with a new one.
	 *
	 * @param   int  $lessonId  Lesson id
	 *
	 * @return  void
	 *
	 * @since  5.0.3
	 */
	private function deleteAiLesson($lessonId)
	{
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select($db->quoteName('media_id'))
			->from($db->quoteName('#__tjlms_lessons'))
			->where($db->quoteName('id') . ' = ' . (int) $lessonId);
		$db->setQuery($query);
		$mediaId = (int) $db->loadResult();

		BaseDatabaseModel::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_tjlms/models');
		$lessonModel = BaseDatabaseModel::getInstance('Lesson', 'TjlmsModel');
		$lessonModel->delete($lessonId);

		if ($mediaId)
		{
			$deleteQuery = $db->getQuery(true);
			$deleteQuery->delete($db->quoteName('#__tjlms_media'))
				->where($db->quoteName('id') . ' = ' . $mediaId);
			$db->setQuery($deleteQuery);
			$db->execute();
		}

		$this->getCompletionRulesModel()->removeLessonFromRules($lessonId);
	}

	/**
	 * Look up Knowledge Artefact titles by id, for building a Simulation lesson's default title/
	 * placeholder content (which has no AI-generated content of its own to derive a title from).
	 *
	 * @param   int    $courseId  Course id
	 * @param   array  $kaIds     Knowledge Artefact ids
	 *
	 * @return  array  array of string titles
	 *
	 * @since  5.0.5
	 */
	private function getKaTitles($courseId, $kaIds)
	{
		$kaIds = array_filter(array_map('intval', (array) $kaIds));

		if (empty($kaIds))
		{
			return array();
		}

		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select($db->quoteName('title'))
			->from($db->quoteName('#__tjlms_ai_knowledge_artefact'))
			->where($db->quoteName('course_id') . ' = ' . (int) $courseId)
			->where($db->quoteName('id') . ' IN (' . implode(',', $kaIds) . ')');

		$db->setQuery($query);

		return $db->loadColumn();
	}

	/**
	 * Build the same concatenated "## title\ncontent" markdown blob generatePreview() builds,
	 * for lesson types (currently just simformative) that call an AI generation step directly from
	 * createLesson() instead of from generatePreview() (which simulation types skip entirely).
	 *
	 * @param   int    $courseId  Course id
	 * @param   array  $kaIds     Knowledge Artefact ids
	 *
	 * @return  string
	 *
	 * @since  5.0.7
	 */
	private function getKaContents($courseId, $kaIds)
	{
		$kaIds = array_filter(array_map('intval', (array) $kaIds));

		if (empty($kaIds))
		{
			return '';
		}

		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select($db->quoteName(array('title', 'content')))
			->from($db->quoteName('#__tjlms_ai_knowledge_artefact'))
			->where($db->quoteName('course_id') . ' = ' . (int) $courseId)
			->where($db->quoteName('id') . ' IN (' . implode(',', $kaIds) . ')')
			->where($db->quoteName('status') . ' = ' . $db->quote('processed'));

		$db->setQuery($query);
		$rows = $db->loadObjectList();

		$combinedContent = '';

		foreach ($rows as $ka)
		{
			$combinedContent .= "\n\n## " . $ka->title . "\n" . $ka->content;
		}

		return $combinedContent;
	}

	/**
	 * Generate a preview of an AI lesson's content (no DB write) from the selected KA(s).
	 *
	 * @param   int     $courseId            Course id
	 * @param   string  $lessonType          AI lesson type key (only 'tldr_text' implemented so far)
	 * @param   array   $kaIds               Selected Knowledge Artefact ids
	 * @param   bool    $generateNotesAssets Podcast only: whether to also generate Show Notes + HTML assets
	 *
	 * @return  array  array('success' => bool, 'title' => string, 'html' => string, 'error' => string)
	 *
	 * @since  5.0.3
	 */
	public function generatePreview($courseId, $lessonType, $kaIds, $generateNotesAssets = false)
	{
		$courseId = (int) $courseId;
		$kaIds    = array_filter(array_map('intval', (array) $kaIds));

		if (!$courseId || empty($kaIds))
		{
			return array('success' => false, 'title' => '', 'html' => '', 'error' => Text::_('COM_TJLMS_AILESSON_INVALID_REQUEST'));
		}

		if (!in_array($lessonType, array('tldr_text', 'tldr_audio', 'podcast', 'readyreckoner', 'glossary', 'microlearning', 'nanolearning'), true))
		{
			return array('success' => false, 'title' => '', 'html' => '', 'error' => Text::_('COM_TJLMS_AI_LESSON_COMING_SOON'));
		}

		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select($db->quoteName(array('id', 'title', 'content')))
			->from($db->quoteName('#__tjlms_ai_knowledge_artefact'))
			->where($db->quoteName('course_id') . ' = ' . $courseId)
			->where($db->quoteName('id') . ' IN (' . implode(',', $kaIds) . ')')
			->where($db->quoteName('status') . ' = ' . $db->quote('processed'));

		$db->setQuery($query);
		$selected = $db->loadObjectList();

		if (empty($selected))
		{
			return array('success' => false, 'title' => '', 'html' => '', 'error' => Text::_('COM_TJLMS_AILESSON_NO_KA_SELECTED'));
		}

		$titles          = array();
		$combinedContent = '';

		foreach ($selected as $ka)
		{
			$titles[]         = $ka->title;
			$combinedContent .= "\n\n## " . $ka->title . "\n" . $ka->content;
		}

		$sourceTitle = implode(', ', $titles);
		$helper      = new TjlmsHelperAilesson;

		if ($lessonType === 'podcast')
		{
			$suggestedTitle = Text::sprintf('COM_TJLMS_AILESSON_PODCAST_DEFAULT_TITLE', $sourceTitle);
			$result         = $helper->generatePodcast($combinedContent, $sourceTitle, $courseId, $generateNotesAssets);
		}
		elseif ($lessonType === 'readyreckoner')
		{
			$suggestedTitle = Text::sprintf('COM_TJLMS_AILESSON_READYRECKONER_DEFAULT_TITLE', $sourceTitle);
			$result         = $helper->generateReadyReckoner($combinedContent, $sourceTitle, $courseId);
		}
		elseif ($lessonType === 'glossary')
		{
			$suggestedTitle = Text::sprintf('COM_TJLMS_AILESSON_GLOSSARY_DEFAULT_TITLE', $sourceTitle);
			$result         = $helper->generateGlossary($combinedContent, $sourceTitle, $courseId);
		}
		elseif ($lessonType === 'microlearning')
		{
			$suggestedTitle = Text::sprintf('COM_TJLMS_AILESSON_MICROLEARNING_DEFAULT_TITLE', $sourceTitle);
			$result         = $helper->generateMicroLearning($combinedContent, $sourceTitle, $courseId);
		}
		elseif ($lessonType === 'nanolearning')
		{
			$suggestedTitle = Text::sprintf('COM_TJLMS_AILESSON_NANOLEARNING_DEFAULT_TITLE', $sourceTitle);
			$result         = $helper->generateNanoLearning($combinedContent, $sourceTitle, $courseId);
		}
		elseif ($lessonType === 'tldr_audio')
		{
			$suggestedTitle = Text::sprintf('COM_TJLMS_AILESSON_TLDR_DEFAULT_TITLE', $sourceTitle);
			$result         = $helper->generateTldrAudio($combinedContent, $sourceTitle, $courseId);
		}
		else
		{
			$suggestedTitle = Text::sprintf('COM_TJLMS_AILESSON_TLDR_DEFAULT_TITLE', $sourceTitle);
			$result         = $helper->generateTldrText($combinedContent, $sourceTitle);
		}

		if (!$result['success'])
		{
			return array('success' => false, 'title' => '', 'html' => '', 'error' => $result['error']);
		}

		return array('success' => true, 'title' => $suggestedTitle, 'html' => $result['html'], 'error' => '');
	}

	/**
	 * Create the actual lesson (+ media) once the admin has confirmed the previewed content.
	 *
	 * @param   int     $courseId    Course id
	 * @param   string  $lessonType  AI lesson type key (only 'tldr_text' implemented so far)
	 * @param   string  $title       Admin-confirmed (possibly edited) lesson title
	 * @param   string  $html        Admin-confirmed (possibly edited) lesson HTML content
	 * @param   array   $kaIds       Knowledge Artefact ids used to generate this content
	 *
	 * @param   bool    $override                If a lesson of this type already exists for the course,
	 *                                           whether to delete it and proceed. When false and one
	 *                                           exists, this returns a confirmation request instead of
	 *                                           creating anything.
	 * @param   string  $completionRule          'exclude' (default), 'mandatory', or 'any'
	 * @param   array   $completionRuleLessonIds For 'any', the other lesson ids to group this one with
	 *
	 * @return  array  array('success' => bool, 'message' => string, 'item' => object|null,
	 *                  'requires_confirmation' => bool)
	 *
	 * @since  5.0.3
	 */
	public function createLesson(
		$courseId,
		$lessonType,
		$title,
		$html,
		$kaIds,
		$override = false,
		$completionRule = 'exclude',
		$completionRuleLessonIds = array()
	) {
		$courseId = (int) $courseId;
		$title    = trim((string) $title);
		$html     = (string) $html;
		$kaIds    = array_filter(array_map('intval', (array) $kaIds));

		// Summative/Formative Simulation lessons skip the generate/preview step entirely (there is
		// no static content to review yet - the simulation itself runs live) - the admin just picks
		// Knowledge Artefact(s) and creates the lesson, so title/html are derived here instead of
		// being supplied by the client.
		$isSimulation = in_array($lessonType, array('simsummative', 'simformative'), true);

		if (!$courseId || empty($kaIds) || (!$isSimulation && ($title === '' || $html === '')))
		{
			return array('success' => false, 'message' => Text::_('COM_TJLMS_AILESSON_INVALID_REQUEST'), 'item' => null);
		}

		if (!in_array($completionRule, array('exclude', 'mandatory', 'any'), true))
		{
			$completionRule = 'exclude';
		}

		$completionRuleLessonIds = array_filter(array_map('intval', (array) $completionRuleLessonIds));

		if ($completionRule === 'any' && empty($completionRuleLessonIds))
		{
			return array('success' => false, 'message' => Text::_('COM_TJLMS_AILESSON_COMPLETION_RULE_ANY_LESSONS_REQUIRED'), 'item' => null);
		}

		$formatMap = array(
			'tldr_text'     => 'aitldrtext',
			'tldr_audio'    => 'aitldraudio',
			'podcast'       => 'aipodcast',
			'readyreckoner' => 'aireadyreckoner',
			'glossary'      => 'aiglossary',
			'simsummative'  => 'aisimsummative',
			'simformative'  => 'aisimformative',
			'microlearning' => 'aimicrolearning',
			'nanolearning'  => 'ainanolearning',
		);

		if (!isset($formatMap[$lessonType]))
		{
			return array('success' => false, 'message' => Text::_('COM_TJLMS_AI_LESSON_COMING_SOON'), 'item' => null);
		}

		if ($isSimulation)
		{
			$sourceTitle = implode(', ', $this->getKaTitles($courseId, $kaIds));
			$subtype     = $lessonType === 'simsummative' ? 'summative' : 'formative';
			$titleKey    = $lessonType === 'simsummative'
				? 'COM_TJLMS_AILESSON_SIMSUMMATIVE_DEFAULT_TITLE'
				: 'COM_TJLMS_AILESSON_SIMFORMATIVE_DEFAULT_TITLE';

			$title = Text::sprintf($titleKey, $sourceTitle);
			$html  = (new TjlmsHelperAilesson)->renderSimulationPlaceholderHtml($subtype, $sourceTitle);
		}

		$existing = $this->getExistingLessonOfType($courseId, $lessonType);

		if ($existing && !$override)
		{
			return array(
				'success'               => false,
				'message'               => Text::sprintf('COM_TJLMS_AILESSON_REPLACE_CONFIRM', $existing->title),
				'item'                  => null,
				'requires_confirmation' => true,
			);
		}

		$format = $formatMap[$lessonType];
		$userId = Factory::getUser()->id;

		$extraParams = array();

		if ($lessonType === 'tldr_text')
		{
			$extraParams['ai_tldr_sections'] = $this->extractTldrSectionsFromHtml($html);
		}
		elseif ($lessonType === 'tldr_audio')
		{
			$audioUrl = $this->extractAudioUrlFromHtml($html);

			if ($audioUrl !== '')
			{
				$extraParams['ai_audio_url'] = $audioUrl;
			}
		}
		elseif ($lessonType === 'podcast')
		{
			$audioUrl = $this->extractAudioUrlFromHtml($html);

			if ($audioUrl !== '')
			{
				$extraParams['ai_audio_url'] = $audioUrl;
			}

			$notesAssets = $this->extractPodcastNotesAssetsFromHtml($html);

			if (!empty($notesAssets['show_notes']))
			{
				$extraParams['ai_show_notes'] = $notesAssets['show_notes'];
			}

			if (!empty($notesAssets['assets']))
			{
				$extraParams['ai_assets'] = $notesAssets['assets'];
			}
		}
		elseif ($lessonType === 'readyreckoner')
		{
			$rrExtracted = $this->extractReadyReckonerSectionsFromHtml($html);

			if (!empty($rrExtracted['sections']))
			{
				$extraParams['ai_reckoner_sections'] = $rrExtracted['sections'];
			}

			if (!empty($rrExtracted['cover']['intro']) || !empty($rrExtracted['cover']['calloutText']))
			{
				$extraParams['ai_reckoner_cover'] = $rrExtracted['cover'];
			}
		}
		elseif ($lessonType === 'glossary')
		{
			$glossaryTerms = $this->extractGlossaryTermsFromHtml($html);

			if (!empty($glossaryTerms))
			{
				$extraParams['ai_glossary_terms'] = $glossaryTerms;
			}
		}
		elseif ($lessonType === 'microlearning')
		{
			$microCards = $this->extractMicroLearningCardsFromHtml($html);

			if (!empty($microCards))
			{
				$extraParams['ai_micro_cards'] = $microCards;
			}
		}
		elseif ($lessonType === 'nanolearning')
		{
			$nanoTips = $this->extractNanoLearningTipsFromHtml($html);

			if (!empty($nanoTips))
			{
				$extraParams['ai_nano_tips'] = $nanoTips;
			}
		}
		elseif ($lessonType === 'simformative')
		{
			// Unlike every other type, this calls the AI once more here (not just in generatePreview(),
			// which simulation types skip entirely) - to write a bespoke, KA-grounded simulation prompt
			// from the admin-configured reference prompt. See generateSimFormativePrompt()'s docblock.
			// A failure here fails lesson creation outright, rather than silently falling back to a
			// prompt about a different topic.
			$kaContent = $this->getKaContents($courseId, $kaIds);
			$genResult = (new TjlmsHelperAilesson)->generateSimFormativePrompt($kaContent, $sourceTitle);

			if (!$genResult['success'])
			{
				return array('success' => false, 'message' => $genResult['error'], 'item' => null);
			}

			$extraParams['ai_sim_prompt'] = $genResult['prompt'];
		}
		elseif ($lessonType === 'simsummative')
		{
			// Same "generate once at creation time, fail lesson creation on error" shape as
			// simformative above, but the AI call here only produces a goal sheet + scenario context
			// to append to the (already generic) reference prompt - see
			// generateSimSummativePrompt()'s docblock for why this one doesn't rewrite the prompt.
			$kaContent = $this->getKaContents($courseId, $kaIds);
			$genResult = (new TjlmsHelperAilesson)->generateSimSummativePrompt($kaContent, $sourceTitle);

			if (!$genResult['success'])
			{
				return array('success' => false, 'message' => $genResult['error'], 'item' => null);
			}

			$extraParams['ai_sim_prompt'] = $genResult['prompt'];
		}

		BaseDatabaseModel::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_tjlms/models');
		$lessonModel = BaseDatabaseModel::getInstance('Lesson', 'TjlmsModel');

		if ($existing && $override)
		{
			$this->deleteAiLesson($existing->id);
		}

		$basicData = array(
			'id'                   => 0,
			'created_by'           => $userId,
			'title'                => $title,
			'alias'                => '',
			'catid'                => 0,
			'course_id'            => $courseId,
			'mod_id'               => 0,
			'short_desc'           => $title,
			'description'          => $title,
			'start_date'           => '',
			'end_date'             => '',
			'image'                => array('name' => '', 'type' => '', 'tmp_name' => '', 'error' => 4, 'size' => 0),
			'no_of_attempts'       => 0,
			'attempts_grade'       => 0,
			'consider_marks'       => 0,
			'ideal_time'           => 0,
			'ideal_time_config'    => 0,
			'state'                => 1,
			'in_lib'               => 0,
			'format'               => $format,
			'params'               => array_merge(
				array(
					'ai_generated'   => 1,
					'ai_lesson_type' => $lessonType,
					'ai_ka_ids'      => array_values($kaIds),
					'ai_created_on'  => Factory::getDate()->toSql(),
				),
				$extraParams
			),
			'eligibility_criteria' => '',
		);

		$lessonId = $lessonModel->save($basicData);

		if (empty($lessonId))
		{
			return array('success' => false, 'message' => Text::_('COM_TJLMS_AILESSON_CREATE_FAILED'), 'item' => null);
		}

		$db = $this->getDbo();

		// TjlmsModelLesson::save() forces consider_marks back to 1 for any "falsy" value passed
		// in (its own !empty() check treats 0 as unset) - correct it directly so this lesson
		// defaults to excluded from completion, as intended.
		$considerMarksFix                  = new stdClass;
		$considerMarksFix->id              = (int) $lessonId;
		$considerMarksFix->consider_marks  = 0;
		$db->updateObject('#__tjlms_lessons', $considerMarksFix, 'id');

		// Create the #__tjlms_media row + link media_id ourselves. The existing
		// tjtextmedia/nativeeditor plugin's onsaveHtmlContent event would normally do this,
		// but it also hardcodes the lesson's format back to 'textmedia' as a side effect,
		// which would stomp our distinct AI format - so this is done directly instead.
		$mediaRow                 = new stdClass;
		$mediaRow->format         = $format;
		$mediaRow->sub_format     = 'aigenerated.source';
		$mediaRow->org_filename   = '';
		$mediaRow->saved_filename = '';
		$mediaRow->created_by    = $userId;
		$mediaRow->path           = '';
		$mediaRow->storage        = 'local';
		$mediaRow->source         = $html;
		$mediaRow->params         = '';

		if (!$db->insertObject('#__tjlms_media', $mediaRow, 'id'))
		{
			return array('success' => false, 'message' => Text::_('COM_TJLMS_AILESSON_CREATE_FAILED'), 'item' => null);
		}

		$mediaId = $db->insertid();

		$lessonUpdate            = new stdClass;
		$lessonUpdate->id        = (int) $lessonId;
		$lessonUpdate->media_id  = (int) $mediaId;
		$db->updateObject('#__tjlms_lessons', $lessonUpdate, 'id');

		if ($completionRule === 'mandatory')
		{
			$this->getCompletionRulesModel()->saveGroup($courseId, 'all', array((int) $lessonId));
		}
		elseif ($completionRule === 'any')
		{
			$groupLessonIds   = $completionRuleLessonIds;
			$groupLessonIds[] = (int) $lessonId;
			$this->getCompletionRulesModel()->saveGroup($courseId, 'any', $groupLessonIds);
		}

		$item                 = new stdClass;
		$item->id             = $lessonId;
		$item->title          = $title;
		$item->ai_lesson_type = $lessonType;

		return array('success' => true, 'message' => Text::_('COM_TJLMS_AILESSON_CREATE_SUCCESS'), 'item' => $item);
	}

	/**
	 * Get an instance of the Completion Rules model (kept as a separate, parallel data layer -
	 * see models/completionrules.php).
	 *
	 * @return  TjlmsModelCompletionrules
	 *
	 * @since  5.0.4
	 */
	private function getCompletionRulesModel()
	{
		require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/models/completionrules.php';

		return new TjlmsModelCompletionrules;
	}

	/**
	 * Pull the "What is this about?" / "Why is this important for you?" / "What you'll be able
	 * to do" sections back out of a rendered TL;DR text lesson's HTML (renderTldrHtml() in
	 * helpers/ailesson.php), so the frontend can drop the plain text into its own layout without
	 * re-parsing markup on every page view. Matches headers by keyword, same tolerant approach as
	 * TjlmsHelperAilesson::parseTldrMarkdownSections(), since an admin may have lightly edited the
	 * text (via the contenteditable preview) before creating the lesson.
	 *
	 * @param   string  $html  The lesson HTML as approved by the admin
	 *
	 * @return  array  array('what_is_this_about' => string, 'why_important' => string, 'what_youll_do' => array)
	 *
	 * @since  5.0.4
	 */
	private function extractTldrSectionsFromHtml($html)
	{
		$sections = array(
			'what_is_this_about' => '',
			'why_important'      => '',
			'what_youll_do'      => array(),
		);

		$html = trim((string) $html);

		if ($html === '')
		{
			return $sections;
		}

		$dom = new DOMDocument();

		libxml_use_internal_errors(true);
		$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
		libxml_clear_errors();

		foreach ($dom->getElementsByTagName('div') as $div)
		{
			// Only a leaf div (no nested elements, e.g. renderTldrHtml()'s header labels) can be
			// a section header - the column wrapper divs also have short-ish combined textContent
			// once trimmed, which would otherwise misfire this match against the wrong sibling.
			if ($div->getElementsByTagName('*')->length > 0)
			{
				continue;
			}

			$headerText = trim($div->textContent);

			if ($headerText === '' || mb_strlen($headerText) > 80)
			{
				continue;
			}

			$headerLower = strtolower($headerText);

			$sibling = $div->nextSibling;

			while ($sibling !== null && $sibling->nodeType !== XML_ELEMENT_NODE)
			{
				$sibling = $sibling->nextSibling;
			}

			if ($sibling === null)
			{
				continue;
			}

			if (strpos($headerLower, 'about') !== false && $sections['what_is_this_about'] === '')
			{
				$sections['what_is_this_about'] = trim($sibling->textContent);
			}
			elseif (strpos($headerLower, 'important') !== false && $sections['why_important'] === '')
			{
				$sections['why_important'] = trim($sibling->textContent);
			}
			elseif (
				(strpos($headerLower, 'able to do') !== false || strpos($headerLower, 'youll') !== false
					|| strpos($headerLower, "you'll") !== false)
				&& empty($sections['what_youll_do'])
			)
			{
				$items = array();

				foreach ($sibling->getElementsByTagName('li') as $li)
				{
					// Strip the leading "->" arrow glyph renderTldrHtml() prefixes each bullet
					// with (via a nested <span>) - the frontend renders its own bullet icon.
					$text = preg_replace('/^[\x{2192}\-*•]\s*/u', '', trim($li->textContent));

					if ($text !== '')
					{
						$items[] = $text;
					}
				}

				$sections['what_youll_do'] = $items;
			}
		}

		return $sections;
	}

	/**
	 * Pull the audio src back out of a rendered TL;DR Audio or Podcast lesson's HTML
	 * (renderTldrAudioHtml()/renderPodcastHtml() in helpers/ailesson.php - both use a plain
	 * <audio src="..."> tag), so the frontend play button can be wired to it directly.
	 *
	 * @param   string  $html  The lesson HTML as approved by the admin
	 *
	 * @return  string  The audio URL, or '' if none was found
	 *
	 * @since  5.0.4
	 */
	private function extractAudioUrlFromHtml($html)
	{
		if (preg_match('/<audio[^>]*\ssrc="([^"]*)"/i', (string) $html, $m))
		{
			return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
		}

		return '';
	}

	/**
	 * Pull the Show Notes ({title, body} pairs) and Assets ({title, badge, html} triples) back
	 * out of a rendered Podcast lesson's HTML (renderPodcastHtml() in helpers/ailesson.php, the
	 * "notes/assets provided" branch), by locating its two tab panels by their id suffix
	 * ("_panel_notes" / "_panel_assets" - the "podXXXXXXXX" id prefix is randomly generated per
	 * lesson, so this can't match on a fixed id) and reading each panel's direct child "card" divs.
	 * A note card is title-div + body-div; an asset card is a title+badge header div followed by
	 * the (already-sanitized, at generation time) diagram HTML, which is kept as raw HTML rather
	 * than flattened to text.
	 *
	 * @param   string  $html  The lesson HTML as approved by the admin
	 *
	 * @return  array  array('show_notes' => array, 'assets' => array)
	 *
	 * @since  5.0.4
	 */
	private function extractPodcastNotesAssetsFromHtml($html)
	{
		$result = array('show_notes' => array(), 'assets' => array());

		$html = trim((string) $html);

		if ($html === '')
		{
			return $result;
		}

		$dom = new DOMDocument();

		libxml_use_internal_errors(true);
		$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
		libxml_clear_errors();

		$xpath = new DOMXPath($dom);

		$notesPanel = $xpath->query("//*[contains(@id, '_panel_notes')]")->item(0);

		if ($notesPanel)
		{
			foreach ($notesPanel->childNodes as $card)
			{
				if ($card->nodeType !== XML_ELEMENT_NODE)
				{
					continue;
				}

				$parts = array();

				foreach ($card->childNodes as $child)
				{
					if ($child->nodeType === XML_ELEMENT_NODE)
					{
						$parts[] = trim($child->textContent);
					}
				}

				if (count($parts) >= 2)
				{
					$result['show_notes'][] = array('title' => $parts[0], 'body' => $parts[1]);
				}
			}
		}

		$assetsPanel = $xpath->query("//*[contains(@id, '_panel_assets')]")->item(0);

		if ($assetsPanel)
		{
			foreach ($assetsPanel->childNodes as $card)
			{
				if ($card->nodeType !== XML_ELEMENT_NODE)
				{
					continue;
				}

				$headerDiv   = null;
				$diagramHtml = '';

				foreach ($card->childNodes as $child)
				{
					if ($child->nodeType !== XML_ELEMENT_NODE)
					{
						continue;
					}

					if ($headerDiv === null)
					{
						$headerDiv = $child;
						continue;
					}

					$diagramHtml .= $dom->saveHTML($child);
				}

				if ($headerDiv === null)
				{
					continue;
				}

				$spans = $headerDiv->getElementsByTagName('span');

				$result['assets'][] = array(
					'title' => $spans->length > 0 ? trim($spans->item(0)->textContent) : '',
					'badge' => $spans->length > 1 ? trim($spans->item(1)->textContent) : 'Visual',
					'html'  => $diagramHtml,
				);
			}
		}

		return $result;
	}

	/**
	 * Get the real generated Podcast lesson's audio URL, Show Notes and Assets for a course, for
	 * the frontend "AI Podcast" card (templates/tjbase5/html/com_tjlms/course/vowelai_podcast.php)
	 * to plug into its own tab layout. Read-only, no auth check - the page embedding this card
	 * already gates access at the course level.
	 *
	 * @param   int  $courseId  Course id
	 *
	 * @return  array  array('audio_url' => string|null, 'show_notes' => array|null, 'assets' => array|null)
	 *
	 * @since  5.0.4
	 */
	public function getFrontendPodcastForCourse($courseId)
	{
		$result = array('audio_url' => null, 'show_notes' => null, 'assets' => null);

		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select($db->quoteName(array('id', 'params')))
			->from($db->quoteName('#__tjlms_lessons'))
			->where($db->quoteName('course_id') . ' = ' . (int) $courseId)
			->where($db->quoteName('mod_id') . ' = 0')
			->where($db->quoteName('state') . ' = 1')
			->where($db->quoteName('format') . ' = ' . $db->quote('aipodcast'))
			->order($db->quoteName('id') . ' DESC');

		$db->setQuery($query);
		$rows = $db->loadObjectList();

		if (empty($rows))
		{
			return $result;
		}

		$params = json_decode($rows[0]->params, true);

		$result['audio_url']  = !empty($params['ai_audio_url']) ? $params['ai_audio_url'] : null;
		$result['show_notes'] = !empty($params['ai_show_notes']) ? $params['ai_show_notes'] : null;
		$result['assets']     = !empty($params['ai_assets']) ? $params['ai_assets'] : null;

		return $result;
	}

	/**
	 * Pull the typed sections back out of a rendered Ready Reckoner lesson's HTML
	 * (renderReadyReckonerHtml() in helpers/ailesson.php), by walking each `.rr-sec` section via
	 * its data-rr-type attribute and reading the class-marked pieces inside it (rr-title/
	 * rr-intro/rr-formula, then type-specific: rr-cond/rr-action table cells for if_then,
	 * rr-qa/rr-q/rr-a for faq, or <li> items with an optional <strong> lead and an rr-text/
	 * rr-note|rr-step-formula pair for checklist/steps/calculation/framework). These class names
	 * carry no styling - they exist purely as extraction anchors alongside the file's usual
	 * inline-style convention.
	 *
	 * @param   string  $html  The lesson HTML as approved by the admin
	 *
	 * @return  array  array('sections' => array of array('type', 'title', 'intro', 'formula', plus
	 *                  'rows' for if_then or 'items' otherwise), 'cover' => array('title', 'intro',
	 *                  'calloutLead', 'calloutText'))
	 *
	 * @since  5.0.4
	 */
	private function extractReadyReckonerSectionsFromHtml($html)
	{
		$sections = array();
		$cover    = array('title' => '', 'intro' => '', 'calloutLead' => '', 'calloutText' => '');

		$html = trim((string) $html);

		if ($html === '')
		{
			return array('sections' => $sections, 'cover' => $cover);
		}

		$dom = new DOMDocument();

		libxml_use_internal_errors(true);
		$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
		libxml_clear_errors();

		$xpath = new DOMXPath($dom);

		$coverNodes = $xpath->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' rr-cover ')]");

		if ($coverNodes->length > 0)
		{
			$coverNode        = $coverNodes->item(0);
			$coverTitleNode   = $this->firstReadyReckonerNodeByClass($xpath, $coverNode, 'rr-cover-title');
			$coverIntroNode   = $this->firstReadyReckonerNodeByClass($xpath, $coverNode, 'rr-cover-intro');
			$coverCalloutNode = $this->firstReadyReckonerNodeByClass($xpath, $coverNode, 'rr-cover-callout');
			$cover['title']   = $coverTitleNode ? trim($coverTitleNode->textContent) : '';
			$cover['intro']   = $coverIntroNode ? trim($coverIntroNode->textContent) : '';

			if ($coverCalloutNode !== null)
			{
				$leadNodes                = $xpath->query('.//strong', $coverCalloutNode);
				$cover['calloutLead']     = $leadNodes->length > 0 ? rtrim(trim($leadNodes->item(0)->textContent), ': ') : '';
				$textNode                 = $this->firstReadyReckonerNodeByClass($xpath, $coverCalloutNode, 'rr-cover-callout-text');
				$cover['calloutText']     = $textNode ? trim($textNode->textContent) : '';
			}
		}

		foreach ($xpath->query('//*[@data-rr-type]') as $secNode)
		{
			$type      = $secNode->getAttribute('data-rr-type');
			$titleNode = $this->firstReadyReckonerNodeByClass($xpath, $secNode, 'rr-title');
			$title     = $titleNode ? trim($titleNode->textContent) : '';

			if ($title === '')
			{
				continue;
			}

			$introNode   = $this->firstReadyReckonerNodeByClass($xpath, $secNode, 'rr-intro');
			$formulaNode = $this->firstReadyReckonerNodeByClass($xpath, $secNode, 'rr-formula');

			$section = array(
				'type'    => $type,
				'title'   => $title,
				'intro'   => $introNode ? trim($introNode->textContent) : '',
				'formula' => $formulaNode ? trim($formulaNode->textContent) : '',
			);

			switch ($type)
			{
				case 'if_then':
					$section['rows'] = array();

					foreach ($xpath->query('.//tr', $secNode) as $tr)
					{
						$condNode = $this->firstReadyReckonerNodeByClass($xpath, $tr, 'rr-cond');
						$actNode  = $this->firstReadyReckonerNodeByClass($xpath, $tr, 'rr-action');

						if ($condNode === null && $actNode === null)
						{
							continue;
						}

						$section['rows'][] = array(
							'condition' => $condNode ? trim($condNode->textContent) : '',
							'action'    => $actNode ? trim($actNode->textContent) : '',
						);
					}
					break;

				case 'faq':
					$section['items'] = array();

					foreach ($xpath->query(".//*[contains(concat(' ', normalize-space(@class), ' '), ' rr-qa ')]", $secNode) as $qaNode)
					{
						$qNode    = $this->firstReadyReckonerNodeByClass($xpath, $qaNode, 'rr-q');
						$aNode    = $this->firstReadyReckonerNodeByClass($xpath, $qaNode, 'rr-a');
						$question = $qNode ? trim($qNode->textContent) : '';

						if ($question === '')
						{
							continue;
						}

						$section['items'][] = array('question' => $question, 'answer' => $aNode ? trim($aNode->textContent) : '');
					}
					break;

				case 'dodont':
					$section['items'] = array();

					foreach ($xpath->query(".//*[contains(concat(' ', normalize-space(@class), ' '), ' rr-di-item ')]", $secNode) as $li)
					{
						$item         = $this->extractReadyReckonerListItem($xpath, $li, 'rr-note');
						$item['kind'] = $this->readyReckonerDodontKind($li);
						$section['items'][] = $item;
					}
					break;

				case 'calculation':
				case 'framework':
				case 'steps':
					$section['items'] = array();

					foreach ($xpath->query(".//ol[contains(concat(' ', normalize-space(@class), ' '), ' rr-steps ')]/li", $secNode) as $li)
					{
						$section['items'][] = $this->extractReadyReckonerListItem($xpath, $li, 'rr-step-formula');
					}
					break;

				default:
					$section['items'] = array();

					foreach ($xpath->query(".//ul[contains(concat(' ', normalize-space(@class), ' '), ' rr-checklist ')]/li", $secNode) as $li)
					{
						$section['items'][] = $this->extractReadyReckonerListItem($xpath, $li, 'rr-note');
					}
					break;
			}

			$sections[] = $section;
		}

		return array('sections' => $sections, 'cover' => $cover);
	}

	/**
	 * First descendant of $context whose class attribute contains the exact class token $class
	 * (word-boundary safe, so e.g. 'rr-q' never matches an element classed 'rr-qa').
	 *
	 * @param   DOMXPath  $xpath    XPath evaluator for the owning document
	 * @param   DOMNode   $context  Node to search within
	 * @param   string    $class    Exact class name to match
	 *
	 * @return  DOMNode|null
	 *
	 * @since  5.0.4
	 */
	private function firstReadyReckonerNodeByClass(DOMXPath $xpath, DOMNode $context, $class)
	{
		$nodes = $xpath->query(".//*[contains(concat(' ', normalize-space(@class), ' '), ' " . $class . " ')]", $context);

		return ($nodes && $nodes->length > 0) ? $nodes->item(0) : null;
	}

	/**
	 * Read a Do's/Don'ts <li>'s 'do'/'dont'/'neutral' kind back out of its rr-do/rr-dont/rr-neutral
	 * class marker (renderReadyReckonerDodontPreview() in helpers/ailesson.php never puts more than
	 * one of the three on a given item).
	 *
	 * @param   DOMElement  $li  The <li> element
	 *
	 * @return  string  'do'|'dont'|'neutral'
	 *
	 * @since  5.0.5
	 */
	private function readyReckonerDodontKind(DOMElement $li)
	{
		$class = ' ' . preg_replace('/\s+/', ' ', trim((string) $li->getAttribute('class'))) . ' ';

		if (strpos($class, ' rr-do ') !== false)
		{
			return 'do';
		}

		if (strpos($class, ' rr-dont ') !== false)
		{
			return 'dont';
		}

		return 'neutral';
	}

	/**
	 * Extract a checklist/steps <li>'s (lead, text, note) triple: an optional leading <strong> is
	 * the lead-in (name), the .rr-text span is the main text (body), and $noteClass (rr-note for
	 * checklist, rr-step-formula for steps) is the optional trailing aside/formula.
	 *
	 * @param   DOMXPath    $xpath      XPath evaluator for the owning document
	 * @param   DOMElement  $li         The <li> element
	 * @param   string      $noteClass  Class name of the optional trailing note/formula div
	 *
	 * @return  array  array('lead' => string, 'text' => string, 'note' => string)
	 *
	 * @since  5.0.4
	 */
	private function extractReadyReckonerListItem(DOMXPath $xpath, DOMElement $li, $noteClass)
	{
		$strongNodes = $xpath->query('.//strong', $li);
		$lead        = $strongNodes->length > 0 ? rtrim(trim($strongNodes->item(0)->textContent), ': ') : '';

		$textNode = $this->firstReadyReckonerNodeByClass($xpath, $li, 'rr-text');
		$noteNode = $this->firstReadyReckonerNodeByClass($xpath, $li, $noteClass);

		return array(
			'lead' => $lead,
			'text' => $textNode ? trim($textNode->textContent) : '',
			'note' => $noteNode ? trim($noteNode->textContent) : '',
		);
	}

	/**
	 * Get the real generated Ready Reckoner sections for a course, for the frontend "Ready
	 * Reckoner" card (templates/tjbase5/html/com_tjlms/course/vowelai_readyreckoner.php) to plug
	 * into its widgets (checklist/if-then/steps/FAQ). Read-only, no auth check - the page
	 * embedding this card already gates access at the course level.
	 *
	 * @param   int  $courseId  Course id
	 *
	 * @return  array  array('sections' => array|null, 'cover' => array|null)
	 *
	 * @since  5.0.4
	 */
	public function getFrontendReadyReckonerForCourse($courseId)
	{
		$result = array('sections' => null, 'cover' => null);

		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select($db->quoteName(array('id', 'params')))
			->from($db->quoteName('#__tjlms_lessons'))
			->where($db->quoteName('course_id') . ' = ' . (int) $courseId)
			->where($db->quoteName('mod_id') . ' = 0')
			->where($db->quoteName('state') . ' = 1')
			->where($db->quoteName('format') . ' = ' . $db->quote('aireadyreckoner'))
			->order($db->quoteName('id') . ' DESC');

		$db->setQuery($query);
		$rows = $db->loadObjectList();

		if (empty($rows))
		{
			return $result;
		}

		$params = json_decode($rows[0]->params, true);

		$result['sections'] = !empty($params['ai_reckoner_sections']) ? $params['ai_reckoner_sections'] : null;
		$result['cover']    = !empty($params['ai_reckoner_cover']) ? $params['ai_reckoner_cover'] : null;

		return $result;
	}

	/**
	 * Pull the (term, definition) pairs back out of a rendered Glossary lesson's HTML
	 * (renderGlossaryHtml() in helpers/ailesson.php), by walking each .gl-term row and reading its
	 * .gl-term-name/.gl-term-def text.
	 *
	 * @param   string  $html  The lesson HTML as approved by the admin
	 *
	 * @return  array  array of array('term' => string, 'definition' => string)
	 *
	 * @since  5.0.5
	 */
	private function extractGlossaryTermsFromHtml($html)
	{
		$terms = array();

		$html = trim((string) $html);

		if ($html === '')
		{
			return $terms;
		}

		$dom = new DOMDocument();

		libxml_use_internal_errors(true);
		$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
		libxml_clear_errors();

		$xpath = new DOMXPath($dom);

		foreach ($xpath->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' gl-term ')]") as $row)
		{
			$nameNode = $this->firstReadyReckonerNodeByClass($xpath, $row, 'gl-term-name');
			$defNode  = $this->firstReadyReckonerNodeByClass($xpath, $row, 'gl-term-def');

			$term = $nameNode ? trim($nameNode->textContent) : '';

			if ($term === '')
			{
				continue;
			}

			$terms[] = array('term' => $term, 'definition' => $defNode ? trim($defNode->textContent) : '');
		}

		return $terms;
	}

	/**
	 * Get the real generated Glossary terms for a course, for the frontend "Glossary" card
	 * (templates/tjbase5/html/com_tjlms/course/vowelai_glossary.php). Read-only, no auth check -
	 * the page embedding this card already gates access at the course level.
	 *
	 * @param   int  $courseId  Course id
	 *
	 * @return  array  array('terms' => array|null)
	 *
	 * @since  5.0.5
	 */
	public function getFrontendGlossaryForCourse($courseId)
	{
		$result = array('terms' => null);

		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select($db->quoteName(array('id', 'params')))
			->from($db->quoteName('#__tjlms_lessons'))
			->where($db->quoteName('course_id') . ' = ' . (int) $courseId)
			->where($db->quoteName('mod_id') . ' = 0')
			->where($db->quoteName('state') . ' = 1')
			->where($db->quoteName('format') . ' = ' . $db->quote('aiglossary'))
			->order($db->quoteName('id') . ' DESC');

		$db->setQuery($query);
		$rows = $db->loadObjectList();

		if (empty($rows))
		{
			return $result;
		}

		$params = json_decode($rows[0]->params, true);

		$result['terms'] = !empty($params['ai_glossary_terms']) ? $params['ai_glossary_terms'] : null;

		return $result;
	}

	/**
	 * Pull the flashcard deck back out of a rendered Micro Learning lesson's HTML
	 * (renderMicroLearningHtml() in helpers/ailesson.php), by walking each .ml-card and reading its
	 * .ml-type/.ml-headline/.ml-body/.ml-bullets/.ml-options. The correct option is read back from
	 * whichever <li> carries the ml-correct class, not from its position.
	 *
	 * @param   string  $html  The lesson HTML as approved by the admin
	 *
	 * @return  array  array of array('type', 'headline', 'body', 'bullets', 'options', 'answer')
	 *
	 * @since  5.0.5
	 */
	private function extractMicroLearningCardsFromHtml($html)
	{
		$cards = array();

		$html = trim((string) $html);

		if ($html === '')
		{
			return $cards;
		}

		$dom = new DOMDocument();

		libxml_use_internal_errors(true);
		$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
		libxml_clear_errors();

		$xpath = new DOMXPath($dom);

		foreach ($xpath->query('//*[@data-ml-type]') as $cardNode)
		{
			$type         = $cardNode->getAttribute('data-ml-type');
			$headlineNode = $this->firstReadyReckonerNodeByClass($xpath, $cardNode, 'ml-headline');
			$bodyNode     = $this->firstReadyReckonerNodeByClass($xpath, $cardNode, 'ml-body');

			$headline = $headlineNode ? trim($headlineNode->textContent) : '';
			$body     = $bodyNode ? trim($bodyNode->textContent) : '';

			if ($headline === '' && $body === '')
			{
				continue;
			}

			$bullets = array();

			foreach ($xpath->query(".//ul[contains(concat(' ', normalize-space(@class), ' '), ' ml-bullets ')]/li", $cardNode) as $li)
			{
				$bullets[] = trim($li->textContent);
			}

			$options = array();
			$answer  = -1;

			foreach ($xpath->query(".//ul[contains(concat(' ', normalize-space(@class), ' '), ' ml-options ')]/li", $cardNode) as $i => $li)
			{
				$options[] = trim($li->textContent);
				$class     = ' ' . preg_replace('/\s+/', ' ', trim((string) $li->getAttribute('class'))) . ' ';

				if (strpos($class, ' ml-correct ') !== false)
				{
					$answer = $i;
				}
			}

			$cards[] = array(
				'type'     => $type,
				'headline' => $headline,
				'body'     => $body,
				'bullets'  => $bullets,
				'options'  => $options,
				'answer'   => $answer,
			);
		}

		return $cards;
	}

	/**
	 * Pull a Nano Learning tip deck back out of a rendered lesson's HTML (renderNanoLearningHtml()
	 * in helpers/ailesson.php), so the frontend can drop the tips into its own layout without
	 * re-parsing markup on every page view.
	 *
	 * @param   string  $html  The lesson HTML as approved by the admin
	 *
	 * @return  array  array of array('day', 'emoji', 'tip', 'why_it_matters', 'think_about_it')
	 *
	 * @since  5.0.7
	 */
	private function extractNanoLearningTipsFromHtml($html)
	{
		$tips = array();

		$html = trim((string) $html);

		if ($html === '')
		{
			return $tips;
		}

		$dom = new DOMDocument();

		libxml_use_internal_errors(true);
		$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
		libxml_clear_errors();

		$xpath = new DOMXPath($dom);

		foreach ($xpath->query('//*[@data-nl-day]') as $tipNode)
		{
			$day        = (int) $tipNode->getAttribute('data-nl-day');
			$tipTxtNode = $this->firstReadyReckonerNodeByClass($xpath, $tipNode, 'nl-tip-text');
			$emojiNode  = $this->firstReadyReckonerNodeByClass($xpath, $tipNode, 'nl-emoji');
			$whyNode    = $this->firstReadyReckonerNodeByClass($xpath, $tipNode, 'nl-why');
			$thinkNode  = $this->firstReadyReckonerNodeByClass($xpath, $tipNode, 'nl-think');

			$emoji = $emojiNode ? trim($emojiNode->textContent) : '';
			$tip   = $tipTxtNode ? trim(str_replace($emoji, '', $tipTxtNode->textContent)) : '';

			if ($tip === '')
			{
				continue;
			}

			$tips[] = array(
				'day'            => $day,
				'emoji'          => $emoji,
				'tip'            => $tip,
				'why_it_matters' => $whyNode ? trim($whyNode->textContent) : '',
				'think_about_it' => $thinkNode ? trim($thinkNode->textContent) : '',
			);
		}

		return $tips;
	}

	/**
	 * Get the real generated Nano Learning tip deck for a course, for the frontend "Nano Learning"
	 * card (templates/tjbase5/html/com_tjlms/course/vowelai_nanolearning.php). Read-only, no auth
	 * check - the page embedding this card already gates access at the course level.
	 *
	 * @param   int  $courseId  Course id
	 *
	 * @return  array  array('tips' => array|null)
	 *
	 * @since  5.0.7
	 */
	public function getFrontendNanoLearningForCourse($courseId)
	{
		$result = array('tips' => null);

		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select($db->quoteName(array('id', 'params')))
			->from($db->quoteName('#__tjlms_lessons'))
			->where($db->quoteName('course_id') . ' = ' . (int) $courseId)
			->where($db->quoteName('mod_id') . ' = 0')
			->where($db->quoteName('state') . ' = 1')
			->where($db->quoteName('format') . ' = ' . $db->quote('ainanolearning'))
			->order($db->quoteName('id') . ' DESC');

		$db->setQuery($query);
		$rows = $db->loadObjectList();

		if (empty($rows))
		{
			return $result;
		}

		$params = json_decode($rows[0]->params, true);

		$result['tips'] = !empty($params['ai_nano_tips']) ? $params['ai_nano_tips'] : null;

		return $result;
	}

	/**
	 * Get the real generated Micro Learning flashcard deck for a course, for the frontend "Micro
	 * Learning" card (templates/tjbase5/html/com_tjlms/course/vowelai_microlearning.php). Read-only,
	 * no auth check - the page embedding this card already gates access at the course level. Also
	 * exposes the lesson's own id, so the frontend deck can report back to markMicroLearningViewed()
	 * once the learner reaches the last card (for the Completion Rule Engine).
	 *
	 * @param   int  $courseId  Course id
	 *
	 * @return  array  array('cards' => array|null, 'lesson_id' => int|null)
	 *
	 * @since  5.0.5
	 */
	public function getFrontendMicroLearningForCourse($courseId)
	{
		$result = array('cards' => null, 'lesson_id' => null);

		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select($db->quoteName(array('id', 'params')))
			->from($db->quoteName('#__tjlms_lessons'))
			->where($db->quoteName('course_id') . ' = ' . (int) $courseId)
			->where($db->quoteName('mod_id') . ' = 0')
			->where($db->quoteName('state') . ' = 1')
			->where($db->quoteName('format') . ' = ' . $db->quote('aimicrolearning'))
			->order($db->quoteName('id') . ' DESC');

		$db->setQuery($query);
		$rows = $db->loadObjectList();

		if (empty($rows))
		{
			return $result;
		}

		$params = json_decode($rows[0]->params, true);

		$result['cards']     = !empty($params['ai_micro_cards']) ? $params['ai_micro_cards'] : null;
		$result['lesson_id'] = (int) $rows[0]->id;

		return $result;
	}

	/**
	 * Mark a learner as having viewed a course's Micro Learning AI lesson (reached the last card of
	 * the flashcard deck), for the Completion Rule Engine's "count this when the learner sees it"
	 * option. Writes a real #__tjlms_lesson_track row via the standard site-side tracking helper
	 * (which itself enforces the normal course-enrollment/ACL checks via canUserLaunch()), so
	 * TjlmsModelCompletionrules::getLiveStatusForCourse() picks it up exactly like any other lesson
	 * - no new evaluation logic of its own. The caller-supplied lesson id is validated server-side
	 * against course_id/mod_id/format first, so this endpoint can't be used to mark an arbitrary
	 * lesson "complete" for free.
	 *
	 * @param   int  $courseId  Course id
	 * @param   int  $lessonId  Lesson id (must be this course's Micro Learning AI lesson)
	 * @param   int  $userId    Logged-in learner's user id
	 *
	 * @return  bool  Whether a genuine Micro Learning lesson was found and a tracking attempt made
	 *                 (not a guarantee that access was actually granted - a denied/ineligible
	 *                 learner is a silent no-op, same as the standard lesson player)
	 *
	 * @since   5.0.7
	 */
	public function markMicroLearningViewed($courseId, $lessonId, $userId)
	{
		$courseId = (int) $courseId;
		$lessonId = (int) $lessonId;
		$userId   = (int) $userId;

		if (!$courseId || !$lessonId || !$userId)
		{
			return false;
		}

		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select('1')
			->from($db->quoteName('#__tjlms_lessons'))
			->where($db->quoteName('id') . ' = ' . $lessonId)
			->where($db->quoteName('course_id') . ' = ' . $courseId)
			->where($db->quoteName('mod_id') . ' = 0')
			->where($db->quoteName('format') . ' = ' . $db->quote('aimicrolearning'))
			->where($db->quoteName('state') . ' = 1');

		$db->setQuery($query);

		if (!$db->loadResult())
		{
			return false;
		}

		require_once JPATH_SITE . '/components/com_tjlms/helpers/tracking.php';

		$trackObj                   = new stdClass;
		$trackObj->attempt          = 1;
		$trackObj->score            = 100;
		$trackObj->lesson_status    = 'completed';
		$trackObj->current_position = 1;
		$trackObj->last_accessed_on = Factory::getDate()->toSql();

		(new ComtjlmstrackingHelper)->update_lesson_track($lessonId, $userId, $trackObj);

		return true;
	}

	/**
	 * Get the course's Formative Simulation AI lesson, for the frontend player
	 * (templates/tjbase5/html/com_tjlms/course/vowelai_simformative.php) to know whether one exists
	 * and what to call it. Deliberately does NOT return the stored simulation prompt itself - that
	 * stays server-side only (see getSimFormativePromptForLesson()), read fresh on every turn by
	 * components/com_tjlms/controllers/ailesson.php::simformativeturn(), so the browser never sees
	 * or can tamper with it.
	 *
	 * @param   int  $courseId  Course id
	 *
	 * @return  array  array('lesson_id' => int|null, 'title' => string|null)
	 *
	 * @since  5.0.7
	 */
	public function getFrontendSimFormativeForCourse($courseId)
	{
		$result = array('lesson_id' => null, 'title' => null);

		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select($db->quoteName(array('id', 'title')))
			->from($db->quoteName('#__tjlms_lessons'))
			->where($db->quoteName('course_id') . ' = ' . (int) $courseId)
			->where($db->quoteName('mod_id') . ' = 0')
			->where($db->quoteName('state') . ' = 1')
			->where($db->quoteName('format') . ' = ' . $db->quote('aisimformative'))
			->order($db->quoteName('id') . ' DESC');

		$db->setQuery($query);
		$row = $db->loadObject();

		if (!$row)
		{
			return $result;
		}

		$result['lesson_id'] = (int) $row->id;
		$result['title']     = $row->title;

		return $result;
	}

	/**
	 * Load the stored, KA-grounded simulation prompt for a Formative Simulation lesson, validating
	 * that the given lesson id genuinely belongs to this course and is the right format first (same
	 * validation shape as markMicroLearningViewed()) - so a caller can't use an arbitrary lesson id
	 * to read some other lesson's data.
	 *
	 * @param   int  $courseId  Course id
	 * @param   int  $lessonId  Lesson id (must be this course's Formative Simulation AI lesson)
	 *
	 * @return  string|null
	 *
	 * @since  5.0.7
	 */
	public function getSimFormativePromptForLesson($courseId, $lessonId)
	{
		$courseId = (int) $courseId;
		$lessonId = (int) $lessonId;

		if (!$courseId || !$lessonId)
		{
			return null;
		}

		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select($db->quoteName('params'))
			->from($db->quoteName('#__tjlms_lessons'))
			->where($db->quoteName('id') . ' = ' . $lessonId)
			->where($db->quoteName('course_id') . ' = ' . $courseId)
			->where($db->quoteName('mod_id') . ' = 0')
			->where($db->quoteName('format') . ' = ' . $db->quote('aisimformative'))
			->where($db->quoteName('state') . ' = 1');

		$db->setQuery($query);
		$paramsJson = $db->loadResult();

		if (!$paramsJson)
		{
			return null;
		}

		$params = json_decode($paramsJson, true);

		return !empty($params['ai_sim_prompt']) ? $params['ai_sim_prompt'] : null;
	}

	/**
	 * Get the course's Summative Simulation AI lesson, for the frontend player
	 * (templates/tjbase5/html/com_tjlms/course/vowelai_simsummative.php) to know whether one exists
	 * and what to call it. Mirrors getFrontendSimFormativeForCourse() exactly (format changed) -
	 * deliberately does NOT return the stored simulation prompt itself.
	 *
	 * @param   int  $courseId  Course id
	 *
	 * @return  array  array('lesson_id' => int|null, 'title' => string|null)
	 *
	 * @since  5.0.7
	 */
	public function getFrontendSimSummativeForCourse($courseId)
	{
		$result = array('lesson_id' => null, 'title' => null);

		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select($db->quoteName(array('id', 'title')))
			->from($db->quoteName('#__tjlms_lessons'))
			->where($db->quoteName('course_id') . ' = ' . (int) $courseId)
			->where($db->quoteName('mod_id') . ' = 0')
			->where($db->quoteName('state') . ' = 1')
			->where($db->quoteName('format') . ' = ' . $db->quote('aisimsummative'))
			->order($db->quoteName('id') . ' DESC');

		$db->setQuery($query);
		$row = $db->loadObject();

		if (!$row)
		{
			return $result;
		}

		$result['lesson_id'] = (int) $row->id;
		$result['title']     = $row->title;

		return $result;
	}

	/**
	 * Load the stored Summative Simulation system prompt for a lesson, validating that the given
	 * lesson id genuinely belongs to this course and is the right format first. Mirrors
	 * getSimFormativePromptForLesson() exactly (format changed).
	 *
	 * @param   int  $courseId  Course id
	 * @param   int  $lessonId  Lesson id (must be this course's Summative Simulation AI lesson)
	 *
	 * @return  string|null
	 *
	 * @since  5.0.7
	 */
	public function getSimSummativePromptForLesson($courseId, $lessonId)
	{
		$courseId = (int) $courseId;
		$lessonId = (int) $lessonId;

		if (!$courseId || !$lessonId)
		{
			return null;
		}

		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select($db->quoteName('params'))
			->from($db->quoteName('#__tjlms_lessons'))
			->where($db->quoteName('id') . ' = ' . $lessonId)
			->where($db->quoteName('course_id') . ' = ' . $courseId)
			->where($db->quoteName('mod_id') . ' = 0')
			->where($db->quoteName('format') . ' = ' . $db->quote('aisimsummative'))
			->where($db->quoteName('state') . ' = 1');

		$db->setQuery($query);
		$paramsJson = $db->loadResult();

		if (!$paramsJson)
		{
			return null;
		}

		$params = json_decode($paramsJson, true);

		return !empty($params['ai_sim_prompt']) ? $params['ai_sim_prompt'] : null;
	}

	/**
	 * Resolve which attempt number a live simulation conversation belongs to. Reuses the attempt
	 * number already logged against this conv_id if any row exists for it yet (a later turn of the
	 * same run); otherwise this is a brand new run, so it gets one more than the highest attempt_no
	 * already logged for this lesson+user (starting at 1 the very first time).
	 *
	 * @param   int     $lessonId  Lesson id
	 * @param   int     $userId    User id
	 * @param   string  $convId    Client-generated id grouping every turn of one simulation run
	 *
	 * @return  int
	 *
	 * @since  5.0.7
	 */
	public function resolveSimAttemptNo($lessonId, $userId, $convId)
	{
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select($db->quoteName('attempt_no'))
			->from($db->quoteName('#__tjlms_simulation_responses'))
			->where($db->quoteName('lesson_id') . ' = ' . (int) $lessonId)
			->where($db->quoteName('user_id') . ' = ' . (int) $userId)
			->where($db->quoteName('conv_id') . ' = ' . $db->quote($convId))
			->order($db->quoteName('id') . ' ASC');

		$db->setQuery($query, 0, 1);
		$existing = $db->loadResult();

		if ($existing !== null)
		{
			return (int) $existing;
		}

		$query = $db->getQuery(true);
		$query->select('MAX(' . $db->quoteName('attempt_no') . ')')
			->from($db->quoteName('#__tjlms_simulation_responses'))
			->where($db->quoteName('lesson_id') . ' = ' . (int) $lessonId)
			->where($db->quoteName('user_id') . ' = ' . (int) $userId);

		$db->setQuery($query);

		return ((int) $db->loadResult()) + 1;
	}

	/**
	 * Log one message exchanged during a live Formative Simulation turn, into
	 * #__tjlms_simulation_responses, for reporting/audit. Kept generic (not "formative-specific")
	 * so a future Summative Simulation can log into the same table. Never throws - a logging
	 * failure must not break the actual simulation response the learner is waiting on, same
	 * "best-effort" convention as markMicroLearningViewed()'s tracking ping.
	 *
	 * @param   int     $courseId   Course id
	 * @param   int     $lessonId   Lesson id
	 * @param   int     $userId     User id
	 * @param   int     $attemptNo  Attempt number (see resolveSimAttemptNo())
	 * @param   string  $type       AI lesson type, e.g. 'simformative'
	 * @param   string  $convId     Client-generated id grouping every turn of one simulation run
	 * @param   string  $from       Sender: 'learner'|'persona'|'coach'
	 * @param   string  $to         Recipient: 'ai'|'learner'
	 * @param   string  $text       Message content
	 *
	 * @return  void
	 *
	 * @since  5.0.7
	 */
	public function logSimulationResponse($courseId, $lessonId, $userId, $attemptNo, $type, $convId, $from, $to, $text)
	{
		try
		{
			$db  = $this->getDbo();
			$row = new stdClass;

			$row->course_id  = (int) $courseId;
			$row->lesson_id  = (int) $lessonId;
			$row->user_id    = (int) $userId;
			$row->attempt_no = (int) $attemptNo;
			$row->type       = (string) $type;
			$row->conv_id    = (string) $convId;
			$row->from       = (string) $from;
			$row->to         = (string) $to;
			$row->text       = (string) $text;
			$row->timestamp  = Factory::getDate()->toSql();

			$db->insertObject('#__tjlms_simulation_responses', $row);
		}
		catch (Exception $e)
		{
			// Best-effort logging - a failed insert here must not surface to the learner.
		}
	}

	/**
	 * Get the real generated TL;DR Text sections and/or TL;DR Audio URL for a course, for the
	 * frontend "TL;DR SUMMARY" card (templates/tjbase5/html/com_tjlms/course/vowelai_tldr.php) to
	 * plug into its existing layout. Read-only, no auth check - the page embedding this card
	 * already gates access at the course level.
	 *
	 * @param   int  $courseId  Course id
	 *
	 * @return  array  array('text' => array|null, 'audio_url' => string|null)
	 *
	 * @since  5.0.4
	 */
	public function getFrontendTldrForCourse($courseId)
	{
		$result = array('text' => null, 'audio_url' => null);

		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select($db->quoteName(array('id', 'format', 'params')))
			->from($db->quoteName('#__tjlms_lessons'))
			->where($db->quoteName('course_id') . ' = ' . (int) $courseId)
			->where($db->quoteName('mod_id') . ' = 0')
			->where($db->quoteName('state') . ' = 1')
			->where($db->quoteName('format') . ' IN (' . $db->quote('aitldrtext') . ', ' . $db->quote('aitldraudio') . ')')
			->order($db->quoteName('id') . ' DESC');

		$db->setQuery($query);

		// Each type is meant to be a singleton per course (see getExistingLessonOfType()), but
		// order by id DESC and take the first match per type regardless, so a stale duplicate can
		// never silently win over the current one.
		foreach ((array) $db->loadObjectList() as $row)
		{
			$params = json_decode($row->params, true);

			if ($row->format === 'aitldrtext' && $result['text'] === null && !empty($params['ai_tldr_sections']))
			{
				$result['text'] = $params['ai_tldr_sections'];
			}
			elseif ($row->format === 'aitldraudio' && $result['audio_url'] === null && !empty($params['ai_audio_url']))
			{
				$result['audio_url'] = $params['ai_audio_url'];
			}
		}

		return $result;
	}
}
