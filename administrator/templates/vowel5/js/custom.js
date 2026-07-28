
//code for collapsible submenu of left sidebar

	jQuery(function() {
		jQuery('.has-arrow').on('click', function() {
		//jQuery('.icon', this).toggleClass('icon-chevron-down').toggleClass('icon-chevron-up');
		var jQuerythis = jQuery(this);
		jQuerythis.next().slideToggle();
	});

	/*Get Current URL*/
	var currentUrl = 'index.php'+window.location.search;
	/* Add Class active-menu to current menu in sidebar*/
	jQuery("a[href='"+currentUrl+"']").addClass("active-menu");
	/* Keep current page highlighted*/
	jQuery(".active-menu").parents('ul').show().siblings('a').children('.icon').removeClass('icon-chevron-down1').addClass('icon-chevron-up1').parents('li').addClass("active");
	/* Keep open on single submenu at a time*/
	jQuery('#menu a.collapsed').click(function(){
      jQuery(this).parents('li').siblings('li.active').removeClass('active').children('ul').hide().siblings('a').children('.icon').removeClass('icon-chevron-up').addClass('icon-chevron-down')
	});

 });

jQuery(function () {
	jQuery('#logout-user')
		.click(function(e) { 
			var ulElement = jQuery(this).children("li").children("ul");

			if (jQuery(this).children("li").children("a").hasClass('logout')) {
				jQuery(this).children("li").children("a").removeClass("logout");
				ulElement.removeClass('show');
				
			} else {
				jQuery(this).children("li").children("a").addClass("logout");
				ulElement.addClass('show');
				
			}
		});
	});

//code for dynamic height of left sidebar
	jQuery(document).ready(function(){
		var setHeight = function(){
			var mainheaderHeight = jQuery('.main-header').outerHeight();
			var mainfooterHeight = jQuery('.footer').outerHeight();
			var contentHeight = jQuery('.main-content').outerHeight();
			var finalsidebarHeight = contentHeight + mainheaderHeight + mainfooterHeight -20
			jQuery('.vertical-sidebar').css({
				"height" : finalsidebarHeight,
				'overflow' : 'auto',

			});
		};

		//setInterval(setHeight,100);
		jQuery(window).resize(function() {
		var mainheaderHeight = jQuery('.main-header').outerHeight();
		var mainfooterHeight = jQuery('.footer').outerHeight();
		var contentHeight = jQuery('.main-content').outerHeight();
		var finalsidebarHeight = contentHeight + mainheaderHeight + mainfooterHeight -20
		jQuery('.vertical-sidebar').css({
			"height" : finalsidebarHeight,
			'overflow' : 'auto',

			});
		});

	});
//code for toggle left-side bar
	jQuery(document).ready(function () {
	jQuery('.lms-sidebar-toggle-btn').on('click', function () {
		jQuery('.vertical-sidebar').toggleClass('span1 span2 text-center active');
		jQuery('.main-content').toggleClass('span11 span10');
		jQuery('.inner').toggleClass('ml-0');
		jQuery('.icon').toggleClass('float-right d-block ml-25');
		var src = (jQuery(".lms-sidebar-toggle-btn img").attr("src") === "../administrator/templates/vowel5/images/icons/arrow-open.png")
                ? "../administrator/templates/vowel5/images/icons/arrow-close.png"
                : "../administrator/templates/vowel5/images/icons/arrow-open.png";
                jQuery(".lms-sidebar-toggle-btn img").attr("src", src);
	 });
});

//code for add active class to vertical-sidebar li
	jQuery(function () {
		jQuery(".vertical-sidebar ul li a")
			.click(function(e) {
				var link = jQuery(this);

				var item = link.parent("li");

				if (item.hasClass("active")) {
					item.removeClass("active open").children("a").removeClass("active");
				} else {
					item.addClass("active open").children("a").addClass("active");
				}

				if (item.children("ul").length > 0) {
					var href = link.attr("href");
					link.attr("href", "#").removeClass("active");
					setTimeout(function () {
						link.attr("href", href);
					}, 300);
					e.preventDefault();
				}
			})
			.each(function() {
				var link = jQuery(this);
				if (link.get(0).href === location.href) {
					link.addClass("active").parents("li a").addClass("active");
					return false;
				}
			});
	});


