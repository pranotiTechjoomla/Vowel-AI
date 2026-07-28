<?php
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

$user = Factory::getUser();

$customFields = FieldsHelper::getFields('com_users.user', JFactory::getUser($user->id), true);

foreach($customFields as $field)
{
	
	$fieldsArray[$field->name] = $field;
}

JLoader::import('components.com_tjcertificate.models.certificates', JPATH_SITE);
$certificatesModel = BaseDatabaseModel::getInstance('Certificates', 'TjCertificateModel', array('ignore_request' => true));
$certificatesModel->setState('filter.user_id', $user->id);

$certificates = $certificatesModel->getItems();
?>
<?php 
if(!empty($enrolledTrainingCount))
{
?>
<div>
	<div>
		<div>
			<span>
			<?php echo  $enrolledTrainingCount;?>
			</span>
		<div>
			<span>
			<?php echo Text::_('MOD_CUSTOM_DASHBOARD_ENROLLED_TRAININGS');?>
			</span>	
		</div>
	</div>
	<div>
		<div>
			<span>
			<?php echo  $completedTrainingCount;?>
			</span>
		<div>
			<span>
			<?php echo Text::_('MOD_CUSTOM_DASHBOARD_COMPLETED_TRAININGS');?>
			</span>	
		</div>
	</div>
	<div>
		<div>
			<span>
			<?php echo  $onlineTrainingCount;?>
			</span>
		<div>
			<span>
			<?php echo Text::_('MOD_CUSTOM_DASHBOARD_ONLINE_TRAININGS');?>
			</span>	
		</div>
	</div>
	<div>
		<div>
			<span>
			<?php echo  $upComingTrainingCount;?>
			</span>
		<div>
			<span>
			<?php echo Text::_('MOD_CUSTOM_DASHBOARD_UPCOMING_TRAININGS');?>
			</span>	
		</div>
	</div>	
</div>
<?php 
}?>
