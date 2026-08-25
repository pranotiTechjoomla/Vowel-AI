<?php
/**
 * @package     Shika
 * @subpackage  com_tjlms
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Glossary card: a searchable, collapsible list of plain-English term definitions, populated from
 * the real generated Glossary lesson for this course (via
 * TjlmsModelAilesson::getFrontendGlossaryForCourse()). Falls back to sample terms in the same
 * shape when no Glossary lesson has been generated yet. Uses the shared .vowelai-card header
 * (yellow top border/icon) like the other AI-lesson cards (Micro/Nano Learning, etc.), not a
 * bespoke header design.
 */

// No direct access.
defined('_JEXEC') or die;

require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/models/ailesson.php';

$course        = $this->item;
$aiLessonModel = new TjlmsModelAilesson;
$glossaryData  = $aiLessonModel->getFrontendGlossaryForCourse($course->id);
$terms         = $glossaryData['terms'];

if (empty($terms))
{
	$terms = array(
		array('term' => 'Knowledge Artefact', 'definition' => 'The normalized, reusable source material an AI lesson is generated from.'),
		array('term' => 'Learning Objective', 'definition' => 'What a learner should be able to do after completing a lesson.'),
		array('term' => 'Formative Assessment', 'definition' => 'A practice check that gives feedback without contributing to a final score.'),
		array('term' => 'Summative Assessment', 'definition' => "A graded check that contributes to a learner's final outcome."),
		array('term' => 'Micro-credential', 'definition' => 'A small, focused recognition of a specific skill or topic.'),
		array('term' => 'Cohort', 'definition' => 'A group of learners progressing through a course together.'),
	);
}
?>
<div class="vowelai-card">
	<div class="vowelai-card__icon"><i class="fa fa-sort-alpha-asc" aria-hidden="true"></i></div>
	<div class="vowelai-card__eyebrow">Glossary</div>
	<h3 class="vowelai-card__title">Plain-English Jargon Buster</h3>
	<div class="vowelai-card__meta"><?php echo count($terms); ?> terms &middot; <?php echo $this->escape($course->title); ?></div>

	<div class="gloss-search-wrap">
		<input type="text" class="gloss-search" id="gloss_search_input" placeholder="Search a term..." />
	</div>

	<div class="gloss-list" id="gloss_list">
		<?php foreach ($terms as $item) : ?>
			<div class="gloss-row" data-term="<?php echo $this->escape(strtolower($item['term'])); ?>" onclick="this.classList.toggle('open')">
				<div class="gloss-row-hd">
					<span><?php echo $this->escape($item['term']); ?></span>
					<span class="gloss-chev">&#9662;</span>
				</div>
				<div class="gloss-row-def"><?php echo $this->escape($item['definition']); ?></div>
			</div>
		<?php endforeach; ?>
		<div class="gloss-empty" id="gloss_empty" style="display:none;">No terms match your search.</div>
	</div>
</div>

<script type="text/javascript">
	(function () {
		var input = document.getElementById('gloss_search_input');
		var list  = document.getElementById('gloss_list');
		var empty = document.getElementById('gloss_empty');

		if (!input || !list)
		{
			return;
		}

		input.addEventListener('input', function () {
			var q       = input.value.trim().toLowerCase();
			var rows    = list.querySelectorAll('.gloss-row');
			var visible = 0;

			rows.forEach(function (row) {
				var match = q === '' || row.getAttribute('data-term').indexOf(q) !== -1;
				row.style.display = match ? '' : 'none';
				visible += match ? 1 : 0;
			});

			if (empty)
			{
				empty.style.display = visible === 0 ? '' : 'none';
			}
		});
	})();
</script>
