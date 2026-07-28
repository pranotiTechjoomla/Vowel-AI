EasySocial.module('site/conversations/createMassConversation', function($) {

var module  = this;

EasySocial.Controller('Conversations.CreateMassConversation', {
	defaultOptions: {
		message: '',
		uploadId: false,
		totalUsers: 0,
		maxBatch: 30,

		'{progress}': '[data-progress-bar]',
		'{form}': '[data-form]'
	}
}, function(self, opts) { return {

	init: function() {
		self.start();
	},

	counter: 0,

	start: function() {
		if (self.counter === false) {
			return self.completed();
		}

		self.create(self.counter)
			.done(function() {
				self.counter = self.counter + self.options.maxBatch;

				if (self.counter === self.options.totalUsers || self.counter > self.options.totalUsers) {
					self.counter = false;
				} else {
					var percentage = Math.ceil((self.counter / self.options.totalUsers) * 100);

					self.progress().css({
						width: percentage + '%'
					});
				}

				self.start();
			})
			.fail(function(msg) {
				console.log(msg);
			});
	},

	create: function(nextstart) {

		return EasySocial.ajax('site/controllers/conversations/massStore', {
			message: self.options.message,
			uploadId: self.options.uploadId,
			nextstart: nextstart,
			limit: self.options.maxBatch
		});
	},

	completed: function() {
		self.progress().parent().removeClass('progress-info').addClass('progress-success');
		self.form().submit();
	}
}});

module.resolve();

});
