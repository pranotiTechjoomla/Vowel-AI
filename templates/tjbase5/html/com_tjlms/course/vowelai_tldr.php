<?php
/**
 * @package     Shika
 * @subpackage  com_tjlms
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 *
 * TL;DR summary card. Pulls the real generated TL;DR Text/Audio lesson content for this course
 * (via TjlmsModelAilesson::getFrontendTldrForCourse()) into the same layout/markup this card has
 * always had - columns/header untouched, just backed by real data when it exists. Falls back to
 * the original sample copy for courses that don't have a TL;DR lesson generated yet.
 */

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;

require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/models/ailesson.php';

$course        = $this->item;
$aiLessonModel = new TjlmsModelAilesson;
$tldrData      = $aiLessonModel->getFrontendTldrForCourse($course->id);
$sections      = $tldrData['text'];

$whatCol = !empty($sections['what_is_this_about'])
	? $sections['what_is_this_about']
	: (!empty($course->short_desc) ? $course->short_desc : 'A short, AI-generated overview of what this course covers will appear here once a TL;DR Knowledge Artefact has been generated for it.');

$whyCol = !empty($sections['why_important'])
	? $sections['why_important']
	: 'Sample copy — the AI-generated explanation of why this topic matters will appear here.';

$doItems = !empty($sections['what_youll_do'])
	? $sections['what_youll_do']
	: array('Sample outcome one', 'Sample outcome two', 'Sample outcome three');

$audioUrl = !empty($tldrData['audio_url']) ? $tldrData['audio_url'] : '';
?>
<div class="vowelai-tldr">
	<?php /* 2026-08-05: header (label + play) pulled into its own row with a bottom divider,
	        matching the "Course Library" reference design, instead of the play button being
	        absolutely positioned over the columns. See vowelai-course.css "TL;DR card" section
	        for the matching style changes (dated the same). */ ?>
	<div class="vowelai-tldr__header">
		<div class="vowelai-tldr__label">
			<i class="fa fa-star" aria-hidden="true"></i>
			<span>TL;DR SUMMARY</span>
		</div>

		<button type="button" class="vowelai-tldr__play" title="Play audio summary" <?php echo $audioUrl === '' ? 'disabled' : ''; ?>>
			<i class="fa fa-play" aria-hidden="true"></i>
		</button>

		<?php if ($audioUrl !== '') : ?>
			<audio class="vowelai-tldr__audio" style="display:none;" src="<?php echo htmlspecialchars($audioUrl, ENT_QUOTES, 'UTF-8'); ?>"></audio>
		<?php endif; ?>
	</div>

	<div class="vowelai-tldr__cols">
		<div class="vowelai-tldr__col">
			<h4>What is this about?</h4>
			<p><?php echo $this->escape($whatCol); ?></p>
			<button type="button" class="vowelai-tldr__toggle" data-tldr-toggle>Read more</button>
		</div>

		<div class="vowelai-tldr__col">
			<h4>Why is this important?</h4>
			<p><?php echo $this->escape($whyCol); ?></p>
			<button type="button" class="vowelai-tldr__toggle" data-tldr-toggle>Read more</button>
		</div>

		<div class="vowelai-tldr__col">
			<h4>What you'll be able to do</h4>
			<ul class="vowelai-tldr__list">
				<?php foreach ($doItems as $doItem) : ?>
					<li><i class="fa fa-check" aria-hidden="true"></i><span><?php echo $this->escape($doItem); ?></span></li>
				<?php endforeach; ?>
			</ul>
			<?php if (count($doItems) > 2) : ?>
				<button type="button" class="vowelai-tldr__toggle" data-tldr-toggle>Read more</button>
			<?php endif; ?>
		</div>
	</div>
</div>
