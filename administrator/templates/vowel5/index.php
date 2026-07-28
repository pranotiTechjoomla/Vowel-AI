<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  Templates.isis
 * @copyright   Copyright (C) 2005 - 2015 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @since       3.0
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Helper\ModuleHelper;

$app             = Factory::getApplication();
$doc             = Factory::getDocument();
$lang            = Factory::getLanguage();
$this->language  = $doc->language;
$this->direction = $doc->direction;
$input           = $app->input;
$user            = Factory::getUser();
HTMLHelper::_('jquery.framework');
$doc = Factory::getDocument();

// Add JavaScript Frameworks
HTMLHelper::_('bootstrap.framework');
//$doc->addScript('https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js');
//$doc->addScript($this->baseurl . '/templates/' . $this->template . '/js/bootstrap.min.js');

// Load template.js
$doc->addScript($this->baseurl . '/templates/' . $this->template . '/js/template.js');

// Load custom.js
$doc->addScript($this->baseurl . '/templates/' . $this->template . '/js/custom.js');

// Load custom.css
$file = 'templates/' . $this->template . '/css/custom.css';
// Load version5 bootstrap.min.css
$file2 = 'templates/' . $this->template . '/css/bootstrap.min.css';
// Load artficier.css
$file1 = 'templates/' . $this->template . '/css/artficier.css';


// Add Stylesheets
$doc->addStyleSheet($this->baseurl . '/templates/' . $this->template . '/css/template' . ($this->direction == 'rtl' ? '-rtl' : '') . '.css');

if (is_file($file))
{
	$doc->addStyleSheet($file);
}

if (is_file($file1))
{
	$doc->addStyleSheet($file1);
}

if (is_file($file2))
{
	$doc->addStyleSheet($file2);
}
// Load specific language related CSS
$file = 'language/' . $lang->getTag() . '/' . $lang->getTag() . '.css';

// Detecting Active Variables
$option   = $input->get('option', '');
$view     = $input->get('view', '');
$layout   = $input->get('layout', '');
$task     = $input->get('task', '');
$itemid   = $input->get('Itemid', '');
$sitename = htmlspecialchars($app->get('sitename', ''), ENT_QUOTES, 'UTF-8');
$cpanel   = ($option === 'com_cpanel');

$hidden = Factory::getApplication()->input->get('hidemainmenu');
$showSubmenu          = false;
$this->submenumodules = ModuleHelper::getModules('left-sidebar');

foreach ($this->submenumodules as $submenumodule)
{
	$output = ModuleHelper::renderModule($submenumodule);

	if (strlen($output))
	{
		$showSubmenu = true;
      	break;
	}
}

// Template Parameters
$displayHeader = $this->params->get('displayHeader', '1');
$statusFixed   = $this->params->get('statusFixed', '1');
$stickyToolbar = $this->params->get('stickyToolbar', '1');

	function colorIsLight($color)
	{
		$r = hexdec(substr($color, 1, 2));
		$g = hexdec(substr($color, 3, 2));
		$b = hexdec(substr($color, 5, 2));
		$yiq = (($r * 299) + ($g * 587) + ($b * 114)) / 1000;

		return $yiq >= 200;
	}

