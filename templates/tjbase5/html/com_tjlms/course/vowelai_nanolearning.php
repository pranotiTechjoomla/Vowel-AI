<?php
/**
 * @package     Shika
 * @subpackage  com_tjlms
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Nano Learning card: a scrollable list of standalone, chat-sized "learning titbits" (one idea per
 * tip - day/emoji/tip/why it matters/think about it), populated from the real generated Nano
 * Learning lesson for this course (via TjlmsModelAilesson::getFrontendNanoLearningForCourse()).
 * Falls back to sample tips in the same shape when no Nano Learning lesson has been generated yet.
 * Uses the shared .vowelai-card header (yellow top border/icon), same as the other AI-lesson cards.
 *
 * There is no real chat-delivery (Slack/Teams) integration in this codebase, so unlike the
 * eq_iq_selling_course.html reference design, tips are not shown with a fabricated "sent/pending"
 * status - only the content the AI actually generated.
 */

// No direct access.
defined('_JEXEC') or die;

require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/models/ailesson.php';

$course        = $this->item;
$aiLessonModel = new TjlmsModelAilesson;
$nanoData      = $aiLessonModel->getFrontendNanoLearningForCourse($course->id);
$tips          = $nanoData['tips'];

if (empty($tips))
{
	$tips = array(
		array('day' => 1, 'emoji' => '💡', 'tip' => 'A quick, standalone idea from this course will appear here.', 'why_it_matters' => 'One key takeaway, sized for a busy day.', 'think_about_it' => 'How could you apply this today?'),
		array('day' => 2, 'emoji' => '🎯', 'tip' => 'Each tip is self-contained - no need to have seen the others first.', 'why_it_matters' => 'You can dip in on any day and still get value.', 'think_about_it' => 'Which of these ideas is most relevant to you right now?'),
	);
}

$totalTips = count($tips);
?>
<div class="vowelai-card">
	<div class="vowelai-card__icon"><i class="fa fa-paper-plane-o" aria-hidden="true"></i></div>
	<div class="vowelai-card__eyebrow">Nano Learning</div>
	<h3 class="vowelai-card__title"><?php echo $this->escape($course->title); ?> &mdash; Daily takeaways</h3>
	<div class="vowelai-card__meta"><?php echo $totalTips; ?> tips &middot; one idea at a time</div>

	<div class="nl-list">
		<?php foreach ($tips as $tip) : ?>
			<div class="nl-item">
				<div class="nl-item-day">Day <?php echo (int) $tip['day']; ?></div>
				<div class="nl-item-tip"><span class="nl-item-emoji"><?php echo $this->escape($tip['emoji']); ?></span> <?php echo $this->escape($tip['tip']); ?></div>
				<?php if (!empty($tip['why_it_matters'])) : ?>
					<div class="nl-item-why"><?php echo $this->escape($tip['why_it_matters']); ?></div>
				<?php endif; ?>
				<?php if (!empty($tip['think_about_it'])) : ?>
					<div class="nl-item-think"><?php echo $this->escape($tip['think_about_it']); ?></div>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>
</div>
