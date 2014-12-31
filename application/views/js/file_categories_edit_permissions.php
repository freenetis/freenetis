<?php
/**
 * Shows aro groups structure using jstree library
 * 
 * @author Jan Dubina
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>	
	// variables
	// permissions for the file category
	// format - array(*aro group id* => *0 (view) | 1 (edit)*)
	var file_category_permissions;
	// previously selected node id | false
	var file_cetegory_permission_prev_node_selected = false;
	
	/*
	 * jstree initialization
	 */
	function init_tree()
	{
		$('#file-category-permission-tree').jstree({
			'json_data' : {
				'ajax' : {
					'url' : '<?php echo url_lang::base() ?>aro_groups/get_aro_group_structure_json',
					'data' : function (node) {
	                    return {
							'id' : node.attr ? node.attr('data-index') : '0',
							'name' : 'category_aro_group'
	                    };
	                }
				}
			},
			'ui': {
				'select_limit': 1
			},
			'themes' : {
				'theme' : 'classic',
				'url' : '<?php echo url::base() ?>media/css/jquery.jstree.css'
			},
			'types': {
				'types' : {
					'aro_group_none' : {	
						'icon' : {
							'image' : '<?php echo url::base() ?>media/images/icons/stock_people.png'
						}
					},
					'aro_group_view' : {	
						'icon' : {
							'image' : '<?php echo url::base() ?>media/images/icons/grid_action/show.png'
						}
					},
					'aro_group_edit' : {	
						'icon' : {
							'image' : '<?php echo url::base() ?>media/images/icons/grid_action/edit.png'
						}
					},
					'default' : {
						'select_node' : on_select_node
					}
				}

			},
			'plugins' : ['themes', 'json_data', 'types', 'ui']
		});
	}

	$(document).ready(function()
	{
		// load default file permissions
		$.getJSON('<?php echo url_lang::base() ?>file_categories/get_file_category_permissions_json/<?php echo $file_category_id ?>', function(data){
			file_category_permissions = data;
			
			// init jstree
			init_tree();
		});
	});
	
	/*
	 * Load node event handler
	 * Adds radio inputs to a node when its loaded
	 */
	$('#file-category-permission-tree').on('load_node.jstree', function (e, data) 
	{
		// get all loaded nodes
		var new_nodes = data.inst._get_children(data.rslt.obj);

		var parent_id = 0;
		var parent_val = 0;
		
		// if the parent node is not root, get its id and value
		if (data.rslt.obj != -1)
		{
			parent_id = data.rslt.obj.attr('data-index');
			parent_val = $('input[name=category_access_radio' + parent_id + ']:checked').val();
		}
		
		$.each(new_nodes, function(key, node){
			// aro group id
			var id = node.attributes[1].value;
			// node id
			var node_id = node.id;
		
			$('#' + node_id).append('&nbsp;');
			
			var temp_id = 'category_access_radio_<?php echo File_categories_Controller::PERMISSION_NONE ?>_' + id;
		
			// append radio and label for None option
			$('#' + node_id).append($('<input />',{
								'id' : temp_id,
								'name' : 'category_access_radio' + id,
								'type' : 'radio',
								'value' : '<?php echo File_categories_Controller::PERMISSION_NONE ?>',
								'class' : 'radio dispNone'
				})
			);
			
			$('#' + node_id).append($("<label />", {
										'html' : '<?php echo __('Nonei') ?>', 
										'for' : temp_id,
										'class' : 'dispNone'
											
			}));
			
			temp_id = 'category_access_radio_<?php echo File_categories_Controller::PERMISSION_VIEW ?>_' + id;
			
			$('#' + node_id).append('&nbsp;');
			
			// append radio and label for View option
			$('#' + node_id).append($('<input />',{
								'id' : temp_id,
								'name' : 'category_access_radio' + id,
								'type' : 'radio',
								'value' : '<?php echo File_categories_Controller::PERMISSION_VIEW ?>',
								'class' : 'radio dispNone'
				})
			);
			
			$('#' + node_id).append($("<label />", {
										'html' : '<?php echo __('View') ?>', 
										'for' : temp_id,
										'class' : 'dispNone'
				})
			);
			
			temp_id = 'category_access_radio_<?php echo File_categories_Controller::PERMISSION_EDIT ?>_' + id;
			
			$('#' + node_id).append('&nbsp;');
			
			// append radio and label for Edit option
			$('#' + node_id).append($('<input />',{
								'id' : temp_id,
								'name' : 'category_access_radio' + id,
								'type' : 'radio',
								'value' : '<?php echo File_categories_Controller::PERMISSION_EDIT ?>',
								'class' : 'radio dispNone'
				})
			);
			
			$('#' + node_id).append($("<label />", {
										'html' : '<?php echo __('Edit') ?>', 
										'for' : temp_id,
										'class' : 'dispNone'
				})
			);
			
			// try to load default values
			if (id in file_category_permissions)
			{
				set_node_type(id, file_category_permissions[id]);
			}
			// else set permissions to value of parent or none
			else
			{
				if (parent_val)
					set_node_type(id, parent_val);
				else
					set_node_type(id, <?php echo File_categories_Controller::PERMISSION_NONE?>);
			}
		});
	});
	
	/*
	 * Radio input change event 
	 */
	$(document).on('change', '.radio', function() {
		// get node ids and values
		var node_id = $(this).parent().attr('data-index');
		var parent_id = $(this).parent().parent().parent().attr('data-index');
		
		var node_value = $('input[name=' + $(this).attr('name') + ']:checked').val();
		
		// change node type on clicked node
		set_node_type(node_id, node_value);
		
		// change permissions for all children groups to parent group
		$(this).parent().find('li').each(function(index){
			var id = $(this).attr('data-index');
			
			if (get_node_type(id) != node_value)
				set_node_type(id, node_value);
		});

		// if the radio changed does not belong to root group
		if (parent_id != undefined)
		{
			// lower parents permission if needed
			var parent_value = $('input[name=category_access_radio' + parent_id + ']:checked').val();
			var new_value = (parent_value > node_value) ? node_value : parent_value;
			var parent = $('#category_aro_group' + parent_id);

			do {
				// set new permission if needed
				if (get_node_type(parent_id) > new_value)
					set_node_type(parent_id, new_value);
				else
					break;

				// get new parent
				parent = parent.parent().parent();
				parent_id = parent.attr('data-index');
			} while (parent.is('li'));
			// while parent exists
		}
	});
	
	/*
	 * Sets new permission for node with given id
	 * Changes radio value and node type (icon) 
	 */
	function set_node_type(id, val)
	{
		switch(parseInt(val))
		{
			case <?php echo File_categories_Controller::PERMISSION_VIEW ?>:
				$('#category_access_radio_<?php echo File_categories_Controller::PERMISSION_VIEW ?>_' + id)
							.attr('checked', 'checked');
				$('#file-category-permission-tree').jstree('set_type', 'aro_group_view', '#category_aro_group' + id);
				break;
			case <?php echo File_categories_Controller::PERMISSION_EDIT ?>:
				$('#category_access_radio_<?php echo File_categories_Controller::PERMISSION_EDIT ?>_' + id)
							.attr('checked', 'checked');
				$('#file-category-permission-tree').jstree('set_type', 'aro_group_edit', '#category_aro_group' + id);
				break;
			default:
				$('#category_access_radio_<?php echo File_categories_Controller::PERMISSION_NONE ?>_' + id)
							.attr('checked', 'checked');
				$('#file-category-permission-tree').jstree('set_type', 'aro_group_none', '#category_aro_group' + id);
		}
	}
	
	/*
	 * Returns node type as integer (constant from File_categories_Controller) 
	 */
	function get_node_type(id)
	{
		switch($('#category_aro_group' + id).attr('rel'))
		{
			case 'aro_group_view':
				return <?php echo File_categories_Controller::PERMISSION_VIEW ?>;
			case 'aro_group_edit':
				return <?php echo File_categories_Controller::PERMISSION_EDIT ?>;
			default:
				return <?php echo File_categories_Controller::PERMISSION_NONE ?>;
		}
	}
	
	/*
	 * Shows radio inputs when node is selected
	 */
	function on_select_node(node) {
		var node_id = node[0].attributes[1].value;

		$('input[name=category_access_radio' + node_id + ']').removeClass('dispNone');
		$('label[for=category_access_radio_<?php echo File_categories_Controller::PERMISSION_NONE ?>_' + node_id + ']').removeClass('dispNone');
		$('label[for=category_access_radio_<?php echo File_categories_Controller::PERMISSION_VIEW ?>_' + node_id + ']').removeClass('dispNone');
		$('label[for=category_access_radio_<?php echo File_categories_Controller::PERMISSION_EDIT ?>_' + node_id + ']').removeClass('dispNone');

		if (file_cetegory_permission_prev_node_selected)
		{
			$('input[name=category_access_radio' + file_cetegory_permission_prev_node_selected + ']').addClass('dispNone');
			$('label[for=category_access_radio_<?php echo File_categories_Controller::PERMISSION_NONE ?>_' + file_cetegory_permission_prev_node_selected + ']').addClass('dispNone');
			$('label[for=category_access_radio_<?php echo File_categories_Controller::PERMISSION_VIEW ?>_' + file_cetegory_permission_prev_node_selected + ']').addClass('dispNone');
			$('label[for=category_access_radio_<?php echo File_categories_Controller::PERMISSION_EDIT ?>_' + file_cetegory_permission_prev_node_selected + ']').addClass('dispNone');	
		}

		file_cetegory_permission_prev_node_selected = node_id;
	}
	
	/*
	 * Deselect node event handler
	 * Hides radio inputs when node is deselected
	 * Function is called only when node is deselected by Ctrl + left click 
	 */
	$('#file-category-permission-tree').on('deselect_node.jstree', function (e, data) 
	{
		if (file_cetegory_permission_prev_node_selected)
		{
			$('input[name=category_access_radio' + file_cetegory_permission_prev_node_selected + ']').addClass('dispNone');
			$('label[for=category_access_radio_<?php echo File_categories_Controller::PERMISSION_NONE ?>_' + file_cetegory_permission_prev_node_selected + ']').addClass('dispNone');
			$('label[for=category_access_radio_<?php echo File_categories_Controller::PERMISSION_VIEW ?>_' + file_cetegory_permission_prev_node_selected + ']').addClass('dispNone');
			$('label[for=category_access_radio_<?php echo File_categories_Controller::PERMISSION_EDIT ?>_' + file_cetegory_permission_prev_node_selected + ']').addClass('dispNone');	
		}

		file_cetegory_permission_prev_node_selected = false;
	});