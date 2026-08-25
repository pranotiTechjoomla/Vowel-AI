<?php
/**
 * @package     Shika
 * @subpackage  com_tjlms
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 *
 * AI Podcast card. Pulls the real generated Podcast lesson's audio, Show Notes and Assets for
 * this course (via TjlmsModelAilesson::getFrontendPodcastForCourse()) into the existing card -
 * icon/eyebrow/title/meta/audio bar markup is untouched. Falls back to a placeholder note in
 * each tab for courses that don't have a Podcast lesson generated yet.
 */

// No direct access.
defined('_JEXEC') or die;

require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/models/ailesson.php';

$course        = $this->item;
$aiLessonModel = new TjlmsModelAilesson;
$podcastData   = $aiLessonModel->getFrontendPodcastForCourse($course->id);

$audioUrl  = !empty($podcastData['audio_url']) ? $podcastData['audio_url'] : '';
$showNotes = !empty($podcastData['show_notes']) ? $podcastData['show_notes'] : array();
$assets    = !empty($podcastData['assets']) ? $podcastData['assets'] : array();
?>
<div class="vowelai-card">
	<div class="vowelai-card__icon"><i class="fa fa-microphone" aria-hidden="true"></i></div>
	<div class="vowelai-card__eyebrow">AI-Generated Audio Brief</div>
	<h3 class="vowelai-card__title"><?php echo $this->escape($course->title); ?> &mdash; Deep Dive</h3>
	<div class="vowelai-card__meta">Two-host conversation &middot; 12 min 40 sec &middot; English</div>

	<div class="vowelai-audio">
		<button type="button" class="vowelai-audio__play" <?php echo $audioUrl === '' ? 'disabled' : ''; ?>>
			<i class="fa fa-play" aria-hidden="true"></i>
		</button>
		<div class="vowelai-audio__track">
			<div class="vowelai-audio__progress" style="width: 0%;"></div>
		</div>
		<span class="vowelai-audio__time">00:00 / 00:00</span>
	</div>

	<?php if ($audioUrl !== '') : ?>
		<audio class="vowelai-audio__el" style="display:none;" src="<?php echo htmlspecialchars($audioUrl, ENT_QUOTES, 'UTF-8'); ?>"></audio>
	<?php endif; ?>

	<div class="vowelai-podcast-tabs" data-vowelai-tabgroup>
		<div class="vowelai-podcast-tabs__bar" role="tablist">
			<button type="button" class="vowelai-podcast-tabs__btn is-active" data-tab-target="vowelai-podcast-panel-notes" role="tab" aria-selected="true">
				<i class="fa fa-clipboard" aria-hidden="true"></i> Show Notes
			</button>
			<button type="button" class="vowelai-podcast-tabs__btn" data-tab-target="vowelai-podcast-panel-assets" role="tab" aria-selected="false">
				<i class="fa fa-folder-o" aria-hidden="true"></i> Assets (<?php echo count($assets); ?>)
			</button>
		</div>

		<div class="vowelai-podcast-tabs__panels">
			<div id="vowelai-podcast-panel-notes" data-tab-panel class="vowelai-podcast-tabs__panel is-active">
				<?php if (!empty($showNotes)) : ?>
					<p class="vowelai-podcast-tabs__intro">Follow along with the episode using the asset references below.</p>
					<?php foreach ($showNotes as $note) : ?>
						<div class="vowelai-podcast-note">
							<div class="vowelai-podcast-note__title"><?php echo $this->escape($note['title'] ?? ''); ?></div>
							<div class="vowelai-podcast-note__body"><?php echo $this->escape($note['body'] ?? ''); ?></div>
						</div>
					<?php endforeach; ?>
				<?php else : ?>
					<p class="vowelai-placeholder-note">Show notes will appear here once generated for this course.</p>
				<?php endif; ?>
			</div>

			<div id="vowelai-podcast-panel-assets" data-tab-panel class="vowelai-podcast-tabs__panel">
				<?php if (!empty($assets)) : ?>
					<?php foreach ($assets as $asset) : ?>
						<div class="vowelai-podcast-asset">
							<div class="vowelai-podcast-asset__header">
								<span class="vowelai-podcast-asset__title"><?php echo $this->escape($asset['title'] ?? ''); ?></span>
								<span class="vowelai-podcast-asset__badge"><?php echo $this->escape($asset['badge'] ?? 'Visual'); ?></span>
							</div>
							<?php echo $asset['html'] ?? ''; ?>
						</div>
					<?php endforeach; ?>
				<?php else : ?>
					<p class="vowelai-placeholder-note">Visual assets will appear here once generated for this course.</p>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>
