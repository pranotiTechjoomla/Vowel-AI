<?php 

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

$app   = Factory::getApplication();
$input = $app->getInput();
$sitename = htmlspecialchars($app->get('sitename'), ENT_QUOTES, 'UTF-8'); 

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
<div class="wrapper tjbase-wrapper tjBs3">
	<header id="header" class="tjbase-header header-fix" style="background-color: #fff;">
		<div class="container-fluid">
			<div class="header">
				<div class="logo tjbase-logo">
					<a href="<?php echo $siteUrl; ?>">
					<?php echo $errorLogo; ?>
					</a>
				</div>
				<div class="ml-auto">
					<div class="tjbase-headertop">
						<jdoc:include type="modules" name="header-top" style="tjbase" />
					</div>
					<div class="tjbase-headermenu d-flex align-center">
						<jdoc:include type="modules" name="header-top-menu" style="tjbase" />
					</div>
				</div>
				
				<div class="li-inline-block ml-xs-auto">
					<ul class="list-unstyled m-0 d-inline-flex">
						<li>
							<jdoc:include type="modules" name="header-right-menu" style="tjbase" />
						</li>
					</ul>
				</div>
				<!-- /Icons and login / logout div -->
			</div>
		</div>
	</header>

	<div id="un-message-component" class="un-tjbase-message" role="alert">
		<div class="container-fluid message-container">
			<jdoc:include type="message" />
		</div>
	</div>
	
	<?php if ($this->countModules('breadcrumb')): ?>
		<div id="breadcrumb" class="tjbase-breadcrumb" role="contentinfo">
			<div class="container-fluid">
				<div class="row">
					<jdoc:include type="modules" name="breadcrumb" style="tjbase" />
				</div>
			</div>
		</div>
	<?php endif; ?>
	
	<div id="mainbodyblock" class="tjbase-mainbodyblock">
		<div class="container-fluid">
			<div id="mainbody" class="tjbase-mainbody pb-30">
				<div id="maincontent" class="pb-30 col-xs-12 col-sm-12">
					<div id="content-top" class="tjbase-content-top">
						<jdoc:include type="modules" name="content-top" style="tjbase" />
					</div>
					<div id="content" class="tjbase-content">
						<jdoc:include type="component" />
					</div>
				</div>
			</div>
		</div>
	</div>
</div><!-- Wrapper Div Ends-->
<div class="footer-wrapper">
	<?php if ($this->countModules('footer')): ?>
		<div id="footer" class="tjbase-footer" role="contentinfo">
			<div class="container-fluid">
				<jdoc:include type="modules" name="footer" style="tjbase" />
			</div>
		</div>
	<?php endif; ?>
	<?php if ($this->countModules('copyright')): ?>
		<footer id="copyright" class="tjbase-copyright" role="contentinfo">
			<div class="container-fluid">
				<jdoc:include type="modules" name="copyright" style="tjbase" />
			</div>
		</footer>
	<?php endif; ?>
	<?php if ($this->countModules('debug')): ?>
		<div id="debug" class="tjbase-debug hide hidden">
			<jdoc:include type="modules" name="debug" style="tjbase" />
		</div>
	<?php endif; ?>
</div>
<!--/Content Page-->
