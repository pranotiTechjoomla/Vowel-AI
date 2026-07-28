import { Base } from "./base";

export class tjOtpService {
	tjOtpAjaxUrl = Joomla.getOptions("system.paths").root + "/index.php?option=com_tjlogin&task=otp.requestOtp&format=json";

	constructor() {
	}

	requestOtp(username, cb) {
		let data = {
			'username': username
		};

		// Merge objects
		// data = Object.assign({}, data, obj);

		let baseObj = new Base(this.tjOtpAjaxUrl, data);
		baseObj.setContentType('application/x-www-form-urlencoded; charset=UTF-8');
		baseObj.post(cb);
	}
}
