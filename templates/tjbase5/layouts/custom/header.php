
<header id="header" class="tjbase-header w-full">
	<div class="container">
		<?php
		if (($this->countModules('header-top-left')) || ($this->countModules('header-top-right'))) : ?>
		<div class="header-top">
			<?php if ($this->countModules('header-top-left')): ?>
				<div class="float-start">
					<div class="header-top-left">
						<jdoc:include type="modules" name="header-top-left" style="tjbase" />
					</div>
				</div>
			<?php endif; ?>
			<?php if ($this->countModules('header-top-right')): ?>
				<div class="header-top-right float-end d-flex">
					<jdoc:include type="modules" name="header-top-right" style="tjbase" />
				</div>
			<?php endif; ?>
			<div class="clearfix"></div>
		</div>
		<?php endif; ?>
	</div>
	<div class="container position-relative">
		<div class="logo-img d-inline-block me-xl-4 pt-xl-2">
			<a class="d-inline-block" href="/">
				<img class="d-none d-xl-block" width="170" height="auto" src="<?php echo $logoDesktop ?>" alt="logo"/>
				<img class="d-block d-xl-none" width="auto" height="auto" src="<?php echo $logoMobile ?>" alt="logo"/>
			</a>
		</div>

		<?php if ($this->countModules('header')): ?>
			<jdoc:include type="modules" name="header" style="tjbase" />
		<?php endif; ?>

		<?php if ($this->countModules('header-right')): ?>
			<div class="header-right float-end d-flex">
				<jdoc:include type="modules" name="header-right" style="tjbase" />
			</div>
		<?php endif; ?>
		<div class="clearfix"></div>
	</div>
</header>