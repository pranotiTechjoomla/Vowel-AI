window.onload = (event) => {
    jQuery(document).on('click', '.multiagencyEnroll', function () {

        let currentElement = jQuery(this);
        let parentElement = jQuery('#multiagency-enroll');

        currentElement.addClass('btn-loading');
        parentElement.addClass('isloading');

        if (!jQuery('#selectedcourse').val()) {
            alert(Joomla.JText._('COM_TJLMS_SELECT_COURSE_TO_ENROLL'));
            currentElement.removeClass('btn-loading');
            parentElement.removeClass('isloading');

            return false;
        }

        if (document.adminForm.boxchecked.value == 0) {
            alert(Joomla.JText._("COM_TJLMS_MESSAGE_SELECT_ENROLL_ITEMS"));
            currentElement.removeClass('btn-loading');
            parentElement.removeClass('isloading');
            return false;
        }

        jQuery("#enrollusers #type").val('enroll');
        currentElement.removeClass('btn-loading');
        parentElement.removeClass('isloading');

        jQuery('#enrolmentProgress .progress-bar').css('width', 0 + '%').attr('aria-valuenow', 0);
        jQuery('#enrolmentProgress #progress-value').html(0 + '%');
        jQuery('#enrolmentProgress .failed-enrolments-content').empty();
        jQuery('#enrolmentProgress .failed-enrolments').addClass('hide');
        jQuery('#enrolmentProgress .completed-info').addClass('hide');

        jQuery('#enrolmentProgress').modal({
            keyboard: false,
            backdrop: 'static',
        });

        jQuery('#enrolmentProgress').removeClass('fullheight');
        jQuery('#enrolmentProgress  .fullheight').removeClass('fullheight');

        var userValues = [];
        var totalUsers = 1;

        jQuery("input:checkbox[name='cid[]']:checked").each(function () {
            userValues.push(jQuery(this).val());
        });

        if (Array.isArray(userValues)) {
            totalUsers = userValues.length;
        }

        var currentUser = 0;
        var form = jQuery('#adminForm');
        var isFailedEnrolments = false;
        form.find('input[name=option]').remove();
        form.find("input[name='cid[]']").remove();

        var enrolUser = function (userId) {
            var cid = parseInt(userId);
            var arrStr = encodeURIComponent(JSON.stringify(cid));

            jQuery.ajax({
                url: Joomla.getOptions('system.paths').base + "/index.php?option=com_multiagency&format=json",
                type: "POST",
                data: form.serialize() + "&cid[]=" + arrStr + "&view=enrollments",
                dataType: 'json'
            }).done(function (data) {
                if (data && (data.success != true)) {
                    jQuery('#enrolmentProgress .failed-enrolments-content').append('<li>' + jQuery('#username' + userId).html() + '</li>');
                    isFailedEnrolments = true;
                }
            }).fail(function (result) {
                jQuery('#enrolmentProgress .failed-enrolments-content').append('<li>' + jQuery('#username' + userId).html() + '</li>');
                isFailedEnrolments = true;
            }).always(function () {
                currentUser = currentUser + 1;
                if (currentUser < totalUsers) {
                    var perc = "";
                    if (isNaN(totalUsers) || isNaN(currentUser)) {
                        perc = " ";
                    } else {
                        perc = (((currentUser + 1) / totalUsers) * 100).toFixed(0);
                    }

                    jQuery('#enrolmentProgress .progress-bar').css('width', perc + '%').attr('aria-valuenow', perc);
                    jQuery('#enrolmentProgress #progress-value').html(perc + '%');

                    enrolUser(userValues[currentUser]);
                } else {
                    if (!isFailedEnrolments) {
                        location.reload();
                    } else {
                        jQuery('#enrolmentProgress .failed-enrolments').removeClass('hide');
                        jQuery('#enrolmentProgress .modal-footer').removeClass('hide');
                    }
                }
            });
        }

        enrolUser(userValues[0]);

    });
};

//~ export class Enrollment {
    //~ constructor() {
    //~ }
    
    //~ static openEnrollmentPopups(url) {
    	//~ var wwidth = jQuery(window).width() - 50;
    	//~ var wheight = jQuery(window).height() - 50;
    	//~ SqueezeBox.open(url, {
    		//~ handler: 'iframe',
    		//~ closable: false,
    		//~ size: {
    			//~ x: wwidth,
    			//~ y: wheight
    		//~ },
    		//~ /*iframePreload:true,*/
    		//~ sizeLoading: {
    			//~ x: wwidth,
    			//~ y: wheight
    		//~ },
    		//~ classWindow: 'multiagency_enrollment_screen',
    		//~ classOverlay: 'multiagency_enrollment_screen_overlay'
    	//~ });
    //~ }

    //~ static closeEnrollmentPopups() {
    	//~ window.parent.document.location.reload(true);
    	//~ window.parent.SqueezeBox.close();
    //~ }

//~ }

"use strict";
window.multiAgency.UI.Enrollment = {
	closeEnrollmentPopups: function(){
		window.parent.document.location.reload(true);
		window.parent.SqueezeBox.close();
	}
}
