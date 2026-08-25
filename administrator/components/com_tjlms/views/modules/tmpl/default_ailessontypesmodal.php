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

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;

// The AI lesson formats from the TDD (Module 2 / Modules 3-10). TL;DR, Podcast, Ready Reckoner,
// Glossary, and the two Simulation types are wired up; the rest stay "coming soon" placeholders.
$aiLessonTypes = array(
	'tldr'          => 'COM_TJLMS_AI_LESSON_TLDR',
	'podcast'       => 'COM_TJLMS_AI_LESSON_PODCAST',
	'readyreckoner' => 'COM_TJLMS_AI_LESSON_READY_RECKONER',
	'simsummative'  => 'COM_TJLMS_AI_LESSON_SIM_SUMMATIVE',
	'simformative'  => 'COM_TJLMS_AI_LESSON_SIM_FORMATIVE',
	'microlearning' => 'COM_TJLMS_AI_LESSON_MICROLEARNING',
	'nanolearning'  => 'COM_TJLMS_AI_LESSON_NANOLEARNING',
	'glossary'      => 'COM_TJLMS_AI_LESSON_GLOSSARY',
);

$dbo   = Factory::getDbo();
$query = $dbo->getQuery(true);
$query->select($dbo->quoteName(array('id', 'title')))
	->from($dbo->quoteName('#__tjlms_ai_knowledge_artefact'))
	->where($dbo->quoteName('course_id') . ' = ' . (int) $this->course_id)
	->where($dbo->quoteName('status') . ' = ' . $dbo->quote('processed'))
	->order($dbo->quoteName('id') . ' DESC');
$dbo->setQuery($query);
$processedKaItems = $dbo->loadObjectList();

require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/models/completionrules.php';
$crModel        = new TjlmsModelCompletionrules;
$crCourseLessons = $crModel->getCourseLessons($this->course_id);
?>

