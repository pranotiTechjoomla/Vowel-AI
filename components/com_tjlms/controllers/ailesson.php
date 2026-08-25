<?php
/**
 * @package     TJLms
 * @subpackage  com_shika
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2021 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Site-side AI Lesson controller. Lesson generation/creation is admin-only
 * (administrator/components/com_tjlms/controllers/ailesson.php) - this one only exists to let a
 * logged-in learner report back that they've viewed an AI lesson, for the Completion Rule Engine.
 * Currently only Micro Learning wires this up (see vowelai_microlearning.php).
 */

// No direct access
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;

jimport('joomla.application.component.controller');

/**
 * Site-side AI Lesson controller.
 *
 * @since  5.0.7
 */
class TjlmsControllerAilesson extends TjlmsController
{
	/**
	 * Mark the course's Micro Learning AI lesson as viewed (the learner reached the last card of
	 * the flashcard deck) for the logged-in learner, so the Completion Rule Engine can count it if
	 * the admin configured that lesson as mandatory/any. Silently no-ops for guests or an invalid/
	 * mismatched lesson id - this is a best-effort tracking ping, not something the learner needs
	 * to see fail.
	 *
	 * @return  void
	 *
	 * @since   5.0.7
	 */
	public function completemicrolearning()
	{
		header('Content-type: application/json');

		$input    = Factory::getApplication()->input;
		$userId   = (int) Factory::getUser()->id;
		$courseId = $input->getInt('course_id', 0);
		$lessonId = $input->getInt('lesson_id', 0);

		if ($userId > 0 && $courseId > 0 && $lessonId > 0)
		{
			require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/models/ailesson.php';
			(new TjlmsModelAilesson)->markMicroLearningViewed($courseId, $lessonId, $userId);
		}

		echo json_encode(array('success' => true));
		jexit();
	}

	/**
	 * Ajax task: run one live turn of a course's Formative Simulation. The client sends only the
	 * running user/assistant conversation history and a turn number - never a system prompt of its
	 * own - so a logged-in learner can't repurpose this endpoint (and the AI API key behind it) as
	 * a free-form chat proxy. The actual, KA-grounded simulation prompt is loaded here, server-side,
	 * from the lesson itself (TjlmsModelAilesson::getSimFormativePromptForLesson()) and never sent
	 * to the browser.
	 *
	 * @return  void
	 *
	 * @since   5.0.7
	 */
	public function simformativeturn()
	{
		header('Cache-Control: no-cache, must-revalidate');
		header('Content-type: application/json');

		$ret = array('success' => false, 'error' => '');

		$userId = (int) Factory::getUser()->id;

		if ($userId <= 0)
		{
			$ret['error'] = Text::_('COM_TJLMS_SIMFORMATIVE_LOGIN_REQUIRED');
			echo json_encode($ret);
			jexit();
		}

		if (!$this->isAiEnabled())
		{
			$ret['error'] = Text::_('COM_TJLMS_KA_AI_DISABLED');
			echo json_encode($ret);
			jexit();
		}

		$body = json_decode(file_get_contents('php://input'), true);
		$body = is_array($body) ? $body : array();

		$courseId = isset($body['course_id']) ? (int) $body['course_id'] : 0;
		$lessonId = isset($body['lesson_id']) ? (int) $body['lesson_id'] : 0;
		$turn     = isset($body['turn']) ? (int) $body['turn'] : 1;
		$turn     = max(1, min(5, $turn));
		$messages = (isset($body['messages']) && is_array($body['messages'])) ? $body['messages'] : array();

		// The client generates this once per simulation run (see vowelai_simformative.php) and
		// resends it every turn, purely so every logged row for one run groups together - it's
		// never used for access control, so a malformed/missing one just falls back to a fresh id
		// instead of failing the request.
		$convId = isset($body['conv_id']) ? preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $body['conv_id']) : '';
		$convId = mb_substr($convId, 0, 64);

		if ($convId === '')
		{
			$convId = 'fsim_' . $userId . '_' . time();
		}

