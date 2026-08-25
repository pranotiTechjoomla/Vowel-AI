<?php
/**
 * @package     Shika
 * @subpackage  com_tjlms
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Formative Simulation card: a live, turn-by-turn coached roleplay (an in-character reply plus a
 * coaching-feedback note each turn, ending in a Markdown scorecard), driven by the KA-grounded
 * prompt generated once at lesson creation (TjlmsModelAilesson::generateSimFormativePrompt(),
 * stored in the lesson's params). Every turn is a live AI call proxied through
 * components/com_tjlms/controllers/ailesson.php::simformativeturn() - the system prompt itself
 * never reaches the browser, only the running user/assistant conversation history does.
 */

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Language\Text;

require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/models/ailesson.php';

$course        = $this->item;
$aiLessonModel = new TjlmsModelAilesson;
$simData       = $aiLessonModel->getFrontendSimFormativeForCourse($course->id);
$simLessonId   = $simData['lesson_id'];
$simTitle      = $simData['title'];
?>
<div class="vowelai-card">
	<div class="vowelai-card__icon"><i class="fa fa-comments-o" aria-hidden="true"></i></div>
	<div class="vowelai-card__eyebrow">Formative Simulation</div>
	<h3 class="vowelai-card__title"><?php echo $this->escape($simTitle ?: $course->title); ?></h3>
	<div class="vowelai-card__meta">Practice &middot; coached, no formal score</div>

	<?php if (empty($simLessonId)) : ?>
		<p class="vowelai-empty-copy"><?php echo Text::_('COM_TJLMS_SIMFORMATIVE_NOT_AVAILABLE'); ?></p>
	<?php else : ?>
		<div class="fsim-wrap" id="fsim_wrap_<?php echo (int) $simLessonId; ?>"
			data-fsim-course-id="<?php echo (int) $course->id; ?>"
			data-fsim-lesson-id="<?php echo (int) $simLessonId; ?>"
			data-fsim-turn-url="<?php echo $this->escape(Uri::root(true) . '/index.php?option=com_tjlms&task=ailesson.simformativeturn'); ?>">

			<div class="fsim-launcher" id="fsim_launcher_<?php echo (int) $simLessonId; ?>">
				<p class="fsim-launcher-copy"><?php echo Text::_('COM_TJLMS_SIMFORMATIVE_LAUNCHER_COPY'); ?></p>
				<button type="button" class="fsim-start-btn"><?php echo Text::_('COM_TJLMS_SIMFORMATIVE_START_BTN'); ?></button>
			</div>

			<div class="fsim-conversation" id="fsim_conversation_<?php echo (int) $simLessonId; ?>" style="display:none;">
				<div class="fsim-toolbar">
					<span class="fsim-turn-badge" id="fsim_turn_badge_<?php echo (int) $simLessonId; ?>"></span>
					<button type="button" class="fsim-restart-btn"><?php echo Text::_('COM_TJLMS_SIMFORMATIVE_RESTART_BTN'); ?></button>
				</div>
				<div class="fsim-messages" id="fsim_messages_<?php echo (int) $simLessonId; ?>"></div>
				<div class="fsim-input-area">
					<textarea class="fsim-input" id="fsim_input_<?php echo (int) $simLessonId; ?>" rows="1"
						placeholder="<?php echo $this->escape(Text::_('COM_TJLMS_SIMFORMATIVE_INPUT_PLACEHOLDER')); ?>"></textarea>
					<button type="button" class="fsim-send-btn"><?php echo Text::_('COM_TJLMS_SIMFORMATIVE_SEND_BTN'); ?></button>
				</div>
				<div class="fsim-error" id="fsim_error_<?php echo (int) $simLessonId; ?>" style="display:none;"></div>
			</div>
		</div>

		<script type="text/javascript">
			(function () {
				var wrap = document.getElementById('fsim_wrap_<?php echo (int) $simLessonId; ?>');

				if (!wrap)
				{
					return;
				}

				var courseId = wrap.getAttribute('data-fsim-course-id');
				var lessonId = wrap.getAttribute('data-fsim-lesson-id');
				var turnUrl  = wrap.getAttribute('data-fsim-turn-url');

				var launcher     = document.getElementById('fsim_launcher_<?php echo (int) $simLessonId; ?>');
				var conversation = document.getElementById('fsim_conversation_<?php echo (int) $simLessonId; ?>');
				var turnBadge    = document.getElementById('fsim_turn_badge_<?php echo (int) $simLessonId; ?>');
				var messagesEl   = document.getElementById('fsim_messages_<?php echo (int) $simLessonId; ?>');
				var inputEl      = document.getElementById('fsim_input_<?php echo (int) $simLessonId; ?>');
				var errorEl      = document.getElementById('fsim_error_<?php echo (int) $simLessonId; ?>');
				var sendBtn      = conversation.querySelector('.fsim-send-btn');
				var restartBtn   = conversation.querySelector('.fsim-restart-btn');
				var startBtn     = launcher.querySelector('.fsim-start-btn');

				var MAX_TURN = 5;
				var history  = [];
				var turn     = 0;
				var busy     = false;
				var done     = false;
				var convId   = '';

				function newConvId() {
					return 'fsim_' + Date.now() + '_' + Math.random().toString(36).slice(2);
				}

				var sendingMsg = <?php echo json_encode(Text::_('COM_TJLMS_SIMFORMATIVE_SENDING')); ?>;
				var errorMsg   = <?php echo json_encode(Text::_('COM_TJLMS_SIMFORMATIVE_ERROR')); ?>;

				function escapeHtml(str) {
					return String(str)
						.replace(/&/g, '&amp;')
						.replace(/</g, '&lt;')
						.replace(/>/g, '&gt;');
				}

				// A very small Markdown-to-HTML pass - just enough for the final scorecard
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

				function extractTag(text, tag) {
					var re = new RegExp('<' + tag + '>([\\s\\S]*?)<\\/' + tag + '>', 'i');
					var m  = text.match(re);
					return m ? m[1].trim() : null;
				}

				function stripTags(text) {
					return text.replace(/<\/?(formative_feedback|roleplay_response)>/gi, '').trim();
				}

				function appendRoleplay(text) {
					var div = document.createElement('div');
					div.className = 'fsim-msg fsim-msg--ai';
					div.innerHTML = '<div class="fsim-bubble">' + escapeHtml(text).replace(/\n/g, '<br>') + '</div>';
					messagesEl.appendChild(div);
					messagesEl.scrollTop = messagesEl.scrollHeight;
				}

				function appendUser(text) {
					var div = document.createElement('div');
					div.className = 'fsim-msg fsim-msg--user';
					div.innerHTML = '<div class="fsim-bubble">' + escapeHtml(text).replace(/\n/g, '<br>') + '</div>';
					messagesEl.appendChild(div);
					messagesEl.scrollTop = messagesEl.scrollHeight;
				}

				function appendFeedback(text) {
					var div = document.createElement('div');
					div.className = 'fsim-feedback';
					div.innerHTML = renderMarkdown(text);
					messagesEl.appendChild(div);
					messagesEl.scrollTop = messagesEl.scrollHeight;
				}

				function appendScorecard(text) {
					var div = document.createElement('div');
					div.className = 'fsim-scorecard';
					div.innerHTML = renderMarkdown(text);
					messagesEl.appendChild(div);
					messagesEl.scrollTop = messagesEl.scrollHeight;
				}

				function setBusy(state) {
					busy = state;
					inputEl.disabled = state || done;
					sendBtn.disabled = state || done;
				}

				function updateTurnBadge() {
					turnBadge.textContent = 'Turn ' + Math.min(turn, MAX_TURN) + ' / ' + MAX_TURN;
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
					typing.className = 'fsim-msg fsim-msg--ai fsim-typing';
					typing.innerHTML = '<div class="fsim-bubble">' + sendingMsg + '</div>';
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

						var feedback = extractTag(block, 'formative_feedback');
						var roleplay = extractTag(block, 'roleplay_response');

						if (turn >= MAX_TURN || (!feedback && !roleplay))
						{
							appendScorecard(block);
							done = true;
							updateTurnBadge();
							setBusy(false);
							return;
						}

						if (feedback)
						{
							appendFeedback(feedback);
						}

						appendRoleplay(stripTags(roleplay || block));
						updateTurnBadge();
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
					updateTurnBadge();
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
					turn++;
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
