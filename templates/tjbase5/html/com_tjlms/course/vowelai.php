<?php
/**
 * @package     Shika
 * @subpackage  com_tjlms
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\HTML\HTMLHelper;

HTMLHelper::_('bootstrap.tooltip');
HTMLHelper::_('bootstrap.renderModal', 'a.tjmodal');
HTMLHelper::_('jquery.token');

$document = Factory::getDocument();
$document->addStyleSheet(Uri::root(true) . '/templates/tjbase5/assets/custom/css/vowelai-course.css');
$document->addScript(Uri::root(true) . '/templates/tjbase5/assets/custom/js/vowelai-course.js');

$course = $this->item;

/*
 * AI lesson tabs shown alongside the existing structured lesson list. There is no AI generation
 * backend yet (Epic A-C of the Clicktech AI PRD/TDD), so every partial other than "structured"
 * renders static placeholder content until that pipeline exists.
 */
$aiTabs = array(
	'structured'    => array('label' => 'Structured Courses',   'icon' => 'fa-list-alt',       'partial' => 'structured'),
	'podcast'       => array('label' => 'AI Podcast',            'icon' => 'fa-microphone',      'partial' => 'podcast'),
	'readyreckoner' => array('label' => 'Ready Reckoner',        'icon' => 'fa-book',            'partial' => 'readyreckoner'),
	'simsummative'  => array('label' => 'Summative Simulation',  'icon' => 'fa-star',            'partial' => 'simsummative'),
	'simformative'  => array('label' => 'Formative Simulation',  'icon' => 'fa-comments-o',      'partial' => 'simformative'),
	'microlearning' => array('label' => 'Micro Learning',        'icon' => 'fa-flash',           'partial' => 'microlearning'),
	'glossary'      => array('label' => 'Glossary',              'icon' => 'fa-sort-alpha-asc',  'partial' => 'glossary'),
	'nanolearning'  => array('label' => 'Nano Learning',         'icon' => 'fa-paper-plane-o',   'partial' => 'nanolearning'),
);
?>
<div itemscope itemtype="https://schema.org/Course">
	<div class="vowelai-course-detail tjBs3">
		<div id="com_tjlms_course_content" class="com_tjlms_content com_tjlms_course_content">
			<div class="container">

				<?php echo $this->loadTemplate('header'); ?>

				<div class="vowelai-tabs" data-vowelai-tabgroup>
					<div class="vowelai-tabs__bar" role="tablist">
						<?php $first = true; ?>
						<?php foreach ($aiTabs as $key => $tab) : ?>
							<button type="button"
								class="vowelai-tabs__btn<?php echo $first ? ' is-active' : ''; ?>"
								data-tab-target="vowelai-panel-<?php echo $key; ?>"
								role="tab"
								aria-selected="<?php echo $first ? 'true' : 'false'; ?>">
								<span class="vowelai-tabs__btn-icon"><i class="fa <?php echo $tab['icon']; ?>" aria-hidden="true"></i></span>
								<span><?php echo $this->escape($tab['label']); ?></span>
							</button>
							<?php $first = false; ?>
						<?php endforeach; ?>
					</div>

					<div class="vowelai-tabs__panels">
						<?php $first = true; ?>
						<?php foreach ($aiTabs as $key => $tab) : ?>
							<div id="vowelai-panel-<?php echo $key; ?>" data-tab-panel class="vowelai-tabs__panel<?php echo $first ? ' is-active' : ''; ?>">
								<?php echo $this->loadTemplate($tab['partial']); ?>
							</div>
							<?php $first = false; ?>
						<?php endforeach; ?>
					</div>
				</div>

			</div>
		</div>
	</div>
</div>
