<footer>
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
		<div class="copyright">
			<div class="container px-3 py-2 px-sm-0 py-sm-3">
				<jdoc:include type="modules" name="copyright" style="tjbase" />
			</div>
		</div>
	<?php endif; ?>
</footer>