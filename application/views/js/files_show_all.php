<?php
/**
 * Shows file structure using jstree library
 * 
 * @author Jan Dubina
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
	/*
	 * variables
	 */
	// node that was clicked to open a context menu
	var file_tree_context_menu_node;
	
	// arrays with file and file category ids that currently logged user can edit
	var file_tree_file_edit_acl;
	var file_tree_category_edit_acl;
	
	/* array with links between popup link id and action/model id
	 * structure array( *action from context menu* => array( *model id (file or category)* => *popup link id* ))
	 */
	window.file_tree_dialog_links = new Array();
	
	/*
	 * jstree initialization
	 */
	function init_file_tree()
	{
		$('#file-tree').jstree({
			'json_data' : {
				'ajax' : {
					'url' : '<?php echo url_lang::base() ?>file_categories/get_file_structure_json',
					'data' : function (node) {
	                    return {
							'id' : node.attr ? node.attr('data-index') : '0'
	                    };
	                }
				}
			},
			'themes' : {
				'theme' : 'classic',
				'url' : '<?php echo url::base() ?>media/css/jquery.jstree.css'
			},
			'plugins' : ['themes', 'json_data', 'ui', 'types', 'contextmenu', 'cookies'],
			'contextmenu' : {'items' : custom_menu},
			'types' : {
				'types' : {
					'category' : {
						'select_node' : function(node) {
											this.toggle_node(node);
											return false;
										},		
						'icon' : { 
							'image' : '<?php echo url::base() ?>media/images/icons/file_icons/folder.png' 
						}
					},
					<?php
						$dir = new DirectoryIterator(server::base_dir() . '/media/images/icons/file_mimes');
						$s = '';

						foreach ($dir as $fileinfo) 
						{
							if (!$fileinfo->isDot()) 
							{
								$filename = pathinfo($fileinfo->getFilename(), PATHINFO_FILENAME);;

								$s .= "'" . $filename;
								$s .= "' : { 'icon' : {'image' : '";
								$s .= url::base() . "media/images/icons/file_mimes/";
								$s .= $fileinfo->getFilename();
								$s .= "'}, 'valid_children' : ['none']},";
							}

							echo $s;
						}
					?>
					'default' : {
						'icon' : { 
							'image' : '<?php echo url::base() ?>media/images/icons/file_icons/unknown.png' 
						},
						'valid_children' : ['none']
					}
				}
			}
		});
	}
	
	/*
	 * function that returns array of items for context menu
	 */
	function custom_menu(node) 
	{
		// context menu items
		var items = {};
		// assign clicked node
		file_tree_context_menu_node = node;

		// if the node type is file
		if ($(node).attr('rel') === 'category')
		// node type is file category
		{
			// show file category details item
			if (<?php echo Controller::instance()->acl_check_view('File_categories_Controller', 'details') ? 1 : 0 ?> ||
					node.attr('data-index') in file_tree_category_edit_acl)
			{
				items['show_category'] = {
											label: '<?php echo __('Show details') ?>', 
											action: function(data){},
											icon : '<?php echo url::base()?>media/images/icons/file_action/document-properties.png'
								};

			}

			// add file item
			if (<?php echo Controller::instance()->acl_check_new('Files_Controller', 'files') ? 1 : 0 ?>)
			{
				items['add_file'] = {
										label: '<?php echo __('Add new file') ?>',
										action: function (data) {},
										icon : '<?php echo url::base()?>media/images/icons/file_action/document-new.png'
									};
			}
			
			// add category item
			if (<?php echo Controller::instance()->acl_check_new('File_categories_Controller', 'file_categories') ? 1 : 0 ?>)
			{
				items['add_category'] = {
											label: '<?php echo __('Add new subcategory') ?>', 
											action: function(data){},
											icon : '<?php echo url::base()?>media/images/icons/file_action/folder-new.png'
										};
			}
			
			// edit file category item
			if (<?php echo Controller::instance()->acl_check_edit('File_categories_Controller', 'file_categories') ? 1 : 0 ?> ||
					node.attr('data-index') in file_tree_category_edit_acl)
			{
				items['edit_category'] = {
											label: '<?php echo __('Edit') ?>', 
											action: function(data){},
											icon : '<?php echo url::base()?>media/images/icons/file_action/gtk-edit.png'
								};
			}
			
			// edit file category permissions item
			if (<?php echo Controller::instance()->acl_check_edit('File_categories_Controller', 'file_categories') ? 1 : 0 ?>)
			{
				items['edit_category_permissions'] = {
														label: '<?php echo __('Edit permissions') ?>', 
														action: function(data){},
														icon : '<?php echo url::base()?>media/images/icons/file_action/lock.png'
								};
			}
			
			// delete file category item
			if (<?php echo Controller::instance()->acl_check_delete('File_categories_Controller', 'file_categories') ? 1 : 0 ?>)
			{
				items['delete_category'] = {
											label: '<?php echo __('Delete') ?>', 
											action: function (data) {},
											icon : '<?php echo url::base()?>media/images/icons/file_action/window-close.png'
										};
			}
		}
		else
		// node type is file
		{
			// show file and download items
			items['show_file'] = {
									label: '<?php echo __('Show details') ?>',
									action: function(data){},
									icon : '<?php echo url::base()?>media/images/icons/file_action/document-properties.png'
								};
			items['download'] = {
									label: '<?php echo __('Download') ?>', 
									action: function (data) {},
									icon : '<?php echo url::base()?>media/images/icons/file_action/go-bottom.png'
								};
			
			// edit file item
			if (<?php echo Controller::instance()->acl_check_edit('Files_Controller', 'files') ? 1 : 0 ?> || 
					node.attr('data-index') in file_tree_file_edit_acl)
			{
				items['edit_file'] = {
										label: '<?php echo __('Edit') ?>', 
										action: function(data){},
										icon : '<?php echo url::base()?>media/images/icons/file_action/gtk-edit.png'
								};
			}
			
			// edit file permissions item
			if (<?php echo Controller::instance()->acl_check_edit('Files_Controller', 'files') ? 1 : 0 ?>)
			{
				items['edit_file_permissions'] = {
													label: '<?php echo __('Edit permissions') ?>', 
													action: function(data){},
													icon : '<?php echo url::base()?>media/images/icons/file_action/lock.png'
								};
			}
			
			// delete file item
			if (<?php echo Controller::instance()->acl_check_delete('Files_Controller', 'files') ? 1 : 0 ?>)
			{
				items['delete_file'] = {
										label: '<?php echo __('Delete') ?>', 
										action: function (data) {},
										icon : '<?php echo url::base()?>media/images/icons/file_action/window-close.png'
								};
			}
		}

		return items;
	}
	
	/*
 	 * handler for file item clicks
	 */
	$('#file-tree a').live('click', function()
	{  
		// prevent infinite loop
		if ($(this).attr('href') !== '#')
			return false;

		// if clicked item is file
		if ($(this).parent().attr('rel') != 'category')
		{
			var file_id = $(this).parent().attr('data-index');
			
			// change href and add popup class
			$(this).attr('href', '<?php echo url_lang::base() ?>files/show/' + file_id);
			$(this).addClass('popup_link');
			
			// get id for popup link
			if (!('show_file_node' in file_tree_dialog_links))
				file_tree_dialog_links['show_file_node'] = new Array();

			if (file_id in file_tree_dialog_links['show_file_node'])
				link.attr('id', 'popup-link-' + file_tree_dialog_links['show_file_node'][file_id]);
			else
				file_tree_dialog_links['show_file_node'][file_id] = dialogs.links.add($(this));
			
			$(this).trigger('click');
		}
	});
	
	$('#vakata-contextmenu a').live('mousedown', function(e) 
	{ 
		var link = $(this);
		var node_id = file_tree_context_menu_node.attr('data-index');
		var action = $(this).attr('rel');
		var url = '';
		
		// get url
		if (file_tree_context_menu_node.attr('rel') === 'category')
		// category context menu
		{
			switch(action) 
			{
				case 'show_category':
					url = '<?php echo url_lang::base() ?>file_categories/show/' + node_id;
					break;
				case 'add_file':
					url = '<?php echo url_lang::base() ?>files/add/' + node_id;
					break;
				case 'add_category':
					url = '<?php echo url_lang::base() ?>file_categories/add/' + node_id;
					break;
				case 'edit_category':
					url = '<?php echo url_lang::base() ?>file_categories/edit/' + node_id;
					break;
				case 'edit_category_permissions':
					url = '<?php echo url_lang::base() ?>file_categories/edit_permissions/' + node_id;
					break;
				case 'delete_category':
					url = '<?php echo url_lang::base() ?>file_categories/delete/' + node_id;
					break;
			}
		}
		else
		{
			// file context menu
			switch(action) 
			{
				case 'show_file':
					url = '<?php echo url_lang::base() ?>files/show/' + node_id;
					break;
				case 'download':
					url = '<?php echo url_lang::base() ?>files/download/' + node_id;
					break;
				case 'edit_file':
					url = '<?php echo url_lang::base() ?>files/edit/' + node_id;
					break;
				case 'edit_file_permissions':
					url = '<?php echo url_lang::base() ?>files/edit_permissions/' + node_id;
					break;
				case 'delete_file':
					url = '<?php echo url_lang::base() ?>files/delete/' + node_id;
					break;	
			}
		}
		
		switch(e.which)
		{
			case 1:
				// left click
				// popup links
				if (action === 'show_file' || action === 'edit_file' || 
					action === 'show_category' || action === 'add_category' || 
					action === 'edit_category')
				{
					link.attr('href', url);
					link.addClass('popup_link');
					
					if (!(action in file_tree_dialog_links))
						file_tree_dialog_links[action] = new Array();

					if (node_id in file_tree_dialog_links[action])
						link.attr('id', 'popup-link-' + file_tree_dialog_links[action][node_id]);
					else
						file_tree_dialog_links[action][node_id] = dialogs.links.add(link);
					
					link.trigger('click');
				}
				// delete links
				else if (action === 'delete_file' || action === 'delete_category')
				{
					// close context menu
					$.vakata.context.hide();
				
					// confirm alert
					if (confirm('<?php echo __('Do you really want to delete this record') ?>?'))
						window.location.href = url
				}
				// classic links
				else
				{
					link.attr('href', url);
					link.trigger('click');
					
					window.location.href = link.attr('href');
				}
			break;
			case 2:
				// middle click
				// close context menu
				$.vakata.context.hide();
				// if action is delete - open in the same window
				if (action === 'delete_file' || action === 'delete_category')
				{
					if (confirm('<?php echo __('Do you really want to delete this record') ?>?'))
						window.location.href = url
				}
				else
				{
					// open in new window
					window.open(url);
				}
			break;
			case 3:
				// right click
				// do nothing
			break;
		}
		
		return true;
	});
	
	$(document).ready(function()
	{
		// load array of file and file category ids that current user can edit
		file_tree_file_edit_acl = JSON.parse('<?php echo json_encode($files_edit_acl) ?>');
		file_tree_category_edit_acl = JSON.parse('<?php echo json_encode($file_categories_edit_acl) ?>');
		
		// init jstree
		init_file_tree();

		// overwrite default icon class
		$('#jstree-stylesheet').append('li.jstree-open[rel=category] > a .jstree-icon {\
										 background:url("<?php echo url::base() ?>media/images/icons/file_icons/folder-open.png") 0px 0px no-repeat !important;\
								}');
		$('#jstree-stylesheet').append('li.jstree-closed[rel=category] > a .jstree-icon {\
										 background:url("<?php echo url::base() ?>media/images/icons/file_icons/folder.png") 0px 0px no-repeat !important; \
								}');
		
		// align context menu items to the left
		$('#vakata-contextmenu').css('text-align','left');
	});