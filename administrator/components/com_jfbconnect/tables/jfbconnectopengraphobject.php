<?php
/**
 * @package         JFBConnect
 * @copyright (c)   2009-2023 by SourceCoast - All Rights Reserved
 * @license         http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 * @version         Release v9.1.55
 * @build-date      2023/11/27
 */

defined('_JEXEC') or die;

use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseDriver;
use Joomla\Event\DispatcherInterface;

class TableJFBConnectOpenGraphObject extends Table
{
	public $id = null;
    public $plugin = null;
    public $system_name = null;
    public $display_name = null;
    public $type = null;
    public $published = 0;
    public $params = "";
    public $created = null;
    public $modified = null;

    public function __construct(DatabaseDriver $db, DispatcherInterface $dispatcher = null)
	{
		parent::__construct('#__opengraph_object', 'id', $db, $dispatcher);
	}
}