?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="<?php echo $this->language; ?>" lang="<?php echo $this->language; ?>"
dir="<?php echo $this->direction; ?>">
<head>
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<meta http-equiv="X-UA-Compatible" content="IE=edge" />
	<jdoc:include type="head" />

	<!-- Template color -->
	<?php if ($this->params->get('templateColor')) : ?>
		<style type="text/css">
			.navbar-inner, .navbar-inverse .navbar-inner, .dropdown-menu li > a:hover, .dropdown-menu .active > a, .dropdown-menu .active > a:hover, .navbar-inverse .nav li.dropdown.open > .dropdown-toggle, .navbar-inverse .nav li.dropdown.active > .dropdown-toggle, .navbar-inverse .nav li.dropdown.open.active > .dropdown-toggle, #status.status-top {
				background: <?php echo $this->params->get('templateColor'); ?>;
			}
		</style>
	<?php endif; ?>
	<!-- Template header color -->
	<?php if ($displayHeader && $this->params->get('headerColor')) : ?>
		<style type="text/css">
			.header {
				background: <?php echo $this->params->get('headerColor'); ?>;
			}
		</style>
	<?php endif; ?>

	<!-- Sidebar background color -->
	<?php if ($this->params->get('sidebarColor')) : ?>
		<style type="text/css">
			.nav-list > .active > a, .nav-list > .active > a:hover {
				background: <?php echo $this->params->get('sidebarColor'); ?>;
			}
		</style>
	<?php endif; ?>

	<!-- Link color -->
	<?php if ($this->params->get('linkColor')) : ?>
		<style type="text/css">
			a, .j-toggle-sidebar-button
			{
				color: <?php echo $this->params->get('linkColor'); ?>;
			}
		</style>
	<?php endif; ?>

	<!--[if lt IE 9]>
	<script src="<?php echo JUri::root(true); ?>/media/jui/js/html5.js"></script>
	<![endif]-->

	<script src="https://unpkg.com/driver.js/dist/driver.min.js"></script>
	<link rel="stylesheet" href="https://unpkg.com/driver.js/dist/driver.min.css">
	<link rel="stylesheet" type="text/css" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.5.0/css/font-awesome.min.css">
	<link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
