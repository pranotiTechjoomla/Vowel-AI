<?php
/**
 * @package         JFBConnect
 * @copyright (c)   2009-2021 by SourceCoast - All Rights Reserved
 * @license         http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 * @version         Release v9.0.0.0
 * @build-date      2021/06/29
 */

defined('_JEXEC') or die;

use Joomla\CMS\Form\FormHelper;

require_once(JPATH_PLUGINS .'/jfbconnect/provider_facebook/provider/facebook/config/fields/canvastabtemplate.php');

jimport('joomla.form.helper');
FormHelper::loadFieldClass('list');

class JFormFieldCanvasTemplate extends JFormFieldCanvasTabTemplate
{
    public $type = 'CanvasTemplate';

    protected function getInput()
    {
        $this->template = 'canvas_canvas_template';
        return parent::getInput();
    }

}