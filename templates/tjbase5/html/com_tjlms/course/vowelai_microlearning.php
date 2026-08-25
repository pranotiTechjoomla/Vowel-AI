<?php
/**
 * @package     Shika
 * @subpackage  com_tjlms
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Micro Learning card: a navigable flashcard deck (alternating CONCEPT/ASSESSMENT cards),
 * populated from the real generated Micro Learning lesson for this course (via
 * TjlmsModelAilesson::getFrontendMicroLearningForCourse()). Falls back to sample cards in the
 * same shape when no Micro Learning lesson has been generated yet. Uses the shared .vowelai-card
 * header (yellow top border/icon), same as the other AI-lesson cards.
 *
 * Reaching the last card pings TjlmsControllerAilesson::completemicrolearning() once, so the
 * Completion Rule Engine can count this lesson if the admin configured it as mandatory/any - only
 * fires when this is a real generated lesson (a lesson_id exists), not for the sample fallback.
 */

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Uri\Uri;

require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/models/ailesson.php';

$course        = $this->item;
$aiLessonModel = new TjlmsModelAilesson;
$microData     = $aiLessonModel->getFrontendMicroLearningForCourse($course->id);
$cards         = $microData['cards'];
$microLessonId = $microData['lesson_id'];

if (empty($cards))
{
	// Sample fallback content has no real lesson behind it - never fire the "viewed" ping for it.
	$microLessonId = null;

	$cards = array(
		array('type' => 'CONCEPT', 'headline' => 'Why this matters', 'body' => 'A quick reason this topic is worth your time.', 'bullets' => array(), 'options' => array(), 'answer' => -1),
		array('type' => 'CONCEPT', 'headline' => 'The core idea in one line', 'body' => 'The single most important takeaway from this course.', 'bullets' => array(), 'options' => array(), 'answer' => -1),
		array('type' => 'CONCEPT', 'headline' => 'A common mistake to avoid', 'body' => 'Something learners often get wrong, and how to sidestep it.', 'bullets' => array(), 'options' => array(), 'answer' => -1),
		array(
			'type'     => 'ASSESSMENT',
			'headline' => 'Quick check',
			'body'     => 'Which of these best describes what you just learned?',
			'bullets'  => array(),
			'options'  => array('A vague guess', 'The core idea from this deck', 'Something unrelated'),
			'answer'   => 1,
		),
		array('type' => 'CONCEPT', 'headline' => 'How to apply it today', 'body' => 'One concrete way to put this into practice right now.', 'bullets' => array(), 'options' => array(), 'answer' => -1),
	);
}

$totalCards = count($cards);
?>
<div class="vowelai-card">
	<div class="vowelai-card__icon"><i class="fa fa-flash" aria-hidden="true"></i></div>
	<div class="vowelai-card__eyebrow">Micro Learning</div>
	<h3 class="vowelai-card__title"><?php echo $this->escape($course->title); ?> &mdash; Bite-sized cards</h3>
	<div class="vowelai-card__meta"><?php echo $totalCards; ?> cards &middot; ~30 seconds each</div>

	<div class="mc-progress-wrap">
		<div class="mc-progress-track"><div class="mc-progress-fill" id="mc_progress_fill" style="width: <?php echo round(100 / $totalCards); ?>%;"></div></div>
		<div class="mc-progress-label" id="mc_progress_label">1 / <?php echo $totalCards; ?></div>
	</div>

	<div class="mc-deck" id="mc_deck"
		<?php if (!empty($microLessonId)) : ?>
			data-mc-course-id="<?php echo (int) $course->id; ?>"
			data-mc-lesson-id="<?php echo (int) $microLessonId; ?>"
			data-mc-track-url="<?php echo $this->escape(Uri::root(true) . '/index.php?option=com_tjlms&task=ailesson.completemicrolearning'); ?>"
		<?php endif; ?>
	>
		<?php foreach ($cards as $i => $card) : ?>
			<div class="mc-card" data-mc-index="<?php echo $i; ?>" style="<?php echo $i === 0 ? '' : 'display:none;'; ?>">
				<div class="mc-type mc-type--<?php echo strtolower($this->escape($card['type'])); ?>"><?php echo $this->escape($card['type']); ?></div>
				<div class="mc-headline"><?php echo $this->escape($card['headline']); ?></div>
				<?php if (!empty($card['body'])) : ?><div class="mc-body"><?php echo $this->escape($card['body']); ?></div><?php endif; ?>

				<?php if (!empty($card['bullets'])) : ?>
					<ul class="mc-bullets">
						<?php foreach ($card['bullets'] as $bullet) : ?><li><?php echo $this->escape($bullet); ?></li><?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<?php if ($card['type'] === 'ASSESSMENT' && !empty($card['options'])) : ?>
					<div class="mc-options">
						<?php foreach ($card['options'] as $oi => $option) : ?>
							<button type="button" class="mc-opt" data-correct="<?php echo ((int) $card['answer'] === $oi) ? '1' : '0'; ?>" onclick="mcCheckAnswer(this)">
								<?php echo $this->escape($option); ?>
							</button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>

	<div class="mc-nav">
		<button type="button" class="mc-nav-btn" id="mc_prev_btn" onclick="mcNav(-1)" disabled>&larr; Previous</button>
		<button type="button" class="mc-nav-btn" id="mc_next_btn" onclick="mcNav(1)">Next &rarr;</button>
	</div>
</div>

<script type="text/javascript">
	(function () {
		var deck  = document.getElementById('mc_deck');
		var cards = deck ? deck.querySelectorAll('.mc-card') : [];
		var total = cards.length;
		var idx   = 0;

		if (!total)
		{
			return;
		}

		var viewedPinged = false;

		function pingViewedIfLastCard() {
			if (viewedPinged || idx !== total - 1)
			{
				return;
			}

			var courseId  = deck.getAttribute('data-mc-course-id');
			var lessonId  = deck.getAttribute('data-mc-lesson-id');
			var trackUrl  = deck.getAttribute('data-mc-track-url');

			if (!courseId || !lessonId || !trackUrl)
			{
				return;
			}

			viewedPinged = true;

			var body = new URLSearchParams();
			body.set('course_id', courseId);
			body.set('lesson_id', lessonId);

			fetch(trackUrl, { method: 'POST', body: body, credentials: 'same-origin' }).catch(function () {
				// Best-effort tracking ping - a failed request just means this attempt isn't
				// recorded; nothing for the learner to see or retry.
			});
		}

		function render() {
			cards.forEach(function (card, i) {
				card.style.display = (i === idx) ? '' : 'none';
			});

			document.getElementById('mc_progress_fill').style.width = Math.round(((idx + 1) / total) * 100) + '%';
			document.getElementById('mc_progress_label').textContent = (idx + 1) + ' / ' + total;
			document.getElementById('mc_prev_btn').disabled = (idx === 0);
			document.getElementById('mc_next_btn').disabled = (idx === total - 1);
			pingViewedIfLastCard();
		}

		window.mcNav = function (dir) {
			idx = Math.max(0, Math.min(total - 1, idx + dir));
			render();
		};

		window.mcCheckAnswer = function (btn) {
			var group = btn.parentNode;

			if (group.classList.contains('answered'))
			{
				return;
			}

			group.classList.add('answered');

			Array.prototype.forEach.call(group.querySelectorAll('.mc-opt'), function (opt) {
				opt.disabled = true;

				if (opt.getAttribute('data-correct') === '1')
				{
					opt.classList.add('mc-correct');
				}
				else if (opt === btn)
				{
					opt.classList.add('mc-wrong');
				}
			});
		};

		render();
	})();
</script>
