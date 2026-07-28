<?php
/**
 * @version    SVN: <svn_id>
 * @package    JTicketing
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2017 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later.
 */

 if (JVERSION < '4.0.0')
 {
     echo $this->loadTemplate('pin_bs3');
 }
 else
 {
     echo $this->loadTemplate('pin_bs5');
 }