		if (!$courseId || !$lessonId)
		{
			$ret['error'] = Text::_('COM_TJLMS_AILESSON_INVALID_REQUEST');
			echo json_encode($ret);
			jexit();
		}

		// Bound the conversation history sent per request - keeps token usage/cost predictable;
		// the 5-turn design never legitimately needs more than a handful of prior messages.
		if (count($messages) > 12)
		{
			$messages = array_slice($messages, -12);
		}

		require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/models/ailesson.php';
		$model  = new TjlmsModelAilesson;
		$prompt = $model->getSimFormativePromptForLesson($courseId, $lessonId);

		if (empty($prompt))
		{
			$ret['error'] = Text::_('COM_TJLMS_SIMFORMATIVE_NOT_FOUND');
			echo json_encode($ret);
			jexit();
		}

		$prompt = str_replace('{{TURN}}', (string) $turn, $prompt);

		$attemptNo = $model->resolveSimAttemptNo($lessonId, $userId, $convId);

		// Log the learner's newest message (the last entry of the running history) before calling
		// the AI, so a row is captured even if the AI call itself then fails.
		$lastMessage = end($messages);

		if ($lastMessage && isset($lastMessage['content']))
		{
			$model->logSimulationResponse($courseId, $lessonId, $userId, $attemptNo, 'simformative', $convId, 'learner', 'ai', (string) $lastMessage['content']);
		}

		require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/helpers/ailesson.php';
		$maxTokens = ($turn >= 5) ? 2000 : 900;
		$result    = (new TjlmsHelperAilesson)->chatTurn($prompt, $messages, $maxTokens);

		if (!$result['success'])
		{
			$ret['error'] = $result['error'];
			echo json_encode($ret);
			jexit();
		}

		$block    = $result['text'];
		$feedback = $this->extractSimTag($block, 'formative_feedback');
		$roleplay = $this->extractSimTag($block, 'roleplay_response');

		if ($turn >= 5 || (!$feedback && !$roleplay))
		{
			// Final turn: the model drops both personas and returns just the Markdown scorecard.
			$model->logSimulationResponse($courseId, $lessonId, $userId, $attemptNo, 'simformative', $convId, 'coach', 'learner', $block);
		}
		else
		{
			if ($feedback)
			{
				$model->logSimulationResponse($courseId, $lessonId, $userId, $attemptNo, 'simformative', $convId, 'coach', 'learner', $feedback);
			}

			if ($roleplay)
			{
				$model->logSimulationResponse($courseId, $lessonId, $userId, $attemptNo, 'simformative', $convId, 'persona', 'learner', $roleplay);
			}
		}

		$ret['success'] = true;
		$ret['content']  = array(array('type' => 'text', 'text' => $block));

