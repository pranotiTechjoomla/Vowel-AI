<?php
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Component\ComponentHelper;

?>

<div class="format_types tjBs3">
<?php
$lesson_formats_array = array('scorm','htmlzips','tincanlrs','video','document','textmedia','externaltool','event', 'survey','form', 'quiz','exercise','feedback','certificateupload');

$quizFormatsArray = array('quiz','exercise','feedback');


$ind = 0;
foreach($lesson_formats_array as $formatName)
{
	/* Check if any of the plugin of provided lesson format is enabled*/
	$plugformat = 'tj' . $formatName;
	PluginHelper::importPlugin($plugformat);

	// Call the plugin and get the result
	$results = Factory::getApplication()->triggerEvent('onGetSubFormat_tj' . $formatName . 'ContentInfo');

		if(!empty($results))
		{
			if(empty($formattoset))
			{
				$formattoset = $formatName;
			}

			$allowToAddexisting = isset($results[0]['allow_to_add_existing']) ? $results[0]['allow_to_add_existing'] : 0;
			
			$temp = " href=";
			$onClick = "";
	
			if ($allowToAddexisting)
			{
				//$onClickSelectLink = $temp . "'index.php?option=com_tmt&view=tests&tmpl=component&gradingtype=" . $formatName . "&insertin=" . $this->insertIn . "'";
				
				//$onClickCreateLink = $temp . "'index.php?option=com_tmt&view=test&layout=edit&tmpl=component&gradingtype=" . $formatName . "&insertin=" . $this->insertIn . "'";
			}
			else 
			{
				if (!in_array($formatName, $quizFormatsArray))
				{
					$onClick = $temp . "'index.php?option=com_tjlms&view=lesson&layout=edit&ptype=" . $formatName . "&cid=" . $this->cid . "&mid=" . $this->mid . "'";
				}
				else
				{
					$onClick = $temp . "'index.php?option=com_tmt&task=test.edit&gradingtype=" . $formatName . "&cid=" . $this->cid . "&mid=" . $this->mid . "'";
				}
			
			}
		?>
			<?php if ($ind == 0):?>
			<div class="row">
			<?php endif;?>
				<div class="col-md-4 text-center my-15">
					<a <?php echo $onClick;?> class="bg-rep d-inline-block lecture-icons <?php echo $formatName ?>" data-type="<?php echo ucfirst($formatName)?>">

						<?php
							$var = strtoupper($formatName);
							$lang_var = "COM_TJLMS_" . $var . "_LESSON";
						?>

						<span><?php echo  Text::_($lang_var); ?></span>
					</a>
				</div>
			<?php if ($ind == 2):?>
				<?php $ind = 0; ?>
			</div>
			<?php else : ?>
				<?php $ind++; ?>
			<?php endif;?>
		

	<?php } ?>
<?php } ?>
</div>

<?php
// AI Scorm - not part of the plugin-driven grid above (it has no upload form / edit-page flow of
// its own to route to), rendered as its own row so it's unaffected by the loop's row-wrapping.
$aiScormParams  = ComponentHelper::getParams('com_tjlms');
$aiScormEnabled = (int) $aiScormParams->get('enable_ai', '0', 'INT');

$aiScormDbo   = Factory::getDbo();
$aiScormQuery = $aiScormDbo->getQuery(true);
$aiScormQuery->select($aiScormDbo->quoteName(array('id', 'title')))
	->from($aiScormDbo->quoteName('#__tjlms_ai_knowledge_artefact'))
	->where($aiScormDbo->quoteName('course_id') . ' = ' . (int) $this->cid)
	->where($aiScormDbo->quoteName('status') . ' = ' . $aiScormDbo->quote('processed'))
	->order($aiScormDbo->quoteName('id') . ' DESC');
$aiScormDbo->setQuery($aiScormQuery);
$aiScormKaItems = $aiScormDbo->loadObjectList();
?>
<div class="row">
	<div class="col-md-4 text-center my-15">
		<a href="javascript:void(0);" id="aiscorm_tile_<?php echo (int) $this->mid; ?>"
			class="bg-rep d-inline-block lecture-icons aiscorm" data-type="Aiscorm"
			<?php if (!$aiScormEnabled) : ?>
				style="opacity:.4; pointer-events:none; cursor:not-allowed;" title="<?php echo Text::_('COM_TJLMS_ENABLE_AI'); ?>"
			<?php endif; ?>>
			<span><?php echo Text::_('COM_TJLMS_AISCORM_LESSON'); ?></span>
		</a>
	</div>
