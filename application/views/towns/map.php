<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1" />
<meta name="format-detection" content="telephone=no" />
<title><?php echo __('Map of town') ?> | <?php echo $this->settings->get('title') ?></title>
<style>
	body {
		margin: 0;
		padding: 0;
		font-family: Arial, sans-serif;
	}
	
	#map {
		width: 100%;
		height: 100vh;
	}
</style>
<script>
	
	function initMap() {
		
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
		
		var infowindow_<?php echo $address_point->id ?> = new google.maps.InfoWindow({
			content: "<p><b><?php echo $address_point->address ?></b></p><p><a href='<?php echo url_lang::base() ?>address_points/show/<?php echo $address_point->id ?>' target='_blank'><?php echo __('Show') ?></a> | <a href='<?php echo url_lang::base() ?>address_points/edit/<?php echo $address_point->id ?>' target='_blank'><?php echo __('Edit') ?></a></p>"
		});
		
		marker_<?php echo $address_point->id ?>.addListener("click", () => {
			infowindow_<?php echo $address_point->id ?>.open({
				anchor: marker_<?php echo $address_point->id ?>,
				map,
			});
		});		
	<?php endforeach; ?>
	}
</script>
</head>
<body>
	
	<div id="map"></div>
	<script src="https://maps.googleapis.com/maps/api/js?key=<?php echo Settings::get('google_maps_api_key') ?>&callback=initMap&libraries=geometry" defer></script>
	
</body>
</html>
