
// Valid from and valid to date*/
function setStartDate()
{
	var selectedFromDate = document.getElementById('jform_start_date').value;
	var selectedToDate = document.getElementById('jform_end_date').value;
	var today = new Date();
	today.setHours(0, 0, 0, 0);
	var todaysDate = today.format("%d-%m-%Y");


	if (selectedFromDate)
	{
		dateFormatValidation(selectedFromDate, 'jform_start_date');
	}
	if (selectedToDate)
	{
		dateFormatValidation(selectedToDate, 'jform_end_date');
	}

	todaysDateArr = todaysDate.split("-");
	todaysDateArr = new Date(todaysDateArr[2], todaysDateArr[1]-1, todaysDateArr[0]);
	todaysDate = todaysDateArr.getTime();

	selectedFromDateArr = selectedFromDate.split("-");
	selectedFromDateArr = new Date(selectedFromDateArr[2], selectedFromDateArr[1]-1, selectedFromDateArr[0]);
	selectedFromDate = selectedFromDateArr.getTime();

	selectedToDateArr = selectedToDate.split("-");
	selectedToDateArr = new Date(selectedToDateArr[2], selectedToDateArr[1] - 1 , selectedToDateArr[0]);
	selectedToDate = selectedToDateArr.getTime();

	if (selectedFromDate < todaysDate)
	{
		alert(Joomla.JText._('COM_MULTIAGENCY_LICENCES_START_DATE_ERROR'));
		document.getElementById('jform_start_date').value= "";
	}

	if (selectedFromDate > selectedToDate)
	{
		alert(Joomla.JText._('COM_MULTIAGENCY_LICENCES_START_END_DATE_ERROR'));
		document.getElementById('jform_start_date').value= "";
		document.getElementById('jform_end_date').value= "";
	}

	startDate = new Date(selectedFromDate);
	startDate.setHours(0, 0, 0, 0);
	endData = new Date(selectedToDate);
	endData.setHours(0, 0, 0, 0);

}

function setEndDate()
{
	var selectedFromDate = document.getElementById('jform_start_date').value;
	var selectedToDate = document.getElementById('jform_end_date').value;
	var today = new Date();
	today.setHours(0, 0, 0, 0);
	var todaysDate = today.format("%d-%m-%Y");


	if (selectedFromDate)
	{
		dateFormatValidation(selectedFromDate, 'jform_start_date');
	}
	if (selectedToDate)
	{
		dateFormatValidation(selectedToDate, 'jform_end_date');
	}

	todaysDateArr = todaysDate.split("-");
	todaysDateArr = new Date(todaysDateArr[2], todaysDateArr[1]-1, todaysDateArr[0]);
	todaysDate = todaysDateArr.getTime();

	selectedFromDateArr = selectedFromDate.split("-");
	selectedFromDateArr = new Date(selectedFromDateArr[2], selectedFromDateArr[1]-1, selectedFromDateArr[0]);
	selectedFromDate = selectedFromDateArr.getTime();

	selectedToDateArr = selectedToDate.split("-");
	selectedToDateArr = new Date(selectedToDateArr[2], selectedToDateArr[1] - 1 , selectedToDateArr[0]);
	selectedToDate = selectedToDateArr.getTime();


	/*if (selectedToDate < todaysDate)
	{
		alert(Joomla.JText._('COM_MULTIAGENCY_LICENCES_END_DATE_ERROR'));
		document.getElementById('jform_end_date').value= "";
	}*/

	if (selectedToDate < selectedFromDate)
	{
		alert(Joomla.JText._('COM_MULTIAGENCY_LICENCES_END_START_DATE_ERROR'));
		document.getElementById('jform_end_date').value= "";
	}

	startDate = new Date(selectedFromDate);
	startDate.setHours(0, 0, 0, 0);
	endData = new Date(selectedToDate);
	endData.setHours(0, 0, 0, 0);

}

function dateFormatValidation(dateVal, errorFlag) {
	var validatePattern = /^(\d{1,2})(\/|-)(\d{1,2})(\/|-)(\d{4})$/;
	dateValues = dateVal.match(validatePattern);

	if (dateValues == null)
	{
		document.getElementById(errorFlag).value = '';
	}
}
function setSeats()
{
	var totalSeats = parseInt(document.getElementById('jform_total_seats').value);

	if (totalSeats > 0)
		{
			var usedSeats = parseInt(document.getElementById('jform_used_seats').value);

			if (totalSeats < usedSeats)
			{
					alert(Joomla.JText._('COM_MULTIAGENCY_LICENCES_TOTAL_SEATS_ERROR'));
					document.getElementById('jform_total_seats').value= "0";
			}
		}
	else
		{
			alert(Joomla.JText._('COM_MULTIAGENCY_LICENCES_TOTAL_SEATS_NEGATIVE_ERROR'));
			document.getElementById('jform_total_seats').value= "0";
		}
}
jQuery(document).ready(function(){
    document.formvalidator.setHandler('licenceDateValidation', function(value) {
        var licenceStart = document.getElementById('jform_start_date').value;
        var licenceEnd = document.getElementById('jform_end_date').value;
        
        var compareLicenceStart = new Date(Date.parse(licenceStart));
        var compareLEnd = new Date(Date.parse(licenceEnd));
        
        if (compareLicenceStart > compareLEnd)
        {
            return false;
        }
        
        return true;
    });
 });
