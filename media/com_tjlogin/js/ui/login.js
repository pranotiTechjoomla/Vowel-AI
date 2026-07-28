/**
 * @package     TJ.OTP.Login
 * @subpackage  System.tjtotp
 *
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */

import { tjOtpService } from "../services/tjotp";

export class loginUi {
	tjotpContainer = '';
	tjotpResendField = '';
	tjotpResendMsgField = '';
	tjotpSubmitField = '';
	tjotpGenerateOtpField = '';
	tjotpUserNameField = '';
	tjotpPasswordField = '';
	tjotpResendOtpCounterFunction = '';
	tjotpResendOtpCounter = Joomla.getOptions('otp_resend_time');
	tjloginCountryCode = Joomla.getOptions('defaultCountryCode');
	tjloginPhoneRegx = Joomla.getOptions('phoneRegx');

	constructor(tjotpContainer, tjotpUserNameField, tjotpPasswordField) {
		this.tjOtpService = new tjOtpService();

		/*Start setting up all fields needed*/
		this.tjotpContainer = tjotpContainer;
		this.tjotpResendField = this.tjotpContainer + " #resend";
		this.tjotpResendMsgField = this.tjotpContainer + " #resendMsg";
		this.tjotpSubmitField = this.tjotpContainer + " [type=submit]";
		this.tjotpGenerateOtpField = this.tjotpContainer + " #generateOtp";
		this.tjloginCountryCode = this.tjotpContainer + " #countrycode";

		if (typeof (tjotpUserNameField) === "undefined") {
			this.tjotpUserNameField = this.tjotpContainer + " #username";
		}
		else {
			this.tjotpUserNameField = this.tjotpContainer + " " + tjotpUserNameField;
		}

		if (typeof (tjotpPasswordField) === "undefined") {
			this.tjotpPasswordField = this.tjotpContainer + " #password";
		}
		else {
			this.tjotpPasswordField = this.tjotpContainer + " " + tjotpPasswordField;
		}

		let self = this;
		/*End setting up all fields needed*/

		self.initForm(this.tjloginPhoneRegx);
		self.addFieldRestrictions();
		self.disableActions();

		/*To remove whitespace as it is entered*/
		jQuery(self.tjotpUserNameField).bind("input", function () {
			jQuery(self).val(function (_, v) {
				return v.replace(/\s+/g, "");
			});
		});

		jQuery(self.tjotpGenerateOtpField).bind("click", function () {
			self.requestOtp();
		});

		jQuery(self.tjotpResendField).bind("click", function () {
			jQuery(self.tjotpResendMsgField).removeClass("hide");
			jQuery(self.tjotpResendField).addClass("hide");
			self.requestOtp();
		});
	}

	initForm(regex) {
		document.formvalidator.setHandler('mobile', function(value) {
			var pattern = new RegExp(regex);
			return pattern.test(value);
		});
	}

	addFieldRestrictions() {
		'use strict';

		let self = this;

		jQuery(self.tjotpUserNameField).attr("minlength", 10);
		jQuery(self.tjotpUserNameField).attr("maxlength", 10);
		jQuery(self.tjotpUserNameField).attr("size", 10);

		// Remove validation class 'username' and add 'mobile' validation class
		jQuery(self.tjotpUserNameField).removeClass("validate-username");
		jQuery(self.tjotpUserNameField).addClass("validate-mobile");
	}

	disableActions() {
		'use strict';

		let self = this;

		jQuery(self.tjotpPasswordField).prop("disabled", true);
		jQuery(self.tjotpSubmitField).prop("disabled", true);
		jQuery(self.tjotpSubmitField).addClass("hide");
	}

	enableActions() {
		'use strict';

		let self = this;

		jQuery(self.tjotpPasswordField).prop("disabled", false);
		jQuery(self.tjotpSubmitField).prop("disabled", false);
		jQuery(self.tjotpSubmitField).removeClass("hide");
		jQuery(self.tjotpGenerateOtpField).addClass("hide");
	}

	resendOtpCounter() {
		'use strict';

		let self = this;
		clearInterval(self.tjotpResendOtpCounterFunction);

		self.tjotpResendOtpCounter = Joomla.getOptions('otp_resend_time');
		self.tjotpResendOtpCounterFunction = setInterval(function () {
			if (self.tjotpResendOtpCounter < 0) {
				jQuery(self.tjotpResendField).removeClass("hide");
				jQuery(self.tjotpResendMsgField).addClass("hide");
				clearInterval(self.tjotpResendOtpCounterFunction);
			}
			else {
				jQuery(self.tjotpResendMsgField).text(
					Joomla.JText._("COM_TJLOGIN_RESEND_OTP_MESSAGE") + ' ' +
					self.tjotpResendOtpCounter +
					Joomla.JText._("COM_TJLOGIN_SECONDS")
				);
				jQuery(self.tjotpResendMsgField).removeClass("hide");
				jQuery(self.tjotpResendField).addClass("hide");
			}

			self.tjotpResendOtpCounter--;
		}, 1000);
	}

	requestOtp() {
		'use strict';

		let self = this;
		let tjOtpMobileNumber = jQuery(self.tjotpUserNameField).val();

		// Eliminate every char except 0-9
		tjOtpMobileNumber = tjOtpMobileNumber.replace(/[^0-9]/g, "");

		if (tjOtpMobileNumber.length !== 10) {
			window.alert(Joomla.JText._("COM_TJLOGIN_INVALID_MOBILE_NUMBER"));
			return false;
		}

		/*If counter is in progress, lets wait for it to reset before requesting OTP again*/
		if (self.tjotpResendOtpCounter > 0 && self.tjotpResendOtpCounter < 30) {
			return false;
		}

		let cBack = function (error, result) {
			if (error) {
				// console.log(error);
				return false;
			}

			result = JSON.parse(result);

			if (result.success === false) {
				window.alert(result.message);
			}
			else if (result.success === true) {
				self.enableActions();
				self.resendOtpCounter();
			}
		};

		self.tjOtpService.requestOtp(jQuery(self.tjloginCountryCode).val()+jQuery(self.tjotpUserNameField).val(), cBack);
	}
}
