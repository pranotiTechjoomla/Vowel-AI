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

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/models/aiknowledgeartefact.php';
$kaModel = new TjlmsModelAiknowledgeartefact;
$kaItems = $kaModel->getItemsForCourse($this->course_id);

$processedKaCount = 0;

foreach ($kaItems as $kaItem)
{
	if ($kaItem->status === 'processed')
	{
		$processedKaCount++;
	}
}

require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/models/ailesson.php';
$aiLessonModel = new TjlmsModelAilesson;
$aiLessonItems = $aiLessonModel->getItemsForCourse($this->course_id);

require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/models/completionrules.php';
$crModel = new TjlmsModelCompletionrules;

foreach ($aiLessonItems as $lessonItem)
{
	$lessonItem->rule_group = $crModel->getGroupForLesson($lessonItem->id);
}

$aiLessonTypeLabels = array(
	'tldr_text'     => Text::_('COM_TJLMS_AILESSON_TLDR_TEXT_LABEL'),
	'tldr_audio'    => Text::_('COM_TJLMS_AILESSON_TLDR_AUDIO_LABEL'),
	'podcast'       => Text::_('COM_TJLMS_AILESSON_PODCAST_LABEL'),
	'readyreckoner' => Text::_('COM_TJLMS_AI_LESSON_READY_RECKONER'),
	'glossary'      => Text::_('COM_TJLMS_AI_LESSON_GLOSSARY'),
	'simsummative'  => Text::_('COM_TJLMS_AI_LESSON_SIM_SUMMATIVE'),
	'simformative'  => Text::_('COM_TJLMS_AI_LESSON_SIM_FORMATIVE'),
	'microlearning' => Text::_('COM_TJLMS_AI_LESSON_MICROLEARNING'),
	'nanolearning'  => Text::_('COM_TJLMS_AI_LESSON_NANOLEARNING'),
);
?>

<style>
	.ai-lessons-panel { padding: 10px 2px 4px; }
	.ai-lessons-empty {
		text-align: center;
		padding: 40px 20px;
		color: #8a92a3;
	}
	.ai-add-lesson-btn { margin-top: 14px; margin-bottom: 20px; }
	.ai-lessons-table-wrap {
		background: #fff;
		border: 1px solid #e3e6ec;
		border-radius: 10px;
		overflow: hidden;
	}
	.ai-lessons-table-wrap table { margin-bottom: 0; }
	.ai-lessons-table-wrap thead th {
		background: #f7f8fb;
		font-size: 11px;
		text-transform: uppercase;
		letter-spacing: .04em;
		color: #6b7280;
		border-bottom: 1px solid #e3e6ec;
		font-weight: 600;
	}
	.ai-lessons-table-wrap td, .ai-lessons-table-wrap th { padding: 13px 18px; vertical-align: middle; }
</style>

<div class="ai-lessons-panel">
	<?php if (!$processedKaCount) : ?>
		<div class="alert alert-info">
			<?php echo Text::_('COM_TJLMS_AI_LESSON_NO_KA_MSG'); ?>
		</div>
	<?php endif; ?>

	<div class="ai-add-lesson-btn">
		<button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#aiLessonTypeModal" <?php echo !$processedKaCount ? 'disabled' : ''; ?>>
			<?php echo Text::_('COM_TJLMS_ADD_AI_LESSON'); ?>
		</button>
	</div>

	<?php if (empty($aiLessonItems)) : ?>
		<div class="ai-lessons-empty">
			<p><?php echo Text::_('COM_TJLMS_AI_LESSON_EMPTY_MSG'); ?></p>
		</div>
	<?php else : ?>
		<div class="ai-lessons-table-wrap">
			<table class="table table-hover align-middle">
				<thead>
					<tr>
						<th><?php echo Text::_('COM_TJLMS_KA_TITLE'); ?></th>
						<th><?php echo Text::_('COM_TJLMS_AILESSON_TYPE'); ?></th>
						<th><?php echo Text::_('COM_TJLMS_AILESSON_RULE_COLUMN'); ?></th>
						<th><?php echo Text::_('COM_TJLMS_KA_CREATED_ON'); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($aiLessonItems as $lessonItem) : ?>
						<tr>
							<td><?php echo htmlspecialchars($lessonItem->title); ?></td>
							<td><?php echo htmlspecialchars($aiLessonTypeLabels[$lessonItem->ai_lesson_type] ?? $lessonItem->ai_lesson_type); ?></td>
							<td>
								<?php if (empty($lessonItem->rule_group)) : ?>
									<span class="badge bg-secondary"><?php echo Text::_('COM_TJLMS_AILESSON_RULE_BADGE_EXCLUDE'); ?></span>
								<?php elseif ($lessonItem->rule_group->group_type === 'all') : ?>
									<span class="badge bg-danger"><?php echo Text::_('COM_TJLMS_AILESSON_RULE_BADGE_MANDATORY'); ?></span>
								<?php else :
									$otherTitles = array();

									foreach ($lessonItem->rule_group->lessons as $sibling)
									{
										if ((int) $sibling->id !== (int) $lessonItem->id)
										{
											$otherTitles[] = $sibling->title;
										}
									}
									?>
									<span class="badge bg-primary"><?php echo htmlspecialchars(Text::sprintf('COM_TJLMS_AILESSON_RULE_BADGE_ANY', implode(', ', $otherTitles))); ?></span>
								<?php endif; ?>
							</td>
							<td>
								<?php if (!empty($lessonItem->ai_created_on)) : ?>
									<?php echo HTMLHelper::_('date', $lessonItem->ai_created_on, Text::_('DATE_FORMAT_LC4')); ?>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>

</div>

<?php
echo HTMLHelper::_(
	'bootstrap.renderModal',
	'aiLessonTypeModal',
	array(
		'title' => Text::_('COM_TJLMS_PICK_AI_LESSONTYPE'),
	),
	$this->loadTemplate('ailessontypesmodal')
);
?>