</div>

<?php if ($aiScormEnabled) : ?>
	<div id="aiscorm_setup_<?php echo (int) $this->mid; ?>" class="aiscorm-setup" style="display:none; padding:15px; border:1px solid #e3e6ec; border-radius:8px; margin-top:10px;">
		<div class="mb-3">
			<label class="form-label"><?php echo Text::_('COM_TJLMS_KA_TITLE'); ?></label>
			<input type="text" class="form-control aiscorm-title-input" />
		</div>
		<div class="mb-3">
			<label class="form-label"><?php echo Text::_('COM_TJLMS_AI_LESSON_SELECT_KA'); ?></label>
			<select class="form-select aiscorm-ka-select" multiple="multiple" style="width:100%; min-height:120px;">
				<?php foreach ($aiScormKaItems as $aiScormKaItem) : ?>
					<option value="<?php echo (int) $aiScormKaItem->id; ?>"><?php echo htmlspecialchars($aiScormKaItem->title); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="text-end">
			<button type="button" class="btn btn-secondary aiscorm-cancel-btn"><?php echo Text::_('JCANCEL'); ?></button>
			<button type="button" class="btn btn-primary aiscorm-create-btn"
				data-mod-id="<?php echo (int) $this->mid; ?>" data-course-id="<?php echo (int) $this->cid; ?>" disabled>
				<?php echo Text::_('COM_TJLMS_AILESSON_CREATE_LESSON_BTN'); ?>
			</button>
			<span class="aiscorm-msg text-info"></span>
		</div>
	</div>

	<script type="text/javascript">
		(function ($) {
			var $tile  = $('#aiscorm_tile_<?php echo (int) $this->mid; ?>');
			var $setup = $('#aiscorm_setup_<?php echo (int) $this->mid; ?>');

			var aiscorm_title_required_msg = "<?php echo Text::_('COM_TJLMS_AISCORM_TITLE_REQUIRED'); ?>";
			var aiscorm_creating_msg       = "<?php echo Text::_('COM_TJLMS_AILESSON_CREATING'); ?>";
			var aiscorm_processing_error_msg = "<?php echo Text::_('COM_TJLMS_KA_PROCESSING_ERROR'); ?>";

			$tile.on('click', function () {
				$setup.toggle();
			});

			$setup.find('.aiscorm-cancel-btn').on('click', function () {
				$setup.hide();
			});

			$setup.find('.aiscorm-ka-select').on('change', function () {
				var hasKa = $(this).val() && $(this).val().length > 0;
				$setup.find('.aiscorm-create-btn').prop('disabled', !hasKa);
			});

			$setup.find('.aiscorm-create-btn').on('click', function () {
				var $btn  = $(this);
				var kaIds = $setup.find('.aiscorm-ka-select').val();
				var title = $setup.find('.aiscorm-title-input').val();

				if (!title)
				{
					$setup.find('.aiscorm-msg').text(aiscorm_title_required_msg);
					return;
				}

				$btn.prop('disabled', true);
				$setup.find('.aiscorm-msg').text(aiscorm_creating_msg);

				$.ajax({
					url: 'index.php?option=com_tjlms&task=aiscorm.create&tmpl=component',
					type: 'POST',
					data: {
						course_id: $btn.data('course-id'),
						mod_id: $btn.data('mod-id'),
						title: title,
						ka_ids: kaIds
					},
					dataType: 'json',
					success: function (response) {
						if (response.success)
						{
							$setup.find('.aiscorm-msg').text(response.message);
							window.setTimeout(function () {
								window.location.reload();
							}, 900);
						}
						else
						{
							$btn.prop('disabled', false);
							$setup.find('.aiscorm-msg').text(response.message);
						}
					},
					error: function () {
						$btn.prop('disabled', false);
						$setup.find('.aiscorm-msg').text(aiscorm_processing_error_msg);
					}
				});
			});
		})(jQuery);
	</script>
<?php endif; ?>
