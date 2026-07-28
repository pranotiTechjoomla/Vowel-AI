if (!localStorage.getItem('viewed')){
 
 	jQuery(document).ready(function(){
		
		const driver = new Driver({
			allowClose: false,
		});

		// Define the steps for introduction
		driver.defineSteps([
		  {
			element: '.Dashboard',
			popover: {
              className: 'first-step-popover-class',
			  title: 'Dashboard',
			  description: 'view course popularity and access frequently used tabs',
			  animate: true,
			  position: 'right'
			}
		  },
		  {
			element: '.User',
			popover: {
			  title: 'User Management',
			  description: 'is where LMS users related attributes are managed',
			  animate: true,
			  position: 'right'
			}
		  },
		  {
			element: '.online-training',
			popover: {
			  title: 'Online Training',
			  description: 'is where online course management is done',
			  animate: true,
			  position: 'top'
			}
		  },
		  {
			element: '.classroom-training',
			popover: {
			  title: 'Classroom Training',
			  description: 'is where face to face training activities are managed',
			  animate: true,
			  position: 'top'
			}
		  },
		  {
			element: '.manage-enrollment',
			popover: {
			  title: 'Manage Enrollments',
			  description: 'is where course enrollments can be managed',
			  animate: true,
			  position: 'top'
			}
		  },
		  {
			element: '.reports',
			popover: {
			  title: 'Reports',
			  description: 'is where you get various reports of courses and learner activities',
			  animate: true,
			  position: 'left'
			}
		  },
		]);

		// Start the introduction
		driver.start();
	
        localStorage.setItem('viewed','yes');

	});
}
