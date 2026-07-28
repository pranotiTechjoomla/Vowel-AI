<?php
/**
 * @package FasterJoomla Admin components
 *
 * @author Riccardo Zorn support@fasterjoomla.com
 * @copyright (C) 2012 - 2021 http://www.fasterjoomla.com
 * @license GNU/GPL v2 or greater http://www.gnu.org/licenses/gpl-2.0.html
 * 
 * used like:
 * <field name="tempfolder" type="fjtempfolder" 
						label="STRIPE_TEMP_FOLDER" description="STRIPE_TEMP_FOLDER_DESC"/>

		tests the php for libraries
 */

defined('_JEXEC') or die;

jimport('joomla.form.formfield');

class JFormFieldFjtempfolder extends JFormField
{
	  protected $type = 'fjtempfolder';
    

    
		
    protected function getInput() {
      require_once JPATH_SITE . '/plugins/payment/stripe/helper.php';
      $this->loadLanguage();
		      
      // $this->element['type']='text';
      // $inputMarkup = parent::getInput();
      if (empty($this->value)) {
        $this->value = sys_get_temp_dir() . '/stripe/';
      }
      
    	$title = !empty($this->element['title'])?$this->element['title']:null;
			$class = !empty($this->element['class'])?$this->element['class']:'basestyle';
      $inputMarkup = 		'<input type="text" name="'.$this->name.'" id="'.$this->id.'" class="'.$class.'" value="'.htmlspecialchars($this->value, ENT_COMPAT, 'UTF-8').'">';
      $title=JText::_($title);
      $header='';
      
      $body=$this->getTempFolders($this->value).$inputMarkup;
      
     		
			$document = JFactory::getDocument();
			$document->addStyleDeclaration('
				.fjtempfolder {
					box-shadow:2px 2px 2px #cc6;
					padding:0 0.2rem 0.2rem 1rem;
					position:relative;
				}    		
				.fjtempfolder div {
				
				}
				.fjtempfolder .name {
					width:19rem;
					display:inline-block;
        }
        .fjtempfolder .default {
					border:2px solid orange;
				}
				.fjtempfolder .status {
					font-weight:bold;
				}
				.fjtempfolder .folder.error .status {
					color:red;
				}
				.fjtempfolder .folder.ok .status {
					color:green;
				}

				.fjtempfolder input[type=text] {
					min-width:20rem;
          width:77%;
				}

        .fjtempfolder .folder {
          display:flex;
        }
        .fjtempfolder .folder>span {
          flex-basis:80%;
        }
        .fjtempfolder .folder>span.status {
          flex-basis:20%;
        }

			','text/css');
	
			$html[] = "<div class='fjtempfolder $class'>";
			if ($title) {
				$html[] = "	<h3>$title</h3>";
			}
			if ($header) {
				$html[] = "<div class='header'>$header</div>";
			}
			$html[] = "<div class='body'>$body</div></div>";
		return join('', $html);
	}	


  /**
   * create and retrieve the folder, and ensure it is possible to write in it.
   * Then protect it with an .htaccess and an index.html
   *
   * @param [type] $folderPath
   * @return void
   */
  private function getFolderInfo($folderPath) {
    return plgPaymentStripeHelper::getFolderInfo($folderPath);
  }

  private function getTempFolders($value) {
    $application = JFactory::getApplication();
    $body = [];
    $jConfig  = JFactory::getConfig();
    $tempFolders = [];
    
    if($value) {
      $aFolder = $this->getFolderInfo($value);
     
      $tempFolders[] = $aFolder;
      if (!$aFolder->canWrite) {
        $application->enqueueMessage(JTEXT::_('STRIPE_TEMP_FOLDER_CANNOT_WRITE') . $aFolder->path, 'error' );
      }
      if ($aFolder->path === '/tmp/stripe/') {
        $application->enqueueMessage(JTEXT::_('STRIPE_TEMP_FOLDER_SYSTEM_TMP'), 'warning');
      }
    } else {
      $application->enqueueMessage(JTEXT::_('STRIPE_TEMP_SAVE_FIRST'), 'error' );
    }



    if ($value != sys_get_temp_dir() . '/stripe/')
      {$tempFolders[] = $this->getFolderInfo(sys_get_temp_dir() . '/stripe/');}
    if ($value != rtrim($jConfig->get('tmp_path'),'/') . '/stripe/')
    {  $tempFolders[] = $this->getFolderInfo(rtrim($jConfig->get('tmp_path'),'/') . '/stripe/');}

    $body = array();
    foreach($tempFolders as $tempFolder) {
      $status = $tempFolder->exists?($tempFolder->canWrite?'ok':'Read only'):JText::_('STRIPE_TEMP_NOT_EXISTS');
      $body[] = sprintf('<div class="folder %s %s">
        <span class="name">%s</span>
        <span class="status">%s</span></div>',
        ($tempFolder->path==$value?'default':''),
        ($tempFolder->canWrite?'ok':'error'),
        
        $tempFolder->path, 
        $status
      );
    }
    return join('',$body);
  }  

  private function loadLanguage()
	{
		$lang = JFactory::getLanguage();
		$lang->load('plg_payment_stripe', JPATH_PLUGINS . '/payment/stripe', null, false, true);
	}

}