</head>
<body id="my-div" class="admin <?php echo $option . ' view-' . $view . ' layout-' . $layout . ' task-' . $task . ' itemid-' . $itemid; ?>">
         <!-- Header -->
         <?php if ($displayHeader) : ?>
         <?php endif; ?>
         <?php if ((!$statusFixed) && ($this->countModules('status'))) : ?>
         <!-- Begin Status Module -->
         <div id="status" class="navbar status-top hidden-phone">
            <div class="btn-toolbar">
               <jdoc:include type="modules" name="status" style="no" />
            </div>
            <div class="clearfix"></div>
         </div>
         <!-- End Status Module -->
         <?php endif; ?>
         <?php if (!$cpanel) : ?>
         <!-- Subheader -->

         <?php else : ?>
         <?php endif; ?>
         <!-- container-fluid -->
		<div id="wrapper">
        <div class="container-fluid ">
			<section id="content">
            <!-- Begin Content -->
            <div class="row main-container">
               <?php if ($showSubmenu) : ?>

               <div class="col-md-2 col-sm-12 vertical-sidebar inner-scroll" id="vertical-sidebar">
					<div class="row main-header">
						<div class="header-logo">
							<div class="module top-right-menu">
								<!-- Logo image -->
								<?php 
								if ($this->params->get('logoFile')) : ?>
										<div class="header-left logo-main">
											<a href="index.php">
											<img src="<?php echo $logo = JUri::root() . $this->params->get('logoFile'); ?>" alt="<?php echo $sitename . JText::_(" Logo");?>">
											</a>
										</div>
								<?php endif;?>
								
								<!-- Logo Collapse image -->
								<?php 
								if ($this->params->get('logoCollapseFile')) : ?>
										<div class="header-left logo-collapse hidden">
											<a href="index.php">
											<img class="img-fluid" src="<?php echo $logo = JUri::root() . $this->params->get('logoCollapseFile'); ?>" alt="<?php echo $sitename . JText::_(" Logo Collapse image ");?>">
											</a>
										</div>
								<?php endif;?>
							</div>
						</div>
					</div>

					<!-- <jdoc:include type="modules" name="left-sidebar" style="none" /> -->
					<div id="sidebar-wrapper" class="sidebar-wrapper sidebar-menu" <?php echo $hiddenMenu ? 'data-hidden="' . $hiddenMenu . '"' : ''; ?>>
						<div id="sidebarmenu" class="sidebar-sticky">
						<div class="sidebar-toggle item item-level-1">
							<a id="menu-collapse" href="#" aria-label="<?php echo Text::_('JTOGGLE_SIDEBAR_MENU'); ?>">
								<span id="menu-collapse-icon" class="<?php echo $sidebarState === 'closed' ? 'icon-toggle-on' : 'icon-toggle-off'; ?> icon-fw" aria-hidden="true"></span>
								<span class="sidebar-item-title"><?php echo Text::_('JTOGGLE_SIDEBAR_MENU'); ?></span>
							</a>
						</div>
							<jdoc:include type="modules" name="left-sidebar" style="none" />
						</div>
					</div>
				</div>

               <div class="<?php if ($this->countModules('right-sidebar')) {echo "col-md-8 col-sm-12"; }else{echo "col-md-10 col-sm-12";}?> main-content" id="main-content">
                  <div class="lms-sidebar-toggle-btn"><img title="Hide/ Show Menus" src="../administrator/templates/vowel5/images/icons/arrow-open.png" alt="Hide/ Show Menus">
                  </div>
                  
					<!-- Top Navigation -->
					<div class="row main-header bg-white">
					    <div class="col-md-4 text-left pt-10">
						   <jdoc:include type="modules" name="header-right-menu" style="no" />
						</div>
						<div class="col-md-8 text-right pt-15 pb-10 log-out top-right-links">
						   <jdoc:include type="modules" name="header-left-menu" style="no" />
						</div>
					</div>
	 
                  <div class="row visited-block pt-15">
                     <div class="col-md-12">
                        <jdoc:include type="modules" name="vowel5-content-above1" style="none" />
                     </div>
                  </div>
                <div class="main-block">
                  <div class="row">
   					  <a class="btn btn-subhead d-none" data-toggle="collapse" data-target=".subhead-collapse">Toolbar
   					  <span class="icon-wrench"></span></a>
   					 <div class="subhead-collapse collapse">
   						<div class="subhead">
   							    <div id="container-collapse" class="container-collapse"></div>
   							    <div class="row">
   								     <div class="col-md-12 toolbar">
   									   <jdoc:include type="modules" name="toolbar" style="none" />
   								     </div>
   							   </div>
   						</div>
   					</div>
   				</div>
					   	   <?php if (!$cpanel) : ?>
            <?php // Subheader ?>
            <?php HTMLHelper::_('bootstrap.collapse', '.toggler-toolbar'); ?>
            <button class="navbar-toggler toggler-toolbar toggler-burger collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#subhead-container" aria-controls="subhead-container" aria-expanded="false" aria-label="<?php echo Text::_('TPL_ATUM_TOOLBAR'); ?>">
                <span class="toggler-toolbar-icon"></span>
            </button>
            <div id="subhead-container" class="subhead">
                <div class="row">
                    <div class="col-md-12">
                        <jdoc:include type="modules" name="toolbar" style="none" />
                    </div>
                </div>
            </div>
        <?php endif; ?>
					 <?php if ($cpanel){?>
                     <div class="row details-module-block">
                        <jdoc:include type="modules" name="vowel5-middle-top-content" style="none" />
                     </div>
                     <div class="row">
                        <jdoc:include type="modules" name="content-middle" style="none" />
                     </div>
                     <div class="row course-completion-section">
                        <div class="col-md-6 showenrollment">
                           <jdoc:include type="modules" name="middle-left-content" style="none" />
                        </div>
                        <div class="col-md-6 showenrollment1">
                           <jdoc:include type="modules" name="middle-right-content" style="none" />
                        </div>
						<div class="col-md-12 my-module" style="display: none;">
                           <jdoc:include type="modules" name="mod_youtube_search" style="none"/>
                        </div>
						<div class="col-md-12 course-journey" style="display: none;">
                           <jdoc:include type="modules" name="mod_journey_manager" style="none"/>
                        </div>
                     </div>
                     <?php } ?>
                     <?php else : ?>
                     <div class="col-md-12">
                        <?php endif; ?>
   					<jdoc:include type="message" />
                        <?php
                           // Show the page title here if the header is hidden
							if (!$displayHeader) : ?>
                        <h1 class="content-title"><?php echo HTMLHelper::_('string.truncate', $app->JComponentTitle, 0, false, false); ?></h1>
                        <?php endif; ?>
                        <jdoc:include type="component" />
                        <jdoc:include type="modules" name="content-below" style="none" />
                     </div>
                     <div class="clearfix"></div>
                  </div>
   				<?php if ($this->countModules('right-sidebar')) : ?>
				  <div class="col-md-12">
                     <jdoc:include type="modules" name="right-sidebar" style="none" />
                  </div>
				   <?php endif; ?>
			   </div>
               <?php if ($this->countModules('bottom')) : ?>
               <jdoc:include type="modules" name="bottom" style="xhtml" />
               <?php endif; ?>
               <!-- End Content -->
			</section>
			<?php if (!$this->countModules('status') || (!$statusFixed && $this->countModules('status'))) : ?>
			<?php endif; ?>
		</div>
		</div>
         <!--/row-fluid-->
         <?php if (($statusFixed) && ($this->countModules('status'))) : ?>
         <!-- Begin Status Module -->
         <!-- End Status Module -->
         <?php endif; ?>
         <?php if ($stickyToolbar) : ?>
         <?php endif; ?>
        <footer class="footer">
            <p align="center" class="mt-10">
               <jdoc:include type="modules" name="footer" style="no" />
			   &copy; <?php echo $sitename; ?> <?php echo date('Y'); ?>
			</p>
            <!--chatbot-->
            <!--<div class="chatbot-section">
                <img src="https://vowel5.vowel.work/images/chat.png" style="width:20px" class="chatbot-trigger" onclick="openChatbot()" />
                
                <iframe src="https://vowel5.vowel.work/administrator/chatbi.php" id="chatbotFrame" class="chatbot-frame"></iframe>
            </div>-->
            <div class="chatbot-section">
                <img src="https://vowel5.vowel.work/images/chat-pattern.png" style="width:20px" class="chatbot-trigger" onclick="openChatbot()" alt="Chat">

                <!-- WRAPPER (this is the key missing part) -->
                <div id="chatbotWrapper" class="chatbot-iframe-wrapper">
                    <iframe src="https://vowel5.vowel.work/administrator/chatbi.php"
                            id="chatbotFrame"
                            class="chatbot-frame">
                    </iframe>
                </div>
            </div>
           <!--chatbot-->
        </footer>
                 <script type="text/javascript" nonce="{place_your_nonce_value_here}" src="https://desk.zoho.in/portal/api/web/inapp/39171000000552003?orgId=60008437203" defer > </script>           
