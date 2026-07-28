<?php

/**
 * @package         EngageBox
 * @version         7.1.2 Free
 * 
 * @author          Tassos Marinos <info@tassos.gr>
 * @link            http://www.tassos.gr
 * @copyright       Copyright © 2019 Tassos Marinos All Rights Reserved
 * @license         GNU GPLv3 <http://www.gnu.org/licenses/gpl.html> or later
*/

defined('_JEXEC') or die('Restricted access');
 
use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

class RstboxControllerItems extends AdminController
{
    /**
     * Proxy for getModel.
     * @since       2.5
     */
    public function getModel($name = 'Item', $prefix = 'RstboxModel', $config = array('ignore_request' => true)) 
    {
        $model = parent::getModel($name, $prefix, $config);
        return $model;
    }

	/**
	 * Import Method
	 * Set layout to import
	 */
	function import()
	{
		// We don't use the Joomla! Framework here to get the uploaded file due to a bug with the JInput Class
		// which is unable to detect some files downloaded from Google Drive.
		$file = $_FILES['file'];
		
		if (!empty($file))
		{
			if (isset($file['name']))
			{
				// Get the model.
				$model      = $this->getModel('Items');
				$model_item = $this->getModel('Item');
				$model->import($model_item);
			}
			else
			{
				$msg = Text::_('NR_PLEASE_CHOOSE_A_VALID_FILE');
				$this->setRedirect('index.php?option=com_rstbox&view=items&layout=import', $msg);
			}
		}
		else
		{
			$this->setRedirect('index.php?option=com_rstbox&view=items&layout=import');
		}
	}

	/**
	 * Export Method
	 * Export the selected items specified by id
	 */
	function export()
	{
		$ids = Factory::getApplication()->input->get('cid', array(), 'array');

		// Get the model.
		$model = $this->getModel('Items');
		$model->export($ids);
	}

	/**
	 *  Mimics the copy method
	 */
	function duplicate()
    {
		$this->copy();
    }

	/**
	 * Copy Method
	 * Copy all items specified by array cid
	 * and set Redirection to the list of items
	 */
	function copy()
	{
		$ids = Factory::getApplication()->input->get('cid', array(), 'array');

		// Get the model.
		$model = $this->getModel('Items');
		$model_item = $this->getModel('Item');

		$model->copy($ids, $model_item);
	}

	/**
	 *  Resets box statistics
	 *
	 *  @return  void
	 */
	function reset()
	{
		$ids = Factory::getApplication()->input->get('cid', array(), 'array');

		// Get the model.
		$model = $this->getModel('Items');
		$model->reset($ids);
	}

	/**
	 *  Removes box cookie
	 *
	 *  @return  void
	 */
	public function removeCookie()
	{
		$ids = Factory::getApplication()->input->get('cid', array(), 'array');

		foreach ($ids as $key => $id)
		{
			$cookie = new \Tassos\EngageBox\Cookie($id);

			if (!$cookie->exist())
			{
				continue;
			}
			
			$cookie->remove();
			Factory::getApplication()->enqueueMessage(Text::sprintf('COM_RSTBOX_COOKIE_REMOVED', $id));
		}

		$this->setRedirect('index.php?option=com_rstbox&view=items');
	}

	/**
	 * Function that allows child controller access to model data
	 * after the item has been deleted.
	 *
	 * @param   BaseDatabaseModel  $model  The data model object.
	 * @param   integer       $ids    The array of ids for items being deleted.
	 *
	 * @return  void
	 */
	protected function postDeleteHook(BaseDatabaseModel $model, $ids = null)
	{
		if (!is_array($ids))
		{
			return;
		}

		// Remove box statistics information
		$db = Factory::getDbo();
         
        $query = $db->getQuery(true);
        $query
            ->delete($db->quoteName('#__rstbox_logs'))
            ->where($db->quoteName('box') . ' IN (' . implode(",",$ids) . ')');
         
        $db->setQuery($query);
        $db->execute();
	}

	public function delete()
	{
		$ids = $this->input->get('cid', array(), 'array');

		foreach ($ids as $id)
		{
			if (Tassos\EngageBox\Box::isMirrored($id))
			{
				Factory::getApplication()->enqueueMessage(Text::sprintf('COM_RSTBOX_CANNOT_DELETE_MIRRORED_BOX', $id));
				$this->setRedirect('index.php?option=com_rstbox&view=items');
				return;
			}
		}

		parent::delete();
	}

	public function publish()
	{
		if ($this->input->get('task') == 'trash')
		{
			$ids = $this->input->get('cid', array(), 'array');

			foreach ($ids as $id)
			{
				if (Tassos\EngageBox\Box::isMirrored($id))
				{
					Factory::getApplication()->enqueueMessage(Text::sprintf('COM_RSTBOX_CANNOT_DELETE_MIRRORED_BOX', $id));
					$this->setRedirect('index.php?option=com_rstbox&view=items');
					return;
				}
			}
		}

		parent::publish();
	}
}