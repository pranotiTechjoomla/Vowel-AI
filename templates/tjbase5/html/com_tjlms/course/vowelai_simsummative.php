<?php
/**
 * @package     Shika
 * @subpackage  com_tjlms
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Summative Simulation card: a live, graded roleplay - the AI plays a realistic counterpart and
 * assesses the learner's performance, with no per-turn coaching hints, driven by the KA-grounded
 * prompt built once at lesson creation (TjlmsModelAilesson::generateSimSummativePrompt(), stored in
 * the lesson's params). Every turn is a live AI call proxied through
 * components/com_tjlms/controllers/ailesson.php::simsummativeturn() - the system prompt itself
 * never reaches the browser, only the running user/assistant conversation history does. Unlike
 * Formative Simulation there is no fixed per-turn tag contract or turn badge shown to the learner -
 * the server alone decides (and reports via `done`) when the session has moved from live roleplay
 * to the final debrief, so the learner can't game the turn budget.
 */

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Language\Text;

require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/models/ailesson.php';

$course        = $this->item;
$aiLessonModel = new TjlmsModelAilesson;
$simData       = $aiLessonModel->getFrontendSimSummativeForCourse($course->id);
$simLessonId   = $simData['lesson_id'];
$simTitle      = $simData['title'];
?>
<div class="vowelai-card">
	<div class="vowelai-card__icon"><i class="fa fa-star" aria-hidden="true"></i></div>
	<div class="vowelai-card__eyebrow">Summative Simulation</div>
	<h3 class="vowelai-card__title"><?php echo $this->escape($simTitle ?: $course->title); ?></h3>
	<div class="vowelai-card__meta">Graded &middot; contributes to your score</div>

	<?php if (empty($simLessonId)) : ?>
		<p class="vowelai-empty-copy"><?php echo Text::_('COM_TJLMS_SIMSUMMATIVE_NOT_AVAILABLE'); ?></p>
	<?php else : ?>
		<div class="ssim-wrap" id="ssim_wrap_<?php echo (int) $simLessonId; ?>"
			data-ssim-course-id="<?php echo (int) $course->id; ?>"
			data-ssim-lesson-id="<?php echo (int) $simLessonId; ?>"
			data-ssim-turn-url="<?php echo $this->escape(Uri::root(true) . '/index.php?option=com_tjlms&task=ailesson.simsummativeturn'); ?>">

			<div class="ssim-launcher" id="ssim_launcher_<?php echo (int) $simLessonId; ?>">
				<p class="ssim-launcher-copy"><?php echo Text::_('COM_TJLMS_SIMSUMMATIVE_LAUNCHER_COPY'); ?></p>
				<button type="button" class="ssim-start-btn"><?php echo Text::_('COM_TJLMS_SIMSUMMATIVE_START_BTN'); ?></button>
			</div>

			<div class="ssim-conversation" id="ssim_conversation_<?php echo (int) $simLessonId; ?>" style="display:none;">
				<div class="ssim-toolbar">
					<button type="button" class="ssim-restart-btn"><?php echo Text::_('COM_TJLMS_SIMSUMMATIVE_RESTART_BTN'); ?></button>
				</div>
				<div class="ssim-messages" id="ssim_messages_<?php echo (int) $simLessonId; ?>"></div>
				<div class="ssim-input-area">
					<textarea class="ssim-input" id="ssim_input_<?php echo (int) $simLessonId; ?>" rows="1"
						placeholder="<?php echo $this->escape(Text::_('COM_TJLMS_SIMSUMMATIVE_INPUT_PLACEHOLDER')); ?>"></textarea>
					<button type="button" class="ssim-send-btn"><?php echo Text::_('COM_TJLMS_SIMSUMMATIVE_SEND_BTN'); ?></button>
				</div>
				<div class="ssim-error" id="ssim_error_<?php echo (int) $simLessonId; ?>" style="display:none;"></div>
			</div>
		</div>

		<script type="text/javascript">
			(function () {
				var wrap = document.getElementById('ssim_wrap_<?php echo (int) $simLessonId; ?>');

				if (!wrap)
				{
					return;
				}

				var courseId = wrap.getAttribute('data-ssim-course-id');
				var lessonId = wrap.getAttribute('data-ssim-lesson-id');
				var turnUrl  = wrap.getAttribute('data-ssim-turn-url');

				var launcher     = document.getElementById('ssim_launcher_<?php echo (int) $simLessonId; ?>');
				var conversation = document.getElementById('ssim_conversation_<?php echo (int) $simLessonId; ?>');
				var messagesEl   = document.getElementById('ssim_messages_<?php echo (int) $simLessonId; ?>');
				var inputEl      = document.getElementById('ssim_input_<?php echo (int) $simLessonId; ?>');
				var errorEl      = document.getElementById('ssim_error_<?php echo (int) $simLessonId; ?>');
				var sendBtn      = conversation.querySelector('.ssim-send-btn');
				var restartBtn   = conversation.querySelector('.ssim-restart-btn');
				var startBtn     = launcher.querySelector('.ssim-start-btn');

				// Must match TjlmsHelperAilesson::SIM_SUMMATIVE_MAX_TURNS (components/com_tjlms/
				// controllers/ailesson.php::simsummativeturn() is the actual source of truth - this
				// is only used client-side to clamp the turn number sent, the server clamps too).
				var MAX_TURN = 6;
				var history  = [];
				var turn     = 0;
				var busy     = false;
				var done     = false;
				var convId   = '';

				function newConvId() {
					return 'ssim_' + Date.now() + '_' + Math.random().toString(36).slice(2);
				}

				var sendingMsg = <?php echo json_encode(Text::_('COM_TJLMS_SIMSUMMATIVE_SENDING')); ?>;
				var errorMsg   = <?php echo json_encode(Text::_('COM_TJLMS_SIMSUMMATIVE_ERROR')); ?>;

				function escapeHtml(str) {
					return String(str)
						.replace(/&/g, '&amp;')
						.replace(/</g, '&lt;')
						.replace(/>/g, '&gt;');
				}

				// A very small Markdown-to-HTML pass - just enough for the final debrief
				// (#/##/### headings, **bold**, - bullets), matching the reference prompt's format.
				function renderMarkdown(raw) {
					var lines  = escapeHtml(raw).split('\n');
					var html   = '';
					var inList = false;

					lines.forEach(function (line) {
						var heading = line.match(/^(#{1,3})\s+(.*)$/);
						var bullet  = line.match(/^-\s+(.*)$/);
						var bodyText = line.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');

						if (heading)
						{
							if (inList) { html += '</ul>'; inList = false; }
							var level = heading[1].length + 2;
							html += '<h' + level + '>' + heading[2].replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>') + '</h' + level + '>';
						}
						else if (bullet)
						{
							if (!inList) { html += '<ul>'; inList = true; }
							html += '<li>' + bullet[1].replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>') + '</li>';
						}
						else if (line.trim() === '')
						{
							if (inList) { html += '</ul>'; inList = false; }
						}
						else
						{
							if (inList) { html += '</ul>'; inList = false; }
							html += '<p>' + bodyText + '</p>';
						}
					});

					if (inList) { html += '</ul>'; }

					return html;
				}

				function appendRoleplay(text) {
					var div = document.createElement('div');
					div.className = 'ssim-msg ssim-msg--ai';
					div.innerHTML = '<div class="ssim-bubble">' + renderMarkdown(text) + '</div>';
					messagesEl.appendChild(div);
					messagesEl.scrollTop = messagesEl.scrollHeight;
				}

				function appendUser(text) {
					var div = document.createElement('div');
					div.className = 'ssim-msg ssim-msg--user';
					div.innerHTML = '<div class="ssim-bubble">' + escapeHtml(text).replace(/\n/g, '<br>') + '</div>';
					messagesEl.appendChild(div);
					messagesEl.scrollTop = messagesEl.scrollHeight;
				}

				function appendAssessment(text) {
					var div = document.createElement('div');
					div.className = 'ssim-assessment';
					div.innerHTML = renderMarkdown(text);
					messagesEl.appendChild(div);
					messagesEl.scrollTop = messagesEl.scrollHeight;
				}

				function setBusy(state) {
					busy = state;
					inputEl.disabled = state || done;
					sendBtn.disabled = state || done;
				}

				function showError(msg) {
					errorEl.textContent = msg;
					errorEl.style.display = 'block';
				}

				function clearError() {
					errorEl.style.display = 'none';
				}

				function callTurn() {
					setBusy(true);
					clearError();

					var typing = document.createElement('div');
					typing.className = 'ssim-msg ssim-msg--ai ssim-typing';
					typing.innerHTML = '<div class="ssim-bubble">' + sendingMsg + '</div>';
					messagesEl.appendChild(typing);
					messagesEl.scrollTop = messagesEl.scrollHeight;

					fetch(turnUrl, {
						method: 'POST',
						credentials: 'same-origin',
						headers: { 'Content-Type': 'application/json' },
						body: JSON.stringify({
							course_id: courseId,
							lesson_id: lessonId,
							turn: turn,
							messages: history,
							conv_id: convId
						})
					})
					.then(function (resp) { return resp.json(); })
					.then(function (data) {
						typing.remove();

						if (!data.success)
						{
							showError(data.error || errorMsg);
							setBusy(false);
							return;
						}

						var block = (data.content && data.content[0] && data.content[0].text) || '';
						history.push({ role: 'assistant', content: block });

						if (data.done)
						{
							appendAssessment(block);
							done = true;
							setBusy(true);
							return;
						}

						appendRoleplay(block);
						setBusy(false);
						inputEl.focus();
					})
					.catch(function () {
						typing.remove();
						showError(errorMsg);
						setBusy(false);
					});
				}

				startBtn.addEventListener('click', function () {
					launcher.style.display = 'none';
					conversation.style.display = 'block';
					turn = 1;
					convId = newConvId();
					history = [{ role: 'user', content: '(Begin the simulation.)' }];
					callTurn();
				});

				restartBtn.addEventListener('click', function () {
					history = [];
					turn = 0;
					done = false;
					convId = '';
					messagesEl.innerHTML = '';
					conversation.style.display = 'none';
					launcher.style.display = 'block';
					setBusy(false);
				});

				sendBtn.addEventListener('click', function () {
					var text = inputEl.value.trim();

					if (!text || busy || done)
					{
						return;
					}

					inputEl.value = '';
					turn = Math.min(turn + 1, MAX_TURN);
					history.push({ role: 'user', content: text });
					appendUser(text);
					callTurn();
				});

				inputEl.addEventListener('keydown', function (e) {
					if (e.key === 'Enter' && !e.shiftKey)
					{
						e.preventDefault();
						sendBtn.click();
					}
				});
			})();
		</script>
	<?php endif; ?>
</div>
