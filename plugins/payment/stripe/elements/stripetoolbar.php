<?php
/**
 * @package FasterJoomla Admin components
 *
 * @author Riccardo Zorn support@fasterjoomla.com
 * @copyright (C) 2012 - 2021 http://www.fasterjoomla.com
 * @license GNU/GPL v2 or greater http://www.gnu.org/licenses/gpl-2.0.html

 */

defined('_JEXEC') or die;

jimport('joomla.form.formfield');

class JFormFieldStripetoolbar extends JFormField
{
	
		protected $type = 'stripetoolbar';
		
    protected function getInput() {
			$title = !empty($this->element['title'])?$this->element['title']:null;
			$class = !empty($this->element['class'])?$this->element['class']:'basestyle';
		
			$title=JText::_($title);
			$header='';
			// $body='<iframe class="toolbar-cnt" src="'.JURI::root().'plugins/payment/stripe/assets/toolbar.html" border="0"></iframe>';
                 
      $body = file_get_contents(JPATH_ROOT . '/plugins/payment/stripe/assets/toolbar.html');
			

			$document = JFactory::getDocument();
			$document->addStyleDeclaration('
      .toolbar-cnt {
        border:0;
        width:100%;
        
      }
      
			','text/css');
	
			$html[] = "<div class='toolbar-cnt $class'>";
			if ($title) {
				$html[] = "	<h3>$title</h3>";
			}
			if ($header) {
				$html[] = "<div class='header'>$header</div>";
			}
			$html[] = "<div class='body'>$body</div></div>";
			
		return join('', $html);
	}	
}
