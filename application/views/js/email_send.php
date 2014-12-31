<?php
/**
 * Script for dynamic form for adding enail attachments
 * 
 * @author Jan Dubina
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	
	$(document).ready(function(){
		// disable from input
		$("#from").attr('readonly', true);
		
		var last_row = $('#form_table tr:last');
		var cell = last_row.find('td');
		
		// set attributes
		last_row.attr('id', 'att-first-row');
		cell.attr('data-index', 1);
		
		// set form enctype
		last_row.parent().parent().parent().attr('enctype', 'multipart/form-data');
		
		// create file upload input
		var file_input = document.createElement('input');
		file_input.type = 'file';
		file_input.name = 'att-file1';
		file_input.id = 'att-file1';
		file_input.className = 'upload';
		cell.append(file_input);
		
		// create inner file category dropdown
		var cat_select = document.createElement('select');
		cat_select.name = 'att-inner-cat1';
		cat_select.id = 'att-inner-cat1';
		cat_select.className = 'attachment-inner-category';
		cell.append(cat_select);
		
		// set options for file category dropdown
		var categories = $.parseJSON('<?php echo json_encode(array(0 => '/') + File_categories_Controller::get_categories_structure()) ?>');
		
		// transform categories object to array
		var categories_array = [];
		
		$.each(categories, function(id, path){
			categories_array.push({id: parseInt(id), path: path});
		});
		
		// case insensitive sort
		categories_array.sort(function(a, b){
			if (a.path.toLowerCase() < b.path.toLowerCase()) 
				return -1;
			
			if (a.path.toLowerCase() > b.path.toLowerCase()) 
				return 1;
			
			return 0;
		});
		
		// add options to dropdown
		$.each(categories_array, function(index, category){
			$('#att-inner-cat1').append($('<option>', { 
				value: category.id,
				text : category.path 
			}));
		});
		
		// create inner file dropdown
		var file_select = document.createElement('select');
		file_select.name = 'att-inner-file1';
		file_select.id = 'att-inner-file1';
		cell.append(file_select);	
		
		cell.append('&nbsp;');
		
		// create remove attachment link 
		var remove_link = document.createElement('a');
		remove_link.href = 'javascript:;';
		remove_link.className = 'remove_link';
		remove_link.text = '<?php echo __('Remove') ?>';
		cell.append(remove_link);
		
		cell.append('&nbsp;');
		
		// create add attachment link
		var add_link = document.createElement('a');
		add_link.href = 'javascript:;';
		add_link.id = 'add_attachment_link';
		add_link.text = '<?php echo __('Add attachment') ?>';
		cell.append(add_link);
		
		// trigger change event on created radio inputs
		$('#att-source1_1').trigger('change');
		
		// save created row
		email_attachments_form_row = $('#att-first-row').find('td').clone();
	});
	
	// actual number of attachment forms
	var email_attachments_form_count = 1;
	// number of dynamically added forms
	var email_attachments_form_number = 1;
	// default attachment form
	var email_attachments_form_row;

	// attachment source radio change event handler
	$('.attachment-source').live('change', function() {
		var id = $(this).parent().attr('data-index');
		
		if ($(this).is(':checked'))
		{
			if ($(this).attr('id') === ('att-source' + id + '_1'))
			{
				$('#att-inner-cat' + id).hide();
				$('#att-inner-file' + id).hide();
				$('#att-file' + id).show();
			}
			else
			{
				$('#att-inner-cat' + id).show();
				$('#att-inner-file' + id).show();
				$('#att-file' + id).hide();
			}
		}
    });
	
	// file category dropdown change event handler
	$('.attachment-inner-category').live('change', function(){
		var id = $(this).parent().attr('data-index');
		
		$.getJSON('<?php echo url_lang::base() ?>json/get_files_in_category/' + $(this).val(), function(data){
			var options = [];

			$.each(data, function(key, val)
			{
				options.push('<option value="');
				options.push(key);
				options.push('">');
				options.push(val);
				options.push('</option>');
			});
			
			$('#att-inner-file' + id).html(options.join(''));
		});
	});
	
	// add atachment link click event handler
	$('#add_attachment_link').live('click', function(){
		// check if all attachment inputs are filled
		var is_empty = false;
		
		$('.attachment-source').each(function(i, radio) {
			if (radio.checked)
			{
				var id = $(this).parent().attr('data-index');
				
				if (radio.value == 1)
				{
					if ($('#att-file' + id).val() == '')
					{
						is_empty = true;
						return;
					}
				}
				else
				{
					if ($('#att-inner-file' + id).val() === null)
					{
						is_empty = true;
						return;
					}
				}
			}
		});

		if (is_empty)
		{
			alert('<?php echo __('Fill the existing attachment forms before adding new one.') ?>');
			return;
		}

		// increase count variables
		email_attachments_form_count++;
		email_attachments_form_number++;
		
		var id = $(this).parent().attr('data-index');
		var row = $(this).parent().parent();
		var attachment_form = email_attachments_form_row;
		
		// change the row span attribute on row header
		$('#att-first-row').find('th').attr('rowspan', email_attachments_form_count);

		// change the ids and names on default attachment form
		attachment_form.find('#att-source' + id + '_1').attr('id', 'att-source' + email_attachments_form_number + '_1')
														.attr('name', 'att-source' + email_attachments_form_number);
		attachment_form.find('#att-source' + id + '_2').attr('id', 'att-source' + email_attachments_form_number + '_2')
														.attr('name', 'att-source' + email_attachments_form_number);
		attachment_form.find('#att-file' + id).attr('id', 'att-file' + email_attachments_form_number)
												.attr('name', 'att-file' + email_attachments_form_number);
		attachment_form.find('#att-inner-cat' + id).attr('id', 'att-inner-cat' + email_attachments_form_number)
													.attr('name', 'att-inner-cat' + email_attachments_form_number);
		attachment_form.find('#att-inner-file' + id).attr('id', 'att-inner-file' + email_attachments_form_number)
														.attr('name', 'att-inner-file' + email_attachments_form_number);
		
		// add the attachment form as a new row
		row.after('<tr><td data-index="' + email_attachments_form_number + '">' + attachment_form.html() + '</td></tr>');
		
		// remove the add attachment link
		$(this).remove();
	});
	
	// remove attachment click event handler
	$('.remove_link').live('click', function(){
		var id = $(this).parent().attr('data-index');

		// if theres only 1 atachment form - unset values
		if (email_attachments_form_count == 1)
		{
			$('#att-file' + id).removeAttr('value');
			$('#att-inner-cat' + id).removeAttr('value');
			$('#att-inner-file' + id).removeAttr('value');
		}
		else
		// more than 1 attachment form
		{
			var row = $(this).parent().parent();
			email_attachments_form_count--;
			
			// if it is the first one (first row)
			if (row.attr('id') === 'att-first-row')
			{
				// remove the cell
				$(this).parent().remove();
				// append the cell from next row
				row.append(row.next().find('td'));
				// remove next row
				row.next().remove();
			}
			else
			{
				// if this form has add attachment link
				if (row.find('#add_attachment_link').length != 0)
				{
					// copy the link and append it to previous row
					var add_att_link = $('#add_attachment_link').clone();
					
					row.prev().find('td').append(add_att_link);
				}
				
				// remove this row
				row.remove();
			}
			
			// adjust the rowspan in first rows header
			$('#att-first-row').find('th').attr('rowspan', email_attachments_form_count);
		}
	});