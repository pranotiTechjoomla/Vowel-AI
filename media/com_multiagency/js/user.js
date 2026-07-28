/*
 * @version    SVN:<SVN_ID>
 * @package    Com_Multiagency
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2017 TechJoomla. All rights reserved
 * @license    GNU General Public License version 2, or later
 */

if(typeof(techjoomla) == 'undefined') {
	var techjoomla = {};
}

if(typeof techjoomla.jQuery == "undefined")
{
	techjoomla.jQuery = jQuery;
}
/*function validate import*/
function validate_import(thisfile,userImport)
{
	techjoomla.jQuery(thisfile).closest('.controls').children( ".statusbar" ).remove();

	var format_lesson_form	= techjoomla.jQuery(thisfile).closest('form');

	/* Hide all alerts msgs */
	var obj = techjoomla.jQuery(thisfile);
	var status = new createStatusbar(obj); //Using this we can set progress.

	/* Get uploaded file object */
	var uploadedfile	=	techjoomla.jQuery(thisfile)[0].files[0];

	/* Get uploaded file name */
	var filename = uploadedfile.name;


	/* pop out extension of file*/
	var ext = filename.split('.').pop().toLowerCase();

	var fileExt = filename.split('.').pop();

	if (fileExt != 'csv')
	{
		status.setMsg(nonvalid_extension,'alert-error');
		return false;
	}

	/* IF evrything is correct so far, popolate file name in fileupload-preview*/

	var file_name_container	=	techjoomla.jQuery(".fileupload-preview",techjoomla.jQuery(thisfile).closest('.fileupload-new'));

	techjoomla.jQuery(file_name_container).show();
	techjoomla.jQuery(file_name_container).text(filename);

	startImporting(uploadedfile,status,thisfile,userImport);
}

function createStatusbar(obj)
{
	this.statusbar = techjoomla.jQuery("<div class='statusbar'></div>");
	this.filename = techjoomla.jQuery("<div class='filename'></div>").appendTo(this.statusbar);
	this.size = techjoomla.jQuery("<div class='filesize'></div>").appendTo(this.statusbar);
	this.msg = techjoomla.jQuery('<div class="msg alert"></div>').appendTo(this.statusbar);
	//this.progressBar = techjoomla.jQuery('<div class="progress"><div class="progress-bar progress-bar-uploading"><span class="progress_bar_text">Uploading <span class="progress_per"></span></div></div>').appendTo(this.statusbar);
	//this.abort = techjoomla.jQuery("<div class='abort'>Abort</div>").appendTo(this.statusbar);
	//this.processBar = techjoomla.jQuery('<div class="process"><div class="progress-bar-processing"><span class="process_bar_text">Processing <span class="process_per"></span></div></div>').appendTo(this.statusbar);
	//this.processBarStatus = techjoomla.jQuery('<div class="process_done alert alert-success"></div>').appendTo(this.statusbar);

	obj.closest('.controls').append(this.statusbar);

	this.setFileNameSize = function(name,size)
	{
		var sizeStr="";
		var sizeKB = size/1024;
		if(parseInt(sizeKB) > 1024)
		{
			var sizeMB = sizeKB/1024;
			sizeStr = sizeMB.toFixed(2)+" MB";
		}
		else
		{
			sizeStr = sizeKB.toFixed(2)+" KB";
		}

		this.filename.html(name);
		this.size.html(sizeStr);
	}
	this.setMsg = function(msg,classname)
	{
		this.statusbar.show();
		//this.progressBar.hide();
		this.msg.attr('class','msg alert');
		this.msg.addClass(classname);
		this.msg.html(msg);
		this.msg.show();
	}
	/*this.setProgress = function(progress)
	{
		this.statusbar.show();
		this.msg.hide();
		this.progressBar.show();
		var progressBarWidth =progress*this.progressBar.width()/ 100;
		this.progressBar.find('.progress-bar').animate({ width: progressBarWidth }, 10);
		//this.progressBar.find('.progress_text').html(text);
		this.progressBar.find('.progress_per').html(progress + "% ");
		if(parseInt(progress) >= 100)
		{
			this.abort.hide();
		}
	}*/
	/* this.setProcess = function(progress)
	{
		this.statusbar.show();
		this.msg.hide();
		this.processBar.show();
		var progressBarWidth = progress*this.processBar.width()/ 100;
		this.processBar.find('.progress-bar-processing').animate({ width: progressBarWidth }, 10);
		//this.progressBar.find('.progress_text').html(text);
		this.processBar.find('.process_per').html(progress + "% ");

		if(parseInt(progress) >= 100)
		{
			this.setProcessMSG('Lesson format successfully uploaded!')
		}
	}*/
	/*this.setProcessMSG = function(msg)
	{
		this.processBarStatus.html(msg);
		this.processBarStatus.show();
	}
	this.setAbort = function(jqxhr)
	{
		this.abort.show();
		var sb = this.statusbar;
		this.abort.click(function()
		{
			jqxhr.abort();
			sb.hide();
		});
	}*/
}


function startImporting(file,status,thisfile,userImport)
{
		if(file == undefined)
		{
			status.setMsg(file_not_selected_error,'alert-error');
			return false;
		}

		var filename = file.name;

		if(window.FormData !== undefined)  // for HTML5 browsers
		{
			status.setMsg('Validating file...');

			if (userImport == 1)
			{
				var userImports =1;

				var newfilename = sendImportFileToServer(file,status,thisfile,userImports);
			}
			//~ else
			//~ {
				//~ var newfilename = sendFileToServer(file,status,thisfile,userImport);
			//~ }
			return false;

		}
	   else  //for older browsers
		{
			alert("You need to upgrade your browser as it does not support FormData");
		}
}

function sendImportFileToServer(file,status,fileinputtag,userImport)
{
	var formData = new FormData();
	var notify = 1;

	if (techjoomla.jQuery('#notify_user_import').is(":checked"))
	{
		notify_user = 1;
	}
	else
	{
		notify_user = 0;
	}

	formData.append( 'FileInput', file );
	formData.append( 'notify_user_import', notify_user );

	var returnvar	= true;

var jqXHR = techjoomla.jQuery.ajax({
url: 'index.php?option=com_multiagency&task=userimport.csvImport&tmpl=component',
		type: 'POST',
		data:  formData,
		mimeType:"multipart/form-data",
		contentType: false,
		dataType:'json',
		cache: false,
		processData:false,
		success: function(response)
		{
			console.log(response);
			var output = response['OUTPUT'];
			var result	=	output['return'];
			/*if(result == 0)
			{
				status.setMsg(output['successmsg'],'alert-error');
			}*/
			if(result == 1)
			{
				/* File uploading on local is done*/
				//status.setProgress(100);
				if (output['errormsg'])
				{
					var finalMsg = output['successmsg'] + output['errormsg'];
					status.setMsg(finalMsg,'alert-error');
				}
				else
				{
					var finalMsg = output['successmsg'] + output['errormsg'];
					status.setMsg(finalMsg,'alert-success');
				}

				jQuery("#user-csv-upload").val('');
			}
		},
		error: function(jqXHR, textStatus, errorThrown)
		{
			status.setMsg(jqXHR.responseText,'alert-error');
			returnvar	= false;
		}
   });

	return returnvar;
	status.setAbort(jqXHR);
}

//~ jQuery(document).ready(function(){
	//~ /*Required fields valiadtion*/
	//~ document.formvalidator.setHandler('blank-space', function(value, element) {
		//~ if (value.trim() == '')
		//~ {
			//~ return false;
		//~ }
		//~ return true;
	//~ });
//~ });
