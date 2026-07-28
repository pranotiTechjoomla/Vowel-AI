<?php 

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

$app   = Factory::getApplication();
$input = $app->getInput();
$sitename = htmlspecialchars($app->get('sitename'), ENT_QUOTES, 'UTF-8'); 

HTMLHelper::_('stylesheet','media/system/css/fields/calendar.min.css');
HTMLHelper::script('media/system/js/fields/calendar-locales/date/gregorian/date-helper.min.js');
HTMLHelper::script('media/system/js/fields/calendar.min.js');

// Logo file or site title param
if ($this->params->get('logoDesktop')) {
    $logo = HTMLHelper::_('image', Uri::root(false) . htmlspecialchars($this->params->get('logoDesktop'), ENT_QUOTES), $sitename, ['loading' => 'eager', 'decoding' => 'async'], false, 0);
}

if ($this->params->get('logoDesktop')) {
    $errorLogo = HTMLHelper::_('image', Uri::root(false) . htmlspecialchars($this->params->get('logoDesktop'), ENT_QUOTES), $sitename, ['loading' => 'eager', 'decoding' => 'async', 'class' => 'primary-logo vertical-center img-logo'], false, 0);
}

?> 
<!--Content Page-->
<div class="tj-overlay d-none"></div>
<?php if($this->_type != 'error'): ?>
<div class="wrapper tjbase-wrapper tjBs3">
	<header id="header" class="tjbase-header header-fix" style="background-color: #fafafa;">
		<div class="container-fluid">
			<div class="header">
				<div class="logo tjbase-logo">
					<a href="<?php echo $siteUrl; ?>">
					<?php echo $logo; ?>
					</a>
				</div>
				<div class="ml-auto">
					<div class="tjbase-headertop">
						<jdoc:include type="modules" name="header-top" style="tjbase5" />
					</div>
					<div class="tjbase-headermenu d-flex align-center">
						<jdoc:include type="modules" name="header-top-menu" style="tjbase5" />
					</div>
				</div>
				
				<div class="li-inline-block ml-xs-auto">
					<ul class="list-unstyled m-0 d-inline-flex">
						<li>
							<jdoc:include type="modules" name="header-right-menu" style="tjbase5" />
						</li>
					</ul>
				</div>
				<!-- /Icons and login / logout div -->
			</div>
		</div>
	</header>

	<div id="un-message-component" class="un-tjbase-message" role="alert">
		<div class="container message-container">
			<jdoc:include type="message" />
		</div>
	</div>
	
	<?php if ($this->countModules('breadcrumb')): ?>
		<div id="breadcrumb" class="tjbase-breadcrumb d-none" role="contentinfo">
			<div class="container">
				<div class="row">
					<jdoc:include type="modules" name="breadcrumb" style="tjbase5" />
				</div>
			</div>
		</div>
	<?php endif; ?>
	<?php if ($this->countModules('banner')): ?>
		<div id="banner" class="tjbase-breadcrumb" role="contentinfo">
					<jdoc:include type="modules" name="banner" style="tjbase5" />
		</div>
	<?php endif; ?>
	<?php if ($this->countModules('tjbase5-banner2')): ?>
		<div id="tjbase5-banner2" class="tjbase5-banner2 " role="contentinfo">
			<div class="container">
				<div class="row">
					<jdoc:include type="modules" name="tjbase5-banner2" style="tjbase5" />
				</div>
			</div>
		</div>
	<?php endif; ?>
	<?php if ($this->countModules('tjbase5-banner4')): ?>
		<div id="tjbase5-banner4" class="tjbase5-banner4" role="contentinfo">
			<div class="container">
				<div class="row">
					<jdoc:include type="modules" name="tjbase5-banner4" style="tjbase5" />
				</div>
			</div>
		</div>
	<?php endif; ?>
	<?php if ($this->countModules('below-banner')): ?>
		<div id="below-banner" class="below-banner " role="contentinfo">
			<div class="container">
				<div class="row">
					<jdoc:include type="modules" name="below-banner" style="tjbase5" />
				</div>
			</div>
		</div>
	<?php endif; ?>
	
	<div id="mainbodyblock" class="tjbase-mainbodyblock">
		<div class="container">
			<div id="mainbody" class="tjbase-mainbody pb-30">
				<div id="maincontent" class="pb-30 col-xs-12 col-sm-12">
					<?php if ($this->countModules('content-above')): ?>
						<div id="content-top" class="tjbase-content-top">
							<jdoc:include type="modules" name="content-above" style="tjbase5" />
						</div>
					<?php endif; ?>
					
						<div id="content" class="tjbase-content">
							<jdoc:include type="component" />
						</div>
					
						<?php if ($this->countModules('content-below')): ?>
						<div id="content" class="tjbase-content-bottom">
						<h3 class="highlight-line">Simplified learning, gain expertise.</h3>
							<jdoc:include type="modules" name="content-below" style="tjbase5"/>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
