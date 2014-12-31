<?php
/**
 * Disables edited file category and its subtree in dropdown.
 * 
 * @author Jan Dubina
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>	
	// load category id and ids of categories in subtree
	var file_categories = $.parseJSON('<?php echo $file_categories ?>');
	var file_context = '';

	// try to get context
	if(typeof(file_tree_dialog_links) != 'undefined')
	{
		if ('edit_category' in file_tree_dialog_links)
		{
			if (<?php echo $file_category_id ?> in file_tree_dialog_links['edit_category'])
			{
				file_context = '#dialog-' + file_tree_dialog_links['edit_category'][<?php echo $file_category_id ?>];
			}
		}
	}

	// disable all unwanted options in dropdown
	$.each(file_categories, function(index, file_category_id){
		$('#file_category_id option[value=' + file_category_id + ']', file_context).prop('disabled',true);
	});