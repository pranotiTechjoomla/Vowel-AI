/**
 * @package     TJ.OTP.Login
 * @subpackage  System.registration
 *
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */

export class registrationUi {
	registrationContainer = '';
	registrationUserNameField = '';
	registrationEmail1Field = '';
	registrationEmail2Field = '';
	registrationIsPhoneNumber = '';

	constructor(registrationContainer, registrationIsPhoneNumber, registrationEmailField)
	{
		 let self = this;

		/*Start setting up all fields needed*/
		this.registrationContainer = registrationContainer;
		this.registrationIsPhoneNumber = registrationIsPhoneNumber;
		this.registrationUserNameField = this.registrationContainer + " #jform_username";
		this.registrationEmail1Field = this.registrationContainer + " #jform_email1";
		this.registrationEmail2Field = this.registrationContainer + " #jform_email2";

		console.log('registrationEmailField - ' + registrationEmailField);

		// Check email field is not required
		if (registrationEmailField != 1)
		{
			// Remove required validation
			console.log('registrationEmail1Field - ' + self.registrationEmail1Field);
			jQuery('#jform_email1-lbl .star').remove();
			jQuery(self.registrationEmail1Field).removeClass("required");
			jQuery(self.registrationEmail1Field).removeAttr("required");

			jQuery('#jform_email2-lbl .star').remove();
			jQuery(self.registrationEmail2Field).removeClass("required");
			jQuery(self.registrationEmail2Field).removeAttr("required");
		}

		// Check Username is phonenumber
		if (this.registrationIsPhoneNumber == 1)
		{
			// If yes, remove validation class 'username' and add 'mobile' validation class
			jQuery(self.registrationUserNameField).removeClass("validate-username");
			jQuery(self.registrationUserNameField).addClass("validate-mobile");
		}
	}
}