		echo json_encode($ret);
		jexit();
	}

	/**
	 * Pull the content of a <tagname>...</tagname> block out of a simulation reply, same
	 * contract as the frontend's own tag parsing in vowelai_simformative.php.
	 *
	 * @param   string  $text  Raw AI reply text
	 * @param   string  $tag   Tag name (formative_feedback|roleplay_response)
	 *
	 * @return  string|null
	 *
	 * @since   5.0.7
	 */
	private function extractSimTag($text, $tag)
	{
		if (preg_match('/<' . $tag . '>(.*?)<\/' . $tag . '>/is', $text, $matches))
		{
			return trim($matches[1]);
		}

		return null;
	}

	/**
	 * Ajax task: run one live turn of a course's Summative Simulation. Same client-facing safeguard
	 * shape as simformativeturn() (login + enable_ai required, only a running user/assistant history
	 * is accepted from the client, the actual system prompt is loaded fresh server-side every turn
	 * and never sent to the browser) - see that method's docblock for the full rationale, which
	 * applies here unchanged.
	 *
	 * Unlike Formative Simulation (a fixed 5-turn budget, tag-wrapped per-turn coaching feedback, and
	 * the client itself detecting the final turn by the absence of those tags), the Summative engine
	 * has no per-turn coaching output and no fixed tag contract - it is a graded roleplay that ends
	 * either when the learner explicitly asks to debrief or when the turn budget
	 * (TjlmsHelperAilesson::SIM_SUMMATIVE_MAX_TURNS) is reached, and it signals the transition itself
	 * in plain text (its configured prompt asks it to emit a "SIMULATION COMPLETE" sentinel before
	 * dropping character). So this method - not the client - decides whether the session is over
	 * (isDebriefText()) and reports that explicitly via the response's `done` flag, rather than
	 * asking the frontend to re-derive it from tag parsing that doesn't exist here.
	 *
	 * @return  void
	 *
	 * @since   5.0.7
	 */
	public function simsummativeturn()
	{
		header('Cache-Control: no-cache, must-revalidate');
		header('Content-type: application/json');

		$ret = array('success' => false, 'error' => '');

		$userId = (int) Factory::getUser()->id;

		if ($userId <= 0)
		{
			$ret['error'] = Text::_('COM_TJLMS_SIMSUMMATIVE_LOGIN_REQUIRED');
			echo json_encode($ret);
			jexit();
		}

		if (!$this->isAiEnabled())
		{
			$ret['error'] = Text::_('COM_TJLMS_KA_AI_DISABLED');
			echo json_encode($ret);
			jexit();
		}

		$body = json_decode(file_get_contents('php://input'), true);
		$body = is_array($body) ? $body : array();

		require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/helpers/ailesson.php';
		$maxTurns = TjlmsHelperAilesson::SIM_SUMMATIVE_MAX_TURNS;

		$courseId = isset($body['course_id']) ? (int) $body['course_id'] : 0;
		$lessonId = isset($body['lesson_id']) ? (int) $body['lesson_id'] : 0;
		$turn     = isset($body['turn']) ? (int) $body['turn'] : 1;
		$turn     = max(1, min($maxTurns, $turn));
		$messages = (isset($body['messages']) && is_array($body['messages'])) ? $body['messages'] : array();

		// Same purely-grouping, never-trusted-for-access id as simformativeturn()'s conv_id.
		$convId = isset($body['conv_id']) ? preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $body['conv_id']) : '';
		$convId = mb_substr($convId, 0, 64);

		if ($convId === '')
		{
			$convId = 'ssim_' . $userId . '_' . time();
		}

		if (!$courseId || !$lessonId)
		{
			$ret['error'] = Text::_('COM_TJLMS_AILESSON_INVALID_REQUEST');
			echo json_encode($ret);
			jexit();
		}

		// Same bound as simformativeturn() - keeps token usage/cost predictable.
		if (count($messages) > 16)
		{
			$messages = array_slice($messages, -16);
		}

		require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/models/ailesson.php';
		$model  = new TjlmsModelAilesson;
		$prompt = $model->getSimSummativePromptForLesson($courseId, $lessonId);

		if (empty($prompt))
		{
			$ret['error'] = Text::_('COM_TJLMS_SIMSUMMATIVE_NOT_FOUND');
			echo json_encode($ret);
			jexit();
		}

		// [CURRENT_TURN] is appended here, fresh every request, rather than baked into the stored
		// prompt at creation time - see generateSimSummativePrompt()'s docblock for why.
		$prompt .= "\n\n[CURRENT_TURN]\n" . $turn . ' of ' . $maxTurns;

		$attemptNo = $model->resolveSimAttemptNo($lessonId, $userId, $convId);

		// Log the learner's newest message before calling the AI, so a row is captured even if the
		// AI call itself then fails - same convention as simformativeturn().
		$lastMessage = end($messages);

		if ($lastMessage && isset($lastMessage['content']))
		{
			$model->logSimulationResponse($courseId, $lessonId, $userId, $attemptNo, 'simsummative', $convId, 'learner', 'ai', (string) $lastMessage['content']);
		}

		// A learner explicitly asking to debrief, or the forced final turn, warrants more headroom
		// for a full scorecard reply than an ordinary in-character turn.
		$lastMessageText = ($lastMessage && isset($lastMessage['content'])) ? (string) $lastMessage['content'] : '';
		$maxTokens       = ($turn >= $maxTurns || $this->isDebriefTrigger($lastMessageText)) ? 2000 : 900;

		$result = (new TjlmsHelperAilesson)->chatTurn($prompt, $messages, $maxTokens);

		if (!$result['success'])
		{
			$ret['error'] = $result['error'];
			echo json_encode($ret);
			jexit();
		}

		$block = $result['text'];
		$done  = ($turn >= $maxTurns || $this->isDebriefText($block));
		$block = $this->stripSimSummativeChrome($block);

		$model->logSimulationResponse(
			$courseId, $lessonId, $userId, $attemptNo, 'simsummative', $convId,
			$done ? 'coach' : 'persona', 'learner', $block
		);

		$ret['success'] = true;
		$ret['done']    = $done;
		$ret['content'] = array(array('type' => 'text', 'text' => $block));

		echo json_encode($ret);
		jexit();
	}

	/**
	 * Whether the learner's message is one of the explicit phrases the configured Summative
	 * Simulation prompt (ai_prompt_simulation_coaching) documents as a debrief trigger. Used only to
	 * grant a turn more token headroom for a likely scorecard reply - never to force the transition
	 * server-side, since the model itself (per its own instructions) decides when to actually switch
	 * phases.
	 *
	 * @param   string  $text  Learner's message text
	 *
	 * @return  bool
	 *
	 * @since   5.0.7
	 */
	private function isDebriefTrigger($text)
	{
		return (bool) preg_match(
			'/\b(let\'?s\s+debrief|debrief|end\s+(the\s+)?simulation|simulation\s+complete|i\'?m\s+done|wrap\s+up|give\s+me\s+my\s+score|score\s+me)\b/i',
			$text
		);
	}

	/**
	 * Whether an AI reply is the Summative Simulation's Phase 2 debrief, rather than an in-character
	 * Phase 1 reply. The configured prompt asks the model to emit a literal "SIMULATION COMPLETE"
	 * sentinel before dropping character and delivering the scorecard - this checks for that (plus a
	 * couple of close variants, in case the model paraphrases slightly) so the response's `done` flag
	 * is reliable without depending on any tag contract (Summative has none, unlike Formative).
	 *
	 * @param   string  $text  Raw AI reply text
	 *
	 * @return  bool
	 *
	 * @since   5.0.7
	 */
	private function isDebriefText($text)
	{
		return (bool) preg_match('/simulation\s+complete|debrief\s+the\s+session|senior\s+coach/i', $text);
	}

	/**
	 * Strip the Summative engine's own "stage directions" out of a reply before it's shown to the
	 * learner or logged: the Startup Protocol's setup announcement paragraph ("Setting up your
	 * simulation. Topic: ... Begin when ready.") and any "---...---" sentinel/separator line (e.g.
	 * "---SIMULATION START---", "---SIMULATION COMPLETE...---"). Both describe the simulation's own
	 * design/state transitions to itself - useful for isDebriefText() to detect, not something the
	 * learner should read as part of the in-character conversation. Must run AFTER isDebriefText()
	 * has already inspected the raw text, since it removes the very sentinel that check looks for.
	 *
	 * @param   string  $text  Raw AI reply text
	 *
	 * @return  string
	 *
	 * @since   5.0.7
	 */
	private function stripSimSummativeChrome($text)
	{
		$text = preg_replace('/Setting up your simulation\..*?Begin when ready\.\s*/is', '', $text);
		$text = preg_replace('/^\s*-{2,}.*-{2,}\s*$/m', '', $text);
		$text = preg_replace('/\n{3,}/', "\n\n", $text);

		return trim($text);
	}

	/**
	 * Whether AI features are enabled globally.
	 *
	 * @return  bool
	 *
	 * @since   5.0.7
	 */
	private function isAiEnabled()
	{
		$tjlmsparams = ComponentHelper::getParams('com_tjlms');

		return (bool) $tjlmsparams->get('enable_ai', '0', 'INT');
	}
}
