<?php
/**
 * @version    SVN: <svn_id>
 * @package    Com_Hierarchy
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2017 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later.
 */

// No direct access
defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Language\Text;

?>

<div id="import_append">
	<form action="<?php echo Uri::base(); ?>index.php?option=com_hierarchy&task=hierarchys.csvImport&tmpl=component&format=html" id="uploadForm" class="form-inline center"  name="uploadForm" method="post" enctype="multipart/form-data">
		<table>
			</br>
			<tr>
				<div id="uploadform">
					<fieldset id="upload-noflash" class="actions">
						<label for="upload-file" class="control-label">
							<?php echo Text::_('COM_HIERARCHY_UPLOADE_FILE'); ?>
						</label>
						<input type="file" id="upload-file" name="csvfile" id="csvfile" />
						<button class="btn btn-primary" id="upload-submit">
							<i class="icon-upload icon-white"></i>
							<?php echo Text::_('COM_HIERARCHY_IMPORT_CSV'); ?>
						</button>
						<hr class="hr hr-condensed">
						<div class="alert alert-warning" role="alert">
							<i class="icon-info"></i>
							<?php
								$link = '<a href="' . Uri::root() . 'media/com_hierarchy/samplecsv/userImport.csv' . '" download>' . Text::_("COM_HIERARCHY_CSV_SAMPLE") . '</a>';
								echo Text::sprintf('COM_HIERARCHY_CSVHELP', $link);
							?>
						</div>
					</fieldset>
				</div>
			</tr>
		</table>
	</form>
</div>