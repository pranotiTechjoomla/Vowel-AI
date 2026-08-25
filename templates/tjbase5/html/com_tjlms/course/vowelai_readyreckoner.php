<?php
/**
 * @package     Shika
 * @subpackage  com_tjlms
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Ready Reckoner card. Matches the "reckoner-wrap" reference design's checklist / if-then / steps
 * / FAQ / phase-pill widgets, populated from the real generated Ready Reckoner lesson for this
 * course (via TjlmsModelAilesson::getFrontendReadyReckonerForCourse()). Falls back to sample
 * sections in the same shapes when no Ready Reckoner lesson has been generated yet.
 *
 * Two widget shapes exist beyond the reference (which happens to only need checklist/if-then/
 * steps/FAQ for its particular content): 'info' (a checklist row with no checkbox, for background/
 * definitions/results material that isn't a task to tick off) and 'dodont' (a checklist row with a
 * green check / red cross icon instead of a checkbox, only ever coloured when the source content
 * clearly separates its Do's from its Don'ts - see parseDodontItems() in helpers/ailesson.php).
 */

// No direct access.
defined('_JEXEC') or die;

require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/models/ailesson.php';

/**
 * Which of the if-then reference design's three colour classes (g/y/r) a rule should use. There's
 * no reliable way to know a rule's real severity from arbitrary AI-generated text, so this only
 * ever reaches for 'r' when the condition/action text itself contains a clear warning signal
 * (a stalled deal, silence, an explicit "don't") - everything else defaults to the calm/positive
 * 'g' rather than guessing at an amber "caution" middle ground.
 *
 * @param   string  $condition
 * @param   string  $action
 *
 * @return  string  'g'|'r'
 *
 * @since  5.0.6
 */
if (!function_exists('vowelaiIfThenTone'))
{
	function vowelaiIfThenTone($condition, $action)
	{
		$text = strtolower($condition . ' ' . $action);

		$warningWords = array(
			'stall', 'ghost', 'no response', 'gone quiet', 'quiet', "don't", 'avoid', 'mistake',
			'risk', 'fail', 'losing', 'lost', 'never', 'wrong',
		);

		foreach ($warningWords as $word)
		{
			if (strpos($text, $word) !== false)
			{
				return 'r';
			}
		}

		return 'g';
	}
}

$course        = $this->item;
$aiLessonModel = new TjlmsModelAilesson;
$reckonerData  = $aiLessonModel->getFrontendReadyReckonerForCourse($course->id);
$sections      = $reckonerData['sections'];
$cover         = !empty($reckonerData['cover']) ? $reckonerData['cover'] : array();