</body>
</html>

 <script>
//     document.addEventListener("DOMContentLoaded", function () {
//     var showModuleLink = document.getElementById("show-module-link");
//     var showDashboard = document.getElementById("show-dashboard-link");
//     var module = document.querySelector(".my-module");
// 	var courseJourney = document.querySelector(".course-journey");
//     var detailsModule = document.querySelector(".details-module-block");
//     var enrollModule = document.querySelector(".showenrollment");
//     var enrollModule1 = document.querySelector(".showenrollment1");

//     function showModule() {
//         module.style.display = "block";
//         enrollModule.style.display = "none";
// 		enrollModule1.style.display = "none";
// 		detailsModule.style.display = "none";
//         localStorage.setItem("moduleState", "visible");
//     }

//     function hideModule() {
//         module.style.display = "none";
//         enrollModule.style.display = "block";
// 		enrollModule1.style.display = "block";
// 		detailsModule.style.display = "block";
//         localStorage.setItem("moduleState", "hidden");
//     }

//     showModuleLink.addEventListener("click", function (event) {
//         event.preventDefault();
//         showModule();
//     });

//     showDashboard.addEventListener("click", function (event) {
//         event.preventDefault();
//         hideModule();
//     });

//     // Initial module state based on localStorage
//     var moduleState = localStorage.getItem("moduleState");

//     if (moduleState === "visible") {
//         showModule();
//     } else {
//         hideModule();
//     }
// });


 </script>


