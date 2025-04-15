<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1" />
<meta name="format-detection" content="telephone=no" />
<title><?php echo __('Map of town') ?> | <?php echo $this->settings->get('title') ?></title>
<?php echo html::stylesheet('media/css/forms.css', 'screen') ?>
<style>
	body {
		margin: 0;
		padding: 0;
		font-family: Arial, sans-serif;
	}
	
	#main {
		display: flex;
		flex-direction: row;
		height: 100vh;
	}
	
	#map {
		width: 80%;
		height: 100vh;
	}
	
	#info {
		width: 20%;
		height: 100vh;
		max-height: 100vh;
		overflow-y: auto;
		overflow-x: hidden;
	}
	
	form, h2, #selected-addresses {
		margin: 20px;
	}
</style>
<?php echo html::script('media/js/jquery.min', FALSE) ?>
<?php echo html::script('media/js/jquery-ui.min', FALSE) ?>
<?php echo html::script('media/js/jquery.ui.datepicker-cs', FALSE) ?>
<?php echo html::script('media/js/jquery.validate.min', FALSE) ?>
<?php echo html::script('media/js/jquery.cookie.min', FALSE) ?>
<script>
	
	function initMap() {
	
		var points = {
			<?php foreach ($address_points as $address_point): ?>
				<?php echo $address_point->id ?>: {
					address: '<?php echo $address_point->address ?>',
					lat: <?php echo $address_point->lat ?>,
					lng: <?php echo $address_point->lng ?>
				},
			<?php endforeach; ?>
		};
	
		var selected = [];
		
		map = new google.maps.Map(
			document.getElementById("map"),
			{
				center: {
					lat: <?php echo $address_points[0]->lat ?>,
					lng: <?php echo $address_points[0]->lng ?>,
				},
				zoom: 16
			}
		);
		
	<?php foreach ($address_points as $address_point): ?>
	
		var marker_<?php echo $address_point->id ?> = new google.maps.Marker({
			position: {
				lat: <?php echo $address_point->lat ?>,
				lng: <?php echo $address_point->lng ?>
			},
			map,
			animation: google.maps.Animation.DROP,
			icon: "<?php echo url::base() ?>media/images/map/<?php echo $address_point->type ?>.png"
		});
		
		marker_<?php echo $address_point->id ?>.addListener("click", () => {
			
			if (selected.includes(<?php echo $address_point->id ?>))
			{
				selected.pop(<?php echo $address_point->id ?>);
				marker_<?php echo $address_point->id ?>.setLabel('');
			}
			else
			{
				selected.push(<?php echo $address_point->id ?>);
				marker_<?php echo $address_point->id ?>.setLabel('X');
			}
			
			$('#selected-addresses').html('');
			
			$("form").find("input[name='selected[]']").remove();
			
			for(let i = 0; i < selected.length; i++)
			{
				$('#selected-addresses').append("<p><b>" + points[selected[i]].address + "</b></p>");
				$('#selected-addresses').append("<p><a href='<?php echo url_lang::base() ?>address_points/show/" + selected[i] + "' target='_blank'><?php echo __('Show') ?></a> | <a href='<?php echo url_lang::base() ?>address_points/edit/" + selected[i] + "' target='_blank'><?php echo __('Edit') ?></a></p>");
				
				$("form").append("<input type='hidden' name='selected[]' value='" + selected[i] + "'>");
			}
			
		});		
	<?php endforeach; ?>
	}
</script>
<script type="text/javascript" src="<?php echo url_lang::base() .'js/' . url_lang::current() .  server::query_string() ?>"></script>
</head>
<body>
	
	<div id="main">
		<div id="map"></div>
		<div id="info">
			
			<?php echo $form ?>
			
			<h2><?php echo __('Selected address points') ?></h2>
			
			<div id="selected-addresses">
				
			</div>
		</div>
	</div>
	<script src="https://maps.googleapis.com/maps/api/js?key=<?php echo Settings::get('google_maps_api_key') ?>&callback=initMap&libraries=geometry" defer></script>
	
</body>
</html>