if (empty($sections))
{
	$sections = array(
		array(
			'type'  => 'checklist',
			'title' => 'Checklist: Getting Started',
			'intro' => 'Run through this before your first session:',
			'items' => array(
				array('lead' => 'Review the course overview', 'text' => 'Read the course description and learning outcomes.', 'note' => ''),
				array('lead' => 'Check prerequisites', 'text' => 'Confirm you have completed any required prior courses.', 'note' => ''),
			),
		),
		array(
			'type'  => 'info',
			'title' => 'About This Course',
			'intro' => '',
			'items' => array(
				array('lead' => '', 'text' => 'A quick-reference summary of the key background this course covers.', 'note' => ''),
			),
		),
		array(
			'type' => 'if_then',
			'title' => 'If-Then: Common Situations',
			'rows' => array(
				array('condition' => 'You get stuck on a topic', 'action' => 'Revisit the TL;DR summary, or ask in the course discussion.'),
			),
		),
		array(
			'type'  => 'steps',
			'title' => 'Steps: Applying What You Learn',
			'intro' => 'Follow this sequence on the job:',
			'items' => array(
				array('lead' => 'Plan', 'text' => 'Identify what you want to apply from this course.', 'note' => ''),
				array('lead' => 'Act', 'text' => 'Apply it to a real task.', 'note' => ''),
			),
		),
		array(
			'type'  => 'dodont',
			'title' => "Common Mistakes & Do's / Don'ts",
			'intro' => '',
			'items' => array(
				array('kind' => 'do', 'lead' => '', 'text' => 'Follow the structured, role-based path.', 'note' => ''),
				array('kind' => 'dont', 'lead' => '', 'text' => 'Skip the prerequisites and jump ahead.', 'note' => ''),
			),
		),
		array(
			'type' => 'faq',
			'title' => 'Troubleshooting FAQs',
			'items' => array(
				array('question' => 'Where can I find the full course again?', 'answer' => 'Use the Structured Courses tab above.'),
			),
		),
	);
}
?>
<div class="reckoner-wrap">
	<div class="rec-intro">
		<?php if (!empty($cover['title']) || !empty($cover['intro'])) : ?>
			<strong><?php echo $this->escape(!empty($cover['title']) ? $cover['title'] : ($course->title . ' — Ready Reckoner')); ?></strong>
			<?php if (!empty($cover['intro'])) : ?> &mdash; <?php echo $this->escape($cover['intro']); ?><?php endif; ?>
		<?php else : ?>
			<strong><?php echo $this->escape($course->title); ?> &mdash; Ready Reckoner</strong> &mdash; your on-the-job quick-reference guide: checklists, rules, and steps drawn from this course.
		<?php endif; ?>

		<?php if (!empty($cover['calloutText'])) : ?>
			<div class="rec-callout">
				&#9888;&#65039;
				<?php if (!empty($cover['calloutLead'])) : ?><strong><?php echo $this->escape($cover['calloutLead']); ?>:</strong><?php endif; ?>
				<?php echo $this->escape($cover['calloutText']); ?>
			</div>
		<?php endif; ?>
	</div>

	<?php foreach ($sections as $section) : ?>
		<div class="rec-sec">
			<div class="rec-sec-hd"><?php echo $this->escape($section['title']); ?></div>

			<?php if (!empty($section['intro'])) : ?>
				<p class="rec-sec-intro"><?php echo $this->escape($section['intro']); ?></p>
			<?php endif; ?>

			<?php if (!empty($section['formula'])) : ?>
				<div class="rec-formula"><?php echo $this->escape($section['formula']); ?></div>
			<?php endif; ?>

			<?php if ($section['type'] === 'if_then') : ?>
				<div class="ifthen-list">
					<?php foreach ($section['rows'] as $row) : ?>
						<div class="it <?php echo vowelaiIfThenTone($row['condition'], $row['action']); ?>">
							<?php if (!empty($row['condition'])) : ?><div class="it-hd"><?php echo $this->escape($row['condition']); ?></div><?php endif; ?>
							<div class="it-body"><?php echo $this->escape($row['action']); ?></div>
						</div>
					<?php endforeach; ?>
				</div>

			<?php elseif ($section['type'] === 'faq') : ?>
				<div class="faq-list">
					<?php foreach ($section['items'] as $item) : ?>
						<div class="faq" onclick="this.classList.toggle('open')">
							<div class="faq-q"><?php echo $this->escape($item['question']); ?> <span class="chev">&#9662;</span></div>
							<div class="faq-a"><?php echo $this->escape($item['answer']); ?></div>
						</div>
					<?php endforeach; ?>
				</div>

			<?php elseif (in_array($section['type'], array('steps', 'calculation', 'framework'), true)) : ?>
				<?php if ($section['type'] === 'framework' && count($section['items']) > 1) : ?>
					<div class="phase-row">
						<?php foreach ($section['items'] as $i => $item) :
							$pillLabel = $item['lead'] !== '' ? $item['lead'] : ucfirst(strtok($item['text'], ' '));
							$pillClass = 'pp' . (($i % 5) + 1);
						?>
							<span class="phase-pill <?php echo $pillClass; ?>"><?php echo ($i + 1); ?> &middot; <?php echo $this->escape($pillLabel); ?></span>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
				<div class="step-list">
					<?php foreach ($section['items'] as $i => $item) : ?>
						<div class="step-row">
							<div class="step-left">
								<div class="step-num"><?php echo $i + 1; ?></div>
								<div class="step-line"></div>
							</div>
							<div class="step-content">
								<?php if (!empty($item['lead'])) : ?>
									<div class="step-name"><?php echo $this->escape($item['lead']); ?></div>
								<?php endif; ?>
								<div class="step-body"><?php echo $this->escape($item['text']); ?></div>
								<?php if (!empty($item['note'])) : ?>
									<div class="step-formula"><?php echo $this->escape($item['note']); ?></div>
								<?php endif; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>

			<?php elseif ($section['type'] === 'dodont') : ?>
				<div class="cl-list">
					<?php foreach ($section['items'] as $item) : ?>
						<div class="cl-row">
							<div class="cl-icon cl-icon--<?php echo $this->escape($item['kind']); ?>">
								<?php if ($item['kind'] === 'do') : ?>&#10003;<?php elseif ($item['kind'] === 'dont') : ?>&#10005;<?php else : ?>&bull;<?php endif; ?>
							</div>
							<div class="cl-text">
								<?php if (!empty($item['lead'])) : ?><strong><?php echo $this->escape($item['lead']); ?>:</strong> <?php endif; ?>
								<?php echo $this->escape($item['text']); ?>
								<?php if (!empty($item['note'])) : ?><div class="cl-note"><?php echo $this->escape($item['note']); ?></div><?php endif; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>

			<?php elseif ($section['type'] === 'checklist') : ?>
				<div class="cl-list">
					<?php foreach ($section['items'] as $item) : ?>
						<div class="cl-row">
							<div class="cl-box" onclick="this.classList.toggle('on')"></div>
							<div class="cl-text">
								<?php if (!empty($item['lead'])) : ?><strong><?php echo $this->escape($item['lead']); ?>:</strong> <?php endif; ?>
								<?php echo $this->escape($item['text']); ?>
								<?php if (!empty($item['note'])) : ?><div class="cl-note"><?php echo $this->escape($item['note']); ?></div><?php endif; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>

			<?php else : ?>
				<div class="cl-list">
					<?php foreach ($section['items'] as $item) : ?>
						<div class="cl-row">
							<div class="cl-text">
								<?php if (!empty($item['lead'])) : ?><strong><?php echo $this->escape($item['lead']); ?>:</strong> <?php endif; ?>
								<?php echo $this->escape($item['text']); ?>
								<?php if (!empty($item['note'])) : ?><div class="cl-note"><?php echo $this->escape($item['note']); ?></div><?php endif; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>
</div>
