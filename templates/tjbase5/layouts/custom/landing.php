<!--Content Page-->
<div class=" hide"></div>
<?php if($this->_type != 'error'): ?>
<div class="wrapper  tjBs3">
	

	<div id="un-message-component" class="un-tjbase-message" role="alert">
		<div class="container message-container">
			<jdoc:include type="message" />
		</div>
	</div>
	
	<!-- <?php if ($this->countModules('breadcrumb')): ?>
		<div id="breadcrumb" class="tjbase-breadcrumb" role="contentinfo">
			<div class="container">
				<div class="row">
					<jdoc:include type="modules" name="breadcrumb" style="tjbase" />
				</div>
			</div>
		</div>
	<?php endif; ?> -->
	
	<div id="mainbodyblock" class="">
		<div class="">
			<div id="mainbody" class="tjbase-mainbody ">
				<div id="maincontent" class=" col-xs-12 col-sm-12 pl-0">
					<?php if ($this->countModules('content-above')): ?>
						<div id="content-top" class="tjbase-content-top">
							<jdoc:include type="modules" name="content-above" style="tjbase" />
						</div>
					<?php endif; ?>
					
						<div id="content" class="tjbase-content">
							<jdoc:include type="component" />
						</div>
					
					<?php if ($this->countModules('content-below')): ?>
						<div id="content" class="tjbase-content-bottom px-10">
							<jdoc:include type="modules" name="content-below" style="tjbase"/>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
</div><!-- Wrapper Div Ends-->



<!--/Content Page-->

<?php else: ?>

<!--Error Page-->
<div class="wrapper tjbase-wrapper tjBs3">
	<header id="header" class="tjbase-header header-fix">
		<div class="container">
			<div class="header">
				<div class="logo tjbase-logo">
					<a href="<?php echo $siteUrl; ?>"><img src="<?php echo $primarylogoDesktop;?>" alt="<?php echo $sitename; ?>" class="primary-logo vertical-center img-logo"/></a>
				</div>
				<div class="hidden-xs hidden-sm ml-auto">
					<div class="tjbase-headertop">
						<jdoc:include type="modules" name="header-top" style="tjbase" />
					</div>
					<div class="tjbase-headermenu">
						<jdoc:include type="modules" name="header-top-menu" style="tjbase" />
					</div>
				</div>
				
				<div class="li-inline-block ml-auto">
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
						<jdoc:include type="modules" name="footer" style="tjbase" />
					</div>
				</div>
			</div>
		<?php endif; ?>
		<?php if ($this->countModules('copyright')): ?>
			<footer id="copyright" class="tjbase-copyright" role="contentinfo">
				<div class="container">
					<div class="row">
						<jdoc:include type="modules" name="copyright" style="tjbase" />
					</div>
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
	<?php endif; ?>
</div>
<?php endif; ?>
<!--/Error Page-->
<style>
	.sp-page-builder .page-content #section-id-1620835131359 {
    padding-top: 0px;
    padding-right: 0px;
    padding-bottom: 0px;
	}
	#sppb-addon-1728819575514 {
		height:100vh;
		width: 58.333333vw;
	}
	/* .ornament img {
		position: absolute;
    max-width: 100%;
    top: 80vh;
    right: 93px;
		
	} */

	</style>