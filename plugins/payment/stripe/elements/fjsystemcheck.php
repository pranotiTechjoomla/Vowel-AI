<?php
/**
 * @package FasterJoomla Admin components
 *
 * @author Riccardo Zorn support@fasterjoomla.com
 * @copyright (C) 2012 - 2021 http://www.fasterjoomla.com
 * @license GNU/GPL v2 or greater http://www.gnu.org/licenses/gpl-2.0.html
 * 
 * used like:
 * <field name="systemcheck" type="fjsystemcheck" 
						libraries="mbstring,json,curl"
						label="STRIPE_SYSTEM_CHECK" description="STRIPE_SYSTEM_CHECK_DESC"/>

		tests the php for libraries
 */

defined('_JEXEC') or die;

jimport('joomla.form.formfield');

class JFormFieldFjsystemcheck extends JFormField
{
	
		protected $type = 'fjsystemcheck';
		
    protected function getInput() {
			function getTestResults($librariesString) {
				$libraries = explode(',',$librariesString);
				$body = array();
				foreach($libraries as $library) {
					$libraryStatus = extension_loaded($library) ? 'ok': 'error';
					$body[] = sprintf('<div class="library %s">
						<span class="name">%s</span>
						<span class="status">%1$s</span></div>',
						$libraryStatus, $library
					);
				}
				return join('',$body);
			}

    	$title = !empty($this->element['title'])?$this->element['title']:null;
			$class = !empty($this->element['class'])?$this->element['class']:'basestyle';
		
			$title=JText::_($title);
			$header='';
			$body=getTestResults($this->element['libraries']);
				
			$document = JFactory::getDocument();
			$document->addStyleDeclaration('
				.fjsystemcheck {
					box-shadow:2px 2px 2px #ccc;
					padding:0 0.2rem 0.2rem 1rem;
					position:relative;
				}    		
				.fjsystemcheck div {
				
				}
				.fjsystemcheck .name {
					width:20rem;
					display:inline-block;
				}
				.fjsystemcheck .status {
					font-weight:bold;
				}
				.fjsystemcheck .library.error .status {
					color:red;
				}
				.fjsystemcheck .library.ok .status {
					color:green;
				}

				.controls input[type=text] {
					min-width:15rem;
				}
			','text/css');
	
			$html[] = "<div class='fjsystemcheck $class'>";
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