<script>
    document.addEventListener("DOMContentLoaded", function () {
        //var showModuleLink = document.getElementById("show-module-link");
        //var showDashboard = document.getElementById("show-dashboard-link");
        var showCourseJourneyLink = document.getElementById("show-course-journey-link"); 
        var module = document.querySelector(".my-module");
        var courseJourney = document.querySelector(".course-journey");
        var detailsModule = document.querySelector(".details-module-block");
        var enrollModule = document.querySelector(".showenrollment");
        var enrollModule1 = document.querySelector(".showenrollment1");

        const queryString = window.location.search;
	    const urlParams = new URLSearchParams(queryString);

        if(urlParams.get('subnav') == 'youtube' || urlParams.get('course_title'))
        {
            showModule();
        }
        else if(urlParams.get('subnav') == 'dashwidgets')
        {
            hideModule();
        }
        else if(urlParams.get('subnav') == 'courseJourney')
        {
            showCourseJourney();
        }

        function showModule() {
            module.style.display = "block";
            courseJourney.style.display = "none";
            enrollModule.style.display = "none";
            enrollModule1.style.display = "none";
            detailsModule.style.display = "none";
            localStorage.setItem("visibleSection", "module");
        }

        function hideModule() {
            module.style.display = "none";
            courseJourney.style.display = "none";
            enrollModule.style.display = "block";
            enrollModule1.style.display = "block";
            detailsModule.style.display = "block";
            localStorage.setItem("visibleSection", "dashboard");
        }

        function showCourseJourney() {
            module.style.display = "none";
            courseJourney.style.display = "block";
            enrollModule.style.display = "none";
            enrollModule1.style.display = "none";
            detailsModule.style.display = "none";
            localStorage.setItem("visibleSection", "courseJourney");
        }

        // showModuleLink.addEventListener("click", function (event) {
        //     event.preventDefault();
        //     showModule();
        // });

        // showDashboard.addEventListener("click", function (event) {
        //     event.preventDefault();
        //     hideModule();
        // });

        showCourseJourneyLink.addEventListener("click", function (event) {
            event.preventDefault();
            showCourseJourney();
        });

        // Initial state based on localStorage
        var visibleSection = localStorage.getItem("visibleSection");

        if (visibleSection === "module") {
            showModule();
        } else if (visibleSection === "courseJourney") {
            showCourseJourney();
        } else {
            hideModule();
        }
    });
</script>
<!--script for chatbot-->
<script>
function openChatbot() {
    document.getElementById('chatbotWrapper').classList.add('open');
}

function closeChatbot() {
    document.getElementById('chatbotWrapper').classList.remove('open');
}
</script>
<!--script for chatbot-->

<style>
	.my-module {
    	display: none;
	}
	.course-journey {
    	display: none;
	}
	.showenrollment {
		display: block;
	}
	.showenrollment1 {
		display: block;
	}

/* for chatbot */
    /* .chatbot-frame {
    position: fixed;
    bottom: 0;
    right: 0;
    width: 30%;
    height: 98%;
    border: none;
    z-index: 9999;
    display: none;
} */

.chatbot-section {
    position: fixed;
    right: 20px;
    bottom: 100px;
}
.footer{
    position:relative;
}

.chatbot-iframe-wrapper {
  position: fixed;
    bottom: 30px;
    right: 16px;

    width: 31vw;     
    height: 868px;

    max-height: calc(100dvh - 32px); 

    border-radius: 16px;
    background: #fff;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.18);
    z-index: 9999;
    display: none;
    overflow: hidden;
}

.chatbot-iframe-wrapper iframe{
    width:100%;
    height:100%;
}

.chatbot-iframe-wrapper.open {
    display: block;
}



/* Image becomes button */
.chatbot-trigger {
    width: 60px !important;
    height: 60px;

    padding: 16px;
    background: linear-gradient(135deg, #ffffff, #0a3380);
    border-radius: 50%;

    box-shadow: 0 14px 36px rgba(0, 0, 0, 0.25);
    cursor: pointer;

    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

/* Icon sizing */
.chatbot-trigger {
    object-fit: contain;
}

/* Hover effect */
.chatbot-trigger:hover {
    transform: scale(1.15) rotate(8deg);
    box-shadow: 0 20px 48px rgba(0, 0, 0, 0.35);
}

/* Pulse animation */
@keyframes chatPulse {
    0% {
        transform: scale(1);
        box-shadow: 0 14px 36px rgba(37, 99, 235, 0.45);
    }
    50% {
        transform: scale(1.08);
        box-shadow: 0 22px 52px rgba(37, 99, 235, 0.65);
    }
    100% {
        transform: scale(1);
    }
}

.chatbot-trigger {
    animation: chatPulse 3s infinite;
}
/* for chatbot */
</style>
