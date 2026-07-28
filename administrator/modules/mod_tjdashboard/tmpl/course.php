<div class="module  row-fluid training-progress-section">
	<div class=" ">
		<div class="upcoming-training-block ">
			<div>
				<div class="span3 upcoming-classroom-block"><?php echo $heading; ?></div>
				<div class="span9 using-internet-block">
					<div class="row-fluid">
						<div id="myCarousel<?php echo $module_count; ?>" class="carousel slide" data-ride="carousel">
							<div class="carousel-inner">
								<?php
									
								$i = 1;
								foreach($result as $courseid => $course)
								{
									$value_occurrence = $course['value_occurrence'];
									$complete_count = $course['complete_count'];
									
									if ($course['value_occurrence'] != 0) {
										$percent = ($course['complete_count'] / $course['value_occurrence']) * 100;
									} else {
										// Handle division by zero error
										$percent = 0; // or any other suitable value or error handling mechanism
									}

									$percent  = floor($percent);

									if ($i == 1)
									{
										$active = "active";
									}
									else
									{
										$active = "";
									} ?>
									<div class= "<?php echo 'item '.$active; ?> ">
										<ul style="display:inline-block;">
											<li class="learning-content-title" title="<?php echo $course['title']; ?>"><?php echo $course['title']; ?></li>
											<li class="learning-visitor "><img src="../administrator/templates/vowel/images/profile.png" alt="" ><span class="count-text"><?php echo $value_occurrence.' ' ;
												if($value_occurrence == 1)
												{
													echo JText::_('MOD_TJDASHBOARD_USER_ENROLLED');
												}
												else
												{
													echo JText::_('MOD_TJDASHBOARD_USERS_ENROLLED');
												} ?></span>
											</li>
											<li class="learning-visitor "><img src="../administrator/templates/vowel/images/msg.png" alt="" ><span class="count-text"><?php echo $complete_count.' ' ;
												if($complete_count == 1)
												{
													echo JText::_('MOD_TJDASHBOARD_USER_COMPLETED');
												}
												else
												{
													echo JText::_('MOD_TJDASHBOARD_USERS_COMPLETED');
												} ?>
												</span>
											</li>
										</ul>
										<div class="progressDiv" >
											<div class="statChartHolder">
												<div class="progress-pie-chart progress-pie-chart-<?php echo $i.'-'.$module->id; ?>" data-percent="<?php echo $percent; ?>"><!--Pie Chart -->
													<div class="ppc-progress">
														<div class="ppc-progress-fill ppc-progress-fill-<?php echo $i.'-'.$module->id; ?>"></div>
													</div>
													<div class="ppc-percents ppc-percents-<?php echo $i.'-'.$module->id; ?>">
														<div class="pcc-percents-wrapper">
															<span>%</span>
														</div>
													</div>
												</div><!--End Chart -->
											</div>
										</div>
									</div>
						<?php
								$i++;
								}
?>
								<!-- Left and right controls -->
							</div>
							<a class="left carousel-control" href="#myCarousel<?php echo $module_count; ?>" data-slide="prev">
								<span class="sr-only"><img src="../images/prev.png" alt=""></span>
							</a>
							<a class="right carousel-control" href="#myCarousel<?php echo $module_count; ?>" data-slide="next">
								<span class="sr-only"><img src="../images/next.png" alt=""></span>
							</a>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
<style>


</style>
<!--<script src="http://cdnjs.cloudflare.com/ajax/libs/jquery/2.1.3/jquery.min.js"></script>-->
<script>
	jQuery('document').ready(function(){
		var count = <?php echo $i; ?>;
		for(i=1; i<=count; i++)
		{
			var $ppc = jQuery('.progress-pie-chart-'+i+'-'+<?php echo $module->id; ?>);
			percent = parseInt($ppc.data('percent'));
			deg = 360*percent/100;
			if (percent > 50) {
				$ppc.addClass('gt-50');
			}
			jQuery('.ppc-progress-fill-'+i+'-'+<?php echo $module->id; ?>).css('transform','rotate('+ deg +'deg)');
			jQuery('.ppc-percents-'+i+'-'+<?php echo $module->id; ?>+' span').html(percent+'%');
		}
    });
</script>