<style>
	.ai-lesson-type-grid {
		display: grid;
		grid-template-columns: repeat(4, 1fr);
		gap: 10px;
		margin-bottom: 20px;
	}
	.ai-lesson-type-tile {
		border: 1px solid #e3e6ec;
		border-radius: 8px;
		padding: 16px 8px;
		text-align: center;
		cursor: pointer;
		font-size: 13px;
		font-weight: 500;
		color: #333;
		background: #fff;
		transition: border-color .15s, background-color .15s, color .15s;
	}
	.ai-lesson-type-tile:hover { border-color: #8ab4f8; }
	.ai-lesson-type-tile.selected { border-color: #1a56db; background: #eaf1fd; color: #1a56db; }
	#ai_lesson_create_msg, #ai_tldr_generate_msg, #ai_podcast_generate_msg, #ai_tldr_confirm_msg { font-size: 13px; margin-inline-start: 10px; }
	.ai-lesson-multiselect { width: 100%; min-height: 120px; }
	#ai_tldr_preview_html { border: 1px solid #e3e6ec; border-radius: 8px; padding: 10px; max-height: 320px; overflow: auto; cursor: text; }
	#ai_tldr_preview_html:focus { outline: 2px dashed #1a56db; outline-offset: 2px; }
</style>

<div id="ai_lesson_step_pick">
	<div class="ai-lesson-type-grid">
		<?php foreach ($aiLessonTypes as $typeKey => $typeLabelKey) : ?>
			<div class="ai-lesson-type-tile" data-type="<?php echo $typeKey; ?>"><?php echo Text::_($typeLabelKey); ?></div>
		<?php endforeach; ?>
	</div>

	<div class="text-end">
		<button type="button" class="btn btn-primary" id="ai_lesson_create_btn" disabled><?php echo Text::_('COM_TJLMS_AI_LESSON_CONTINUE'); ?></button>
		<span id="ai_lesson_create_msg" class="text-info"></span>
	</div>
</div>

<div id="ai_lesson_step_tldr_setup" style="display:none;">
	<div class="mb-3">
		<label class="form-label"><?php echo Text::_('COM_TJLMS_AILESSON_TLDR_FORMAT'); ?></label>
		<div class="form-check">
			<input class="form-check-input" type="radio" name="ai_tldr_subtype" id="ai_tldr_text" value="text" checked="checked">
			<label class="form-check-label" for="ai_tldr_text"><?php echo Text::_('COM_TJLMS_AILESSON_TLDR_TEXT'); ?></label>
		</div>
		<div class="form-check">
			<input class="form-check-input" type="radio" name="ai_tldr_subtype" id="ai_tldr_audio" value="audio">
			<label class="form-check-label" for="ai_tldr_audio"><?php echo Text::_('COM_TJLMS_AILESSON_TLDR_AUDIO'); ?></label>
		</div>
	</div>

	<div class="mb-3">
		<label class="form-label"><?php echo Text::_('COM_TJLMS_AILESSON_COMPLETION_RULE_LABEL'); ?></label>
		<div class="alert alert-secondary py-2 px-3 mb-0" style="font-size:13px;">
			<?php echo Text::_('COM_TJLMS_AILESSON_COMPLETION_RULE_EXCLUDED'); ?>
		</div>
	</div>

	<div class="mb-3">
		<label class="form-label" for="ai_tldr_ka_select"><?php echo Text::_('COM_TJLMS_AI_LESSON_SELECT_KA'); ?></label>
		<select id="ai_tldr_ka_select" class="form-select ai-lesson-multiselect" multiple="multiple">
			<?php foreach ($processedKaItems as $kaItem) : ?>
				<option value="<?php echo (int) $kaItem->id; ?>"><?php echo htmlspecialchars($kaItem->title); ?></option>
			<?php endforeach; ?>
		</select>
	</div>

	<div class="text-end">
		<button type="button" class="btn btn-secondary" id="ai_tldr_back_btn"><?php echo Text::_('JBACK'); ?></button>
		<button type="button" class="btn btn-primary" id="ai_tldr_generate_btn" disabled><?php echo Text::_('COM_TJLMS_AILESSON_GENERATE_PREVIEW'); ?></button>
		<span id="ai_tldr_generate_msg" class="text-info"></span>
	</div>
</div>

<div id="ai_lesson_step_podcast_setup" style="display:none;">
	<div class="mb-3">
		<label class="form-label"><?php echo Text::_('COM_TJLMS_AILESSON_COMPLETION_RULE_LABEL'); ?></label>
		<div class="form-check">
			<input class="form-check-input" type="radio" name="ai_podcast_rule" id="ai_podcast_rule_exclude" value="exclude" checked="checked">
			<label class="form-check-label" for="ai_podcast_rule_exclude"><?php echo Text::_('COM_TJLMS_AILESSON_COMPLETION_RULE_TYPE_EXCLUDE'); ?></label>
		</div>
		<div class="form-check">
			<input class="form-check-input" type="radio" name="ai_podcast_rule" id="ai_podcast_rule_mandatory" value="mandatory">
			<label class="form-check-label" for="ai_podcast_rule_mandatory"><?php echo Text::_('COM_TJLMS_AILESSON_COMPLETION_RULE_TYPE_MANDATORY'); ?></label>
		</div>
		<div class="form-check">
			<input class="form-check-input" type="radio" name="ai_podcast_rule" id="ai_podcast_rule_any" value="any">
			<label class="form-check-label" for="ai_podcast_rule_any"><?php echo Text::_('COM_TJLMS_AILESSON_COMPLETION_RULE_TYPE_ANY'); ?></label>
		</div>
	</div>

	<div class="mb-3" id="ai_podcast_rule_lessons_wrap" style="display:none;">
		<label class="form-label" for="ai_podcast_rule_lessons_select"><?php echo Text::_('COM_TJLMS_AILESSON_COMPLETION_RULE_SELECT_LESSONS'); ?></label>
		<select id="ai_podcast_rule_lessons_select" class="form-select ai-lesson-multiselect" multiple="multiple">
			<?php foreach ($crCourseLessons as $lesson) : ?>
				<option value="<?php echo (int) $lesson->id; ?>"><?php echo htmlspecialchars($lesson->title); ?></option>
			<?php endforeach; ?>
		</select>
	</div>

	<div class="mb-3">
		<label class="form-label" for="ai_podcast_ka_select"><?php echo Text::_('COM_TJLMS_AI_LESSON_SELECT_KA'); ?></label>
		<select id="ai_podcast_ka_select" class="form-select ai-lesson-multiselect" multiple="multiple">
			<?php foreach ($processedKaItems as $kaItem) : ?>
				<option value="<?php echo (int) $kaItem->id; ?>"><?php echo htmlspecialchars($kaItem->title); ?></option>
			<?php endforeach; ?>
		</select>
	</div>

	<div class="mb-3 form-check">
		<input class="form-check-input" type="checkbox" id="ai_podcast_notes_assets_checkbox">
		<label class="form-check-label" for="ai_podcast_notes_assets_checkbox"><?php echo Text::_('COM_TJLMS_AILESSON_PODCAST_NOTES_ASSETS_OPTION'); ?></label>
	</div>

	<div class="text-end">
		<button type="button" class="btn btn-secondary" id="ai_podcast_back_btn"><?php echo Text::_('JBACK'); ?></button>
		<button type="button" class="btn btn-primary" id="ai_podcast_generate_btn" disabled><?php echo Text::_('COM_TJLMS_AILESSON_GENERATE_PREVIEW'); ?></button>
		<span id="ai_podcast_generate_msg" class="text-info"></span>
	</div>
</div>

<div id="ai_lesson_step_readyreckoner_setup" style="display:none;">
	<div class="mb-3">
		<label class="form-label"><?php echo Text::_('COM_TJLMS_AILESSON_COMPLETION_RULE_LABEL'); ?></label>
		<div class="alert alert-secondary py-2 px-3 mb-0" style="font-size:13px;">
			<?php echo Text::_('COM_TJLMS_AILESSON_COMPLETION_RULE_EXCLUDED'); ?>
		</div>
	</div>

	<div class="mb-3">
		<label class="form-label" for="ai_readyreckoner_ka_select"><?php echo Text::_('COM_TJLMS_AI_LESSON_SELECT_KA'); ?></label>
		<select id="ai_readyreckoner_ka_select" class="form-select ai-lesson-multiselect" multiple="multiple">
			<?php foreach ($processedKaItems as $kaItem) : ?>
				<option value="<?php echo (int) $kaItem->id; ?>"><?php echo htmlspecialchars($kaItem->title); ?></option>
			<?php endforeach; ?>
		</select>
	</div>

	<div class="text-end">
		<button type="button" class="btn btn-secondary" id="ai_readyreckoner_back_btn"><?php echo Text::_('JBACK'); ?></button>
		<button type="button" class="btn btn-primary" id="ai_readyreckoner_generate_btn" disabled><?php echo Text::_('COM_TJLMS_AILESSON_GENERATE_PREVIEW'); ?></button>
		<span id="ai_readyreckoner_generate_msg" class="text-info"></span>
	</div>
</div>

<div id="ai_lesson_step_glossary_setup" style="display:none;">
	<div class="mb-3">
		<label class="form-label"><?php echo Text::_('COM_TJLMS_AILESSON_COMPLETION_RULE_LABEL'); ?></label>
		<div class="alert alert-secondary py-2 px-3 mb-0" style="font-size:13px;">
			<?php echo Text::_('COM_TJLMS_AILESSON_COMPLETION_RULE_EXCLUDED'); ?>
		</div>
	</div>

	<div class="mb-3">
		<label class="form-label" for="ai_glossary_ka_select"><?php echo Text::_('COM_TJLMS_AI_LESSON_SELECT_KA'); ?></label>
		<select id="ai_glossary_ka_select" class="form-select ai-lesson-multiselect" multiple="multiple">
			<?php foreach ($processedKaItems as $kaItem) : ?>
				<option value="<?php echo (int) $kaItem->id; ?>"><?php echo htmlspecialchars($kaItem->title); ?></option>
			<?php endforeach; ?>
		</select>
	</div>

	<div class="text-end">
		<button type="button" class="btn btn-secondary" id="ai_glossary_back_btn"><?php echo Text::_('JBACK'); ?></button>
		<button type="button" class="btn btn-primary" id="ai_glossary_generate_btn" disabled><?php echo Text::_('COM_TJLMS_AILESSON_GENERATE_PREVIEW'); ?></button>
		<span id="ai_glossary_generate_msg" class="text-info"></span>
	</div>
</div>

<div id="ai_lesson_step_microlearning_setup" style="display:none;">
	<div class="mb-3">
		<label class="form-label"><?php echo Text::_('COM_TJLMS_AILESSON_COMPLETION_RULE_LABEL'); ?></label>
		<div class="form-check">
			<input class="form-check-input" type="radio" name="ai_microlearning_rule" id="ai_microlearning_rule_exclude" value="exclude" checked="checked">
			<label class="form-check-label" for="ai_microlearning_rule_exclude"><?php echo Text::_('COM_TJLMS_AILESSON_COMPLETION_RULE_TYPE_EXCLUDE'); ?></label>
		</div>
		<div class="form-check">
			<input class="form-check-input" type="radio" name="ai_microlearning_rule" id="ai_microlearning_rule_mandatory" value="mandatory">
			<label class="form-check-label" for="ai_microlearning_rule_mandatory"><?php echo Text::_('COM_TJLMS_AILESSON_COMPLETION_RULE_TYPE_MANDATORY'); ?></label>
		</div>
		<div class="form-check">
			<input class="form-check-input" type="radio" name="ai_microlearning_rule" id="ai_microlearning_rule_any" value="any">
			<label class="form-check-label" for="ai_microlearning_rule_any"><?php echo Text::_('COM_TJLMS_AILESSON_COMPLETION_RULE_TYPE_ANY'); ?></label>
		</div>
	</div>

	<div class="mb-3" id="ai_microlearning_rule_lessons_wrap" style="display:none;">
		<label class="form-label" for="ai_microlearning_rule_lessons_select"><?php echo Text::_('COM_TJLMS_AILESSON_COMPLETION_RULE_SELECT_LESSONS'); ?></label>
		<select id="ai_microlearning_rule_lessons_select" class="form-select ai-lesson-multiselect" multiple="multiple">
			<?php foreach ($crCourseLessons as $lesson) : ?>
				<option value="<?php echo (int) $lesson->id; ?>"><?php echo htmlspecialchars($lesson->title); ?></option>
			<?php endforeach; ?>
		</select>
	</div>

	<div class="mb-3">
		<label class="form-label" for="ai_microlearning_ka_select"><?php echo Text::_('COM_TJLMS_AI_LESSON_SELECT_KA'); ?></label>
		<select id="ai_microlearning_ka_select" class="form-select ai-lesson-multiselect" multiple="multiple">
			<?php foreach ($processedKaItems as $kaItem) : ?>
				<option value="<?php echo (int) $kaItem->id; ?>"><?php echo htmlspecialchars($kaItem->title); ?></option>
			<?php endforeach; ?>
		</select>
	</div>

	<div class="text-end">
		<button type="button" class="btn btn-secondary" id="ai_microlearning_back_btn"><?php echo Text::_('JBACK'); ?></button>
		<button type="button" class="btn btn-primary" id="ai_microlearning_generate_btn" disabled><?php echo Text::_('COM_TJLMS_AILESSON_GENERATE_PREVIEW'); ?></button>
		<span id="ai_microlearning_generate_msg" class="text-info"></span>
	</div>
</div>

<div id="ai_lesson_step_nanolearning_setup" style="display:none;">
	<div class="mb-3">
		<label class="form-label"><?php echo Text::_('COM_TJLMS_AILESSON_COMPLETION_RULE_LABEL'); ?></label>
		<div class="alert alert-secondary py-2 px-3 mb-0" style="font-size:13px;">
			<?php echo Text::_('COM_TJLMS_AILESSON_COMPLETION_RULE_EXCLUDED'); ?>
		</div>
	</div>

	<div class="mb-3">
		<label class="form-label" for="ai_nanolearning_ka_select"><?php echo Text::_('COM_TJLMS_AI_LESSON_SELECT_KA'); ?></label>
		<select id="ai_nanolearning_ka_select" class="form-select ai-lesson-multiselect" multiple="multiple">
			<?php foreach ($processedKaItems as $kaItem) : ?>
				<option value="<?php echo (int) $kaItem->id; ?>"><?php echo htmlspecialchars($kaItem->title); ?></option>
			<?php endforeach; ?>
		</select>
	</div>

	<div class="text-end">
		<button type="button" class="btn btn-secondary" id="ai_nanolearning_back_btn"><?php echo Text::_('JBACK'); ?></button>
		<button type="button" class="btn btn-primary" id="ai_nanolearning_generate_btn" disabled><?php echo Text::_('COM_TJLMS_AILESSON_GENERATE_PREVIEW'); ?></button>
		<span id="ai_nanolearning_generate_msg" class="text-info"></span>
	</div>
</div>

<?php foreach (array('simsummative', 'simformative') as $simType) : ?>
	<div id="ai_lesson_step_<?php echo $simType; ?>_setup" style="display:none;">
		<div class="mb-3">
			<label class="form-label"><?php echo Text::_('COM_TJLMS_AILESSON_COMPLETION_RULE_LABEL'); ?></label>
			<div class="alert alert-secondary py-2 px-3 mb-0" style="font-size:13px;">
				<?php echo Text::_('COM_TJLMS_AILESSON_COMPLETION_RULE_EXCLUDED'); ?>
			</div>
		</div>

		<div class="mb-3">
			<label class="form-label" for="ai_<?php echo $simType; ?>_ka_select"><?php echo Text::_('COM_TJLMS_AI_LESSON_SELECT_KA'); ?></label>
			<select id="ai_<?php echo $simType; ?>_ka_select" class="form-select ai-lesson-multiselect" multiple="multiple">
				<?php foreach ($processedKaItems as $kaItem) : ?>
					<option value="<?php echo (int) $kaItem->id; ?>"><?php echo htmlspecialchars($kaItem->title); ?></option>
				<?php endforeach; ?>
			</select>
		</div>

		<div class="text-end">
			<button type="button" class="btn btn-secondary ai-sim-back-btn"><?php echo Text::_('JBACK'); ?></button>
			<button type="button" class="btn btn-primary ai-sim-create-btn" data-sim-type="<?php echo $simType; ?>" disabled><?php echo Text::_('COM_TJLMS_AILESSON_CREATE_LESSON_BTN'); ?></button>
			<span class="ai-sim-msg text-info"></span>
		</div>
	</div>
<?php endforeach; ?>

<div id="ai_lesson_step_tldr_preview" style="display:none;">
	<div class="mb-3">
		<label class="form-label" for="ai_tldr_preview_title"><?php echo Text::_('COM_TJLMS_KA_TITLE'); ?></label>
		<input type="text" id="ai_tldr_preview_title" class="form-control" />
	</div>

	<p class="text-muted small mb-2"><?php echo Text::_('COM_TJLMS_AILESSON_PREVIEW_EDIT_HINT'); ?></p>
	<div id="ai_tldr_preview_html" contenteditable="true"></div>

	<div class="text-end mt-3">
		<button type="button" class="btn btn-secondary" id="ai_tldr_preview_back_btn"><?php echo Text::_('JBACK'); ?></button>
		<button type="button" class="btn btn-primary" id="ai_tldr_confirm_btn"><?php echo Text::_('COM_TJLMS_AILESSON_CONFIRM_CREATE'); ?></button>
		<span id="ai_tldr_confirm_msg" class="text-info"></span>
	</div>
</div>

<script type="text/javascript">
	var ai_lesson_coming_soon_msg   = "<?php echo Text::_('COM_TJLMS_AI_LESSON_COMING_SOON'); ?>";
	var ai_tldr_select_ka_msg       = "<?php echo Text::_('COM_TJLMS_AILESSON_SELECT_KA_REQUIRED'); ?>";
	var ai_tldr_generating_msg      = "<?php echo Text::_('COM_TJLMS_AILESSON_GENERATING'); ?>";
	var ai_tldr_creating_msg        = "<?php echo Text::_('COM_TJLMS_AILESSON_CREATING'); ?>";
	var ai_processing_error_msg     = "<?php echo Text::_('COM_TJLMS_KA_PROCESSING_ERROR'); ?>";

	jQuery(document).ready(function ($) {
		var aiLessonSelectedType           = null;
		var aiTldrSelectedKaIds            = [];
		var aiTldrLessonType               = 'tldr_text';
		var aiPodcastCompletionRule        = 'exclude';
		var aiPodcastCompletionRuleLessons = [];
		var aiMicrolearningCompletionRule        = 'exclude';
		var aiMicrolearningCompletionRuleLessons = [];
		var aiLessonCourseId               = <?php echo (int) $this->course_id; ?>;

		function aiLessonShowStep(stepId)
		{
			$('#ai_lesson_step_pick, #ai_lesson_step_tldr_setup, #ai_lesson_step_podcast_setup, '
				+ '#ai_lesson_step_readyreckoner_setup, #ai_lesson_step_glossary_setup, #ai_lesson_step_microlearning_setup, '
				+ '#ai_lesson_step_nanolearning_setup, '
				+ '#ai_lesson_step_simsummative_setup, #ai_lesson_step_simformative_setup, #ai_lesson_step_tldr_preview').hide();
			$('#' + stepId).show();
		}

		$('.ai-lesson-type-tile').on('click', function () {
			$('.ai-lesson-type-tile').removeClass('selected');
			$(this).addClass('selected');
			aiLessonSelectedType = $(this).data('type');
			$('#ai_lesson_create_btn').prop('disabled', false);
			$('#ai_lesson_create_msg').text('');
		});

		$('#ai_lesson_create_btn').on('click', function () {
			if (aiLessonSelectedType === 'tldr')
			{
				aiLessonShowStep('ai_lesson_step_tldr_setup');
			}
			else if (aiLessonSelectedType === 'podcast')
			{
				aiLessonShowStep('ai_lesson_step_podcast_setup');
			}
			else if (aiLessonSelectedType === 'readyreckoner')
			{
				aiLessonShowStep('ai_lesson_step_readyreckoner_setup');
			}
			else if (aiLessonSelectedType === 'glossary')
			{
				aiLessonShowStep('ai_lesson_step_glossary_setup');
			}
			else if (aiLessonSelectedType === 'microlearning')
			{
				aiLessonShowStep('ai_lesson_step_microlearning_setup');
			}
			else if (aiLessonSelectedType === 'nanolearning')
			{
				aiLessonShowStep('ai_lesson_step_nanolearning_setup');
			}
			else if (aiLessonSelectedType === 'simsummative' || aiLessonSelectedType === 'simformative')
			{
				aiLessonShowStep('ai_lesson_step_' + aiLessonSelectedType + '_setup');
			}
			else
			{
				$('#ai_lesson_create_msg').text(ai_lesson_coming_soon_msg);
			}
		});

		$('#ai_tldr_back_btn').on('click', function () {
			aiLessonShowStep('ai_lesson_step_pick');
		});

		$('#ai_podcast_back_btn').on('click', function () {
			aiLessonShowStep('ai_lesson_step_pick');
		});

		$('#ai_readyreckoner_back_btn').on('click', function () {
			aiLessonShowStep('ai_lesson_step_pick');
		});

		$('#ai_glossary_back_btn').on('click', function () {
			aiLessonShowStep('ai_lesson_step_pick');
		});

		$('#ai_readyreckoner_ka_select').on('change', function () {
			var hasKa = $(this).val() && $(this).val().length > 0;
			$('#ai_readyreckoner_generate_btn').prop('disabled', !hasKa);
		});

		$('#ai_glossary_ka_select').on('change', function () {
			var hasKa = $(this).val() && $(this).val().length > 0;
			$('#ai_glossary_generate_btn').prop('disabled', !hasKa);
		});

		$('#ai_microlearning_back_btn').on('click', function () {
			aiLessonShowStep('ai_lesson_step_pick');
		});

		function aiMicrolearningValidate()
		{
			var hasKa          = $('#ai_microlearning_ka_select').val() && $('#ai_microlearning_ka_select').val().length > 0;
			var rule           = $('input[name="ai_microlearning_rule"]:checked').val();
			var hasRuleLessons = $('#ai_microlearning_rule_lessons_select').val() && $('#ai_microlearning_rule_lessons_select').val().length > 0;

			$('#ai_microlearning_rule_lessons_wrap').toggle(rule === 'any');

			$('#ai_microlearning_generate_btn').prop('disabled', !hasKa || (rule === 'any' && !hasRuleLessons));
		}

		$('input[name="ai_microlearning_rule"]').on('change', aiMicrolearningValidate);
		$('#ai_microlearning_rule_lessons_select').on('change', aiMicrolearningValidate);
		$('#ai_microlearning_ka_select').on('change', aiMicrolearningValidate);

		$('#ai_nanolearning_back_btn').on('click', function () {
			aiLessonShowStep('ai_lesson_step_pick');
		});

		$('#ai_nanolearning_ka_select').on('change', function () {
			var hasKa = $(this).val() && $(this).val().length > 0;
			$('#ai_nanolearning_generate_btn').prop('disabled', !hasKa);
		});

		$('.ai-sim-back-btn').on('click', function () {
			aiLessonShowStep('ai_lesson_step_pick');
		});

		$('#ai_simsummative_ka_select, #ai_simformative_ka_select').on('change', function () {
			var hasKa = $(this).val() && $(this).val().length > 0;
			$(this).closest('div[id^="ai_lesson_step_"]').find('.ai-sim-create-btn').prop('disabled', !hasKa);
		});

		function aiPodcastValidate()
		{
			var hasKa    = $('#ai_podcast_ka_select').val() && $('#ai_podcast_ka_select').val().length > 0;
			var rule     = $('input[name="ai_podcast_rule"]:checked').val();
			var hasRuleLessons = $('#ai_podcast_rule_lessons_select').val() && $('#ai_podcast_rule_lessons_select').val().length > 0;

			$('#ai_podcast_rule_lessons_wrap').toggle(rule === 'any');

			$('#ai_podcast_generate_btn').prop('disabled', !hasKa || (rule === 'any' && !hasRuleLessons));
		}

		$('input[name="ai_podcast_rule"]').on('change', aiPodcastValidate);
		$('#ai_podcast_rule_lessons_select').on('change', aiPodcastValidate);
		$('#ai_podcast_ka_select').on('change', aiPodcastValidate);

		$('#ai_tldr_ka_select').on('change', function () {
			var hasKa = $(this).val() && $(this).val().length > 0;
			$('#ai_tldr_generate_btn').prop('disabled', !hasKa);
		});

		$('#ai_tldr_generate_btn').on('click', function () {
			var kaIds = $('#ai_tldr_ka_select').val();

			if (!kaIds || !kaIds.length)
			{
				$('#ai_tldr_generate_msg').text(ai_tldr_select_ka_msg);
				return;
			}

			aiTldrSelectedKaIds = kaIds;
			aiTldrLessonType    = 'tldr_' + $('input[name="ai_tldr_subtype"]:checked').val();

			var $btn = $(this);
			$btn.prop('disabled', true);
			$('#ai_tldr_generate_msg').text(ai_tldr_generating_msg);

			$.ajax({
				url: 'index.php?option=com_tjlms&task=ailesson.generate&tmpl=component',
				type: 'POST',
				data: {
					course_id: aiLessonCourseId,
					lesson_type: aiTldrLessonType,
					ka_ids: kaIds
				},
				dataType: 'json',
				success: function (response) {
					$btn.prop('disabled', false);

					if (response.success)
					{
						$('#ai_tldr_generate_msg').text('');
						$('#ai_tldr_preview_title').val(response.title);
						$('#ai_tldr_preview_html').html(response.html);
						aiLessonShowStep('ai_lesson_step_tldr_preview');
					}
					else
					{
						$('#ai_tldr_generate_msg').text(response.error);
					}
				},
				error: function () {
					$btn.prop('disabled', false);
					$('#ai_tldr_generate_msg').text(ai_processing_error_msg);
				}
			});
		});

		$('#ai_podcast_generate_btn').on('click', function () {
			var kaIds = $('#ai_podcast_ka_select').val();
			var rule  = $('input[name="ai_podcast_rule"]:checked').val();

			if (!kaIds || !kaIds.length)
			{
				$('#ai_podcast_generate_msg').text(ai_tldr_select_ka_msg);
				return;
			}

			aiTldrSelectedKaIds            = kaIds;
			aiTldrLessonType               = 'podcast';
			aiPodcastCompletionRule        = rule;
			aiPodcastCompletionRuleLessons = rule === 'any' ? ($('#ai_podcast_rule_lessons_select').val() || []) : [];

			var $btn = $(this);
			$btn.prop('disabled', true);
			$('#ai_podcast_generate_msg').text(ai_tldr_generating_msg);

			$.ajax({
				url: 'index.php?option=com_tjlms&task=ailesson.generate&tmpl=component',
				type: 'POST',
				data: {
					course_id: aiLessonCourseId,
					lesson_type: 'podcast',
					ka_ids: kaIds,
					generate_notes_assets: $('#ai_podcast_notes_assets_checkbox').is(':checked') ? 1 : 0
				},
				dataType: 'json',
				success: function (response) {
					$btn.prop('disabled', false);

					if (response.success)
					{
						$('#ai_podcast_generate_msg').text('');
						$('#ai_tldr_preview_title').val(response.title);
						$('#ai_tldr_preview_html').html(response.html);
						aiLessonShowStep('ai_lesson_step_tldr_preview');
					}
					else
					{
						$('#ai_podcast_generate_msg').text(response.error);
					}
				},
				error: function () {
					$btn.prop('disabled', false);
					$('#ai_podcast_generate_msg').text(ai_processing_error_msg);
				}
			});
		});

		$('#ai_readyreckoner_generate_btn').on('click', function () {
			var kaIds = $('#ai_readyreckoner_ka_select').val();

			if (!kaIds || !kaIds.length)
			{
				$('#ai_readyreckoner_generate_msg').text(ai_tldr_select_ka_msg);
				return;
			}

			aiTldrSelectedKaIds = kaIds;
			aiTldrLessonType    = 'readyreckoner';

			var $btn = $(this);
			$btn.prop('disabled', true);
			$('#ai_readyreckoner_generate_msg').text(ai_tldr_generating_msg);

			$.ajax({
				url: 'index.php?option=com_tjlms&task=ailesson.generate&tmpl=component',
				type: 'POST',
				data: {
					course_id: aiLessonCourseId,
					lesson_type: 'readyreckoner',
					ka_ids: kaIds
				},
				dataType: 'json',
				success: function (response) {
					$btn.prop('disabled', false);

					if (response.success)
					{
						$('#ai_readyreckoner_generate_msg').text('');
						$('#ai_tldr_preview_title').val(response.title);
						$('#ai_tldr_preview_html').html(response.html);
						aiLessonShowStep('ai_lesson_step_tldr_preview');
					}
					else
					{
						$('#ai_readyreckoner_generate_msg').text(response.error);
					}
				},
				error: function () {
					$btn.prop('disabled', false);
					$('#ai_readyreckoner_generate_msg').text(ai_processing_error_msg);
				}
			});
		});

		$('#ai_glossary_generate_btn').on('click', function () {
			var kaIds = $('#ai_glossary_ka_select').val();

			if (!kaIds || !kaIds.length)
			{
				$('#ai_glossary_generate_msg').text(ai_tldr_select_ka_msg);
				return;
			}

			aiTldrSelectedKaIds = kaIds;
			aiTldrLessonType    = 'glossary';

			var $btn = $(this);
			$btn.prop('disabled', true);
			$('#ai_glossary_generate_msg').text(ai_tldr_generating_msg);

			$.ajax({
				url: 'index.php?option=com_tjlms&task=ailesson.generate&tmpl=component',
				type: 'POST',
				data: {
					course_id: aiLessonCourseId,
					lesson_type: 'glossary',
					ka_ids: kaIds
				},
				dataType: 'json',
				success: function (response) {
					$btn.prop('disabled', false);

					if (response.success)
					{
						$('#ai_glossary_generate_msg').text('');
						$('#ai_tldr_preview_title').val(response.title);
						$('#ai_tldr_preview_html').html(response.html);
						aiLessonShowStep('ai_lesson_step_tldr_preview');
					}
					else
					{
						$('#ai_glossary_generate_msg').text(response.error);
					}
				},
				error: function () {
					$btn.prop('disabled', false);
					$('#ai_glossary_generate_msg').text(ai_processing_error_msg);
				}
			});
		});

		$('#ai_microlearning_generate_btn').on('click', function () {
			var kaIds = $('#ai_microlearning_ka_select').val();
			var rule  = $('input[name="ai_microlearning_rule"]:checked').val();

			if (!kaIds || !kaIds.length)
			{
				$('#ai_microlearning_generate_msg').text(ai_tldr_select_ka_msg);
				return;
			}

			aiTldrSelectedKaIds                = kaIds;
			aiTldrLessonType                   = 'microlearning';
			aiMicrolearningCompletionRule        = rule;
			aiMicrolearningCompletionRuleLessons = rule === 'any' ? ($('#ai_microlearning_rule_lessons_select').val() || []) : [];

			var $btn = $(this);
			$btn.prop('disabled', true);
			$('#ai_microlearning_generate_msg').text(ai_tldr_generating_msg);

			$.ajax({
				url: 'index.php?option=com_tjlms&task=ailesson.generate&tmpl=component',
				type: 'POST',
				data: {
					course_id: aiLessonCourseId,
					lesson_type: 'microlearning',
					ka_ids: kaIds
				},
				dataType: 'json',
				success: function (response) {
					$btn.prop('disabled', false);

					if (response.success)
					{
						$('#ai_microlearning_generate_msg').text('');
						$('#ai_tldr_preview_title').val(response.title);
						$('#ai_tldr_preview_html').html(response.html);
						aiLessonShowStep('ai_lesson_step_tldr_preview');
					}
					else
					{
						$('#ai_microlearning_generate_msg').text(response.error);
					}
				},
				error: function () {
					$btn.prop('disabled', false);
					$('#ai_microlearning_generate_msg').text(ai_processing_error_msg);
				}
			});
		});

		$('#ai_nanolearning_generate_btn').on('click', function () {
			var kaIds = $('#ai_nanolearning_ka_select').val();

			if (!kaIds || !kaIds.length)
			{
				$('#ai_nanolearning_generate_msg').text(ai_tldr_select_ka_msg);
				return;
			}

			aiTldrSelectedKaIds = kaIds;
			aiTldrLessonType    = 'nanolearning';

			var $btn = $(this);
			$btn.prop('disabled', true);
			$('#ai_nanolearning_generate_msg').text(ai_tldr_generating_msg);

			$.ajax({
				url: 'index.php?option=com_tjlms&task=ailesson.generate&tmpl=component',
				type: 'POST',
				data: {
					course_id: aiLessonCourseId,
					lesson_type: 'nanolearning',
					ka_ids: kaIds
				},
				dataType: 'json',
				success: function (response) {
					$btn.prop('disabled', false);

					if (response.success)
					{
						$('#ai_nanolearning_generate_msg').text('');
						$('#ai_tldr_preview_title').val(response.title);
						$('#ai_tldr_preview_html').html(response.html);
						aiLessonShowStep('ai_lesson_step_tldr_preview');
					}
					else
					{
						$('#ai_nanolearning_generate_msg').text(response.error);
					}
				},
				error: function () {
					$btn.prop('disabled', false);
					$('#ai_nanolearning_generate_msg').text(ai_processing_error_msg);
				}
			});
		});

		function aiSimDoCreate(simType, kaIds, override, $btn, $msg) {
			$btn.prop('disabled', true);
			$msg.text(ai_tldr_creating_msg);

			$.ajax({
				url: 'index.php?option=com_tjlms&task=ailesson.create&tmpl=component',
				type: 'POST',
				data: {
					course_id: aiLessonCourseId,
					lesson_type: simType,
					ka_ids: kaIds,
					override: override ? 1 : 0,
					completion_rule: 'exclude'
				},
				dataType: 'json',
				success: function (response) {
					if (response.success)
					{
						$msg.text(response.message);
						window.setTimeout(function () {
							window.location.reload();
						}, 900);
					}
					else if (response.requires_confirmation)
					{
						$btn.prop('disabled', false);
						$msg.text('');

						if (window.confirm(response.message))
						{
							aiSimDoCreate(simType, kaIds, true, $btn, $msg);
						}
					}
					else
					{
						$btn.prop('disabled', false);
						$msg.text(response.message);
					}
				},
				error: function () {
					$btn.prop('disabled', false);
					$msg.text(ai_processing_error_msg);
				}
			});
		}

		$('.ai-sim-create-btn').on('click', function () {
			var $btn    = $(this);
			var simType = $btn.data('sim-type');
			var kaIds   = $('#ai_' + simType + '_ka_select').val();
			var $msg    = $btn.siblings('.ai-sim-msg');

			if (!kaIds || !kaIds.length)
			{
				$msg.text(ai_tldr_select_ka_msg);
				return;
			}

			aiSimDoCreate(simType, kaIds, false, $btn, $msg);
		});

		$('#ai_tldr_preview_back_btn').on('click', function () {
			if (aiTldrLessonType === 'podcast')
			{
				aiLessonShowStep('ai_lesson_step_podcast_setup');
			}
			else if (aiTldrLessonType === 'readyreckoner')
			{
				aiLessonShowStep('ai_lesson_step_readyreckoner_setup');
			}
			else if (aiTldrLessonType === 'glossary')
			{
				aiLessonShowStep('ai_lesson_step_glossary_setup');
			}
			else if (aiTldrLessonType === 'microlearning')
			{
				aiLessonShowStep('ai_lesson_step_microlearning_setup');
			}
			else if (aiTldrLessonType === 'nanolearning')
			{
				aiLessonShowStep('ai_lesson_step_nanolearning_setup');
			}
			else
			{
				aiLessonShowStep('ai_lesson_step_tldr_setup');
			}
		});

		function aiTldrDoCreate(override) {
			var $btn = $('#ai_tldr_confirm_btn');
			$btn.prop('disabled', true);
			$('#ai_tldr_confirm_msg').text(ai_tldr_creating_msg);

			var completionRule        = 'exclude';
			var completionRuleLessons = [];

			if (aiTldrLessonType === 'podcast')
			{
				completionRule        = aiPodcastCompletionRule;
				completionRuleLessons = aiPodcastCompletionRuleLessons;
			}
			else if (aiTldrLessonType === 'microlearning')
			{
				completionRule        = aiMicrolearningCompletionRule;
				completionRuleLessons = aiMicrolearningCompletionRuleLessons;
			}

			$.ajax({
				url: 'index.php?option=com_tjlms&task=ailesson.create&tmpl=component',
				type: 'POST',
				data: {
					course_id: aiLessonCourseId,
					lesson_type: aiTldrLessonType,
					title: $('#ai_tldr_preview_title').val(),
					html: $('#ai_tldr_preview_html').html(),
					ka_ids: aiTldrSelectedKaIds,
					override: override ? 1 : 0,
					completion_rule: completionRule,
					completion_rule_lesson_ids: completionRuleLessons
				},
				dataType: 'json',
				success: function (response) {
					if (response.success)
					{
						$('#ai_tldr_confirm_msg').text(response.message);
						window.setTimeout(function () {
							window.location.reload();
						}, 900);
					}
					else if (response.requires_confirmation)
					{
						$btn.prop('disabled', false);
						$('#ai_tldr_confirm_msg').text('');

						if (window.confirm(response.message))
						{
							aiTldrDoCreate(true);
						}
					}
					else
					{
						$btn.prop('disabled', false);
						$('#ai_tldr_confirm_msg').text(response.message);
					}
				},
				error: function () {
					$btn.prop('disabled', false);
					$('#ai_tldr_confirm_msg').text(ai_processing_error_msg);
				}
			});
		}

		$('#ai_tldr_confirm_btn').on('click', function () {
			aiTldrDoCreate(false);
		});
	});
</script>