</div><!-- Wrapper Div Ends-->

<div class="footer-wrapper">
  <div class="container">
	 <div class="row">
	   <div class="col-md-8 footer-heading">
		<h3 >Simplified learning, anywhere</h3>
	   </div>
	  <div class="col-md-4 footer-right-img">
	    <img src="<?php echo JURI::root();?>images/Group_62.png">
	  </div>
   </div>  
  </div>
	<?php if ($this->countModules('footer')): ?>
		<div id="footer" class="tjbase-footer" role="contentinfo">
			<div class="container">
				<jdoc:include type="modules" name="footer" style="tjbase5" />
			</div>
		</div>
	<?php endif; ?>
	
	<?php if ($this->countModules('copyright')): ?>
		<footer id="copyright" class="tjbase-copyright" role="contentinfo">
			<div class="container">
				<jdoc:include type="modules" name="copyright" style="tjbase5" />
			</div>
		</footer>
	<?php endif; ?>
	
	<?php if ($this->countModules('debug')): ?>
		<div id="debug" class="tjbase-debug hide hidden">
			<jdoc:include type="modules" name="debug" style="tjbase5" />
		</div>
	<?php endif; ?>
	
</div>

<!--/Content Page-->

<?php else: ?>

<!--Error Page-->
<div class="wrapper tjbase-wrapper tjBs3">
	<header id="header" class="tjbase-header header-fix">
		<div class="container">
			<div class="header">
				<div class="logo tjbase-logo">
					<a href="<?php echo $siteUrl; ?>">
						<?php echo $errorLogo; ?>
					</a>
				</div>
				<div class="hidden-xs hidden-sm ml-auto">
					<div class="tjbase-headertop">
						<jdoc:include type="modules" name="header-top" style="tjbase5" />
					</div>
					<div class="tjbase-headermenu">
						<jdoc:include type="modules" name="header-top-menu" style="tjbase5" />
					</div>
				</div>
				
				<div class="li-inline-block ml-auto">
					<ul class="list-unstyled m-0 d-inline-flex">
						<li>
							<jdoc:include type="modules" name="header-right-menu" style="tjbase5" />
						</li>
					</ul>
				</div>
				<!-- /Icons and login / logout div -->
			</div>
		</div>
	</header>
	
	<div class="blank"></div>
	<div id="mainbodyblock" class="tjbase-mainbodyblock">
		<div class="container-fluid">
			<div id="mainbody" class="row tjbase-mainbody" >
				<section class="error_section">
					<p class="error_section_subtitle">Oops Page is not available !
					</p>
					<p class="error_section_subtitle"><?php echo $this->error->getMessage(); ?>
					</p>

					<?php
						$errorCode = $this->error->getCode() != '404' ? '500' : $this->error->getCode();
					?>

					<p><?php echo $errorCode; ?></p>
					<h1 class="error_title"><?php echo $errorCode; ?></h1>
					<a class="btn btn-default" href="#">Back to home</a>
				</section>
			</div>
		</div>
	</div>
	<?php 
		$modulesFooter = JModuleHelper::getModules( 'footer' );
		$attribsFooter['style'] = 'tjbase';
		$modulesCopyright = JModuleHelper::getModules( 'copyright' );
		$attribsCopyright['style'] = 'tjbase';
		if ($modules): ?>
		<div class="footer-wrapper">
		<?php if ($this->countModules('footer')): ?>
			<div id="footer" class="tjbase-footer" role="contentinfo">
				<div class="container">
					<div class="row">
						<jdoc:include type="modules" name="footer" style="tjbase5" />
					</div>
				</div>
			</div>
		<?php endif; ?>
		<?php if ($this->countModules('copyright')): ?>
			<footer id="copyright" class="tjbase-copyright" role="contentinfo">
				<div class="container">
					<div class="row">
						<jdoc:include type="modules" name="copyright" style="tjbase5" />
					</div>
				</div>
			</footer>
		<?php endif; ?>
		<?php if ($this->countModules('debug')): ?>
			<div id="debug" class="tjbase-debug hide hidden">
				<jdoc:include type="modules" name="debug" style="tjbase5" />
			</div>
		<?php endif; ?>
		</div>
	<!--/Content Page-->
	<?php endif; ?>
</div>
<?php endif; ?>
<!--/Error Page-->
