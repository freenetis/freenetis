<?php
/**
 * Map in address point detail, coordinate loaded from data attributes.
 * 
 * @author Ondřej Fibich
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>

	$(document).ready(function ()
	{
		function mapycz_addr(divId, gpsx, gpsy)
		{
			var center = SMap.Coords.fromWGS84(gpsy, gpsx);
			var m = new SMap(JAK.gel(divId), center, 17);
			m.addDefaultLayer(SMap.DEF_OPHOTO);
			m.addDefaultLayer(SMap.DEF_BASE).enable();

			var layerSwitch = new SMap.Control.Layer();
			layerSwitch.addDefaultLayer(SMap.DEF_BASE);
			layerSwitch.addDefaultLayer(SMap.DEF_OPHOTO);
			m.addControl(layerSwitch, {left: "8px", top: "9px"});
			m.addControl(new SMap.Control.Sync());
			m.addDefaultControls();

			var markerLayer = new SMap.Layer.Marker();
			markerLayer.addMarker(new SMap.Marker(center, "myMarker", {}));
			m.addLayer(markerLayer);
			markerLayer.enable();
		};

		(function map_async_loader() {
			if ('Loader' in window) {
				Loader.async = true;
				Loader.load(null, null, function () {
					var $map = $('#ap_gmap');
					mapycz_addr('ap_gmap', $map.data('gpsx'), $map.data('gpsy'));
				});
			} else {
				setTimeout(map_async_loader, 1000);
			}
		})();
	});

	
	var modal = document.getElementById("modal-galery");
	var modal_picture = document.getElementById("modal-picture");
	var modal_caption = document.getElementById("modal-picture-caption");
	var current_element;
	var angle = 0, img = document.getElementById('modal-picture');
	var loader = document.getElementById('loader');

	document.getElementById('right').onclick = function() {
		angle = (angle+90)%360;
		img.className = "rotate"+angle;

	}
	document.getElementById('left').onclick = function() {
		angle = (((angle-90)%360)+360)%360;
		img.className = "rotate"+angle;
	}
	
	
	wheelzoom(document.querySelector('img#modal-picture'), modal_picture.className);

	$(document).keydown(function (e)
	{
		if (e.keyCode === 27)
		{
				$(".modal-close").click();
		}
		if (e.keyCode === 39)
		{
				$(".modal-right-arrow").click();
		}
		if (e.keyCode === 37)
		{
				$(".modal-left-arrow").click();
		}
	});

	$(".modal-picture").click(async function ()
	{
		if (detectmob())
		{
			lowScreenWidth();
		}
		
		var picture_src = $(this).parent().attr('data-src');
		modal.style.display = "block";
		loader.style.display = "block";
		await sleep(100);
		modal_picture.src = picture_src;
		
		$(modal_picture).on('load', function ()
		{
			modal_picture.style.visibility = "visible";
			loader.style.display = "none";
		});

		modal_caption.innerHTML = this.alt;
		current_element = this.parentElement;
	});

	function sleep(ms) 
	{
		return new Promise(resolve => setTimeout(resolve, ms));
	}

	$(".modal-close").click(function ()
	{
		modal_picture.className = "";
		angle = 0;
		modal.style.display = "none";
		modal_picture.style.visibility = "hidden";
	});

	
	$(".modal-right-arrow").click(async function ()
	{
		modal_picture.style.visibility = "hidden";
		modal_picture.className = "";
		angle = 0;
		if (current_element.nextElementSibling === null)
		{
			var picture_src = current_element.parentElement.firstElementChild.getAttribute('data-src');
			loader.style.display = "block";
			await sleep(100);
			modal_picture.src = picture_src;

			$(modal_picture).on('load', function ()
			{
				modal_picture.style.visibility = "visible";
				loader.style.display = "none";
			});
			modal_caption.innerHTML = current_element.parentElement.firstElementChild.children[0].alt;
			current_element = current_element.parentElement.firstElementChild;
		}
		else
		{
			var picture_src = current_element.nextElementSibling.getAttribute('data-src');
			loader.style.display = "block";
			await sleep(100);
			modal_picture.src = picture_src;

			$(modal_picture).on('load', function ()
			{
				modal_picture.style.visibility = "visible";
				loader.style.display = "none";
				$('#modal-picture').show();
			});
			modal_caption.innerHTML = current_element.nextElementSibling.children[0].alt;
			current_element = current_element.nextElementSibling;
		}
	});
	$(".modal-left-arrow").click(async function ()
	{
		modal_picture.style.visibility = "hidden";
		loader.style.display = "block";
		modal_picture.className = "";
		angle = 0;
		if (current_element.previousElementSibling === null)
		{
			var picture_src = current_element.parentElement.lastElementChild.getAttribute('data-src');
			await sleep(100);
			modal_picture.src = picture_src;

			$(modal_picture).on('load', function ()
			{
				modal_picture.style.visibility = "visible";
				loader.style.display = "none";
			});
			modal_caption.innerHTML = current_element.parentElement.lastElementChild.children[0].alt;
			current_element = current_element.parentElement.lastElementChild;
		}
		else
		{
			var picture_src = current_element.previousElementSibling.getAttribute('data-src');
			await sleep(100);
			modal_picture.src = picture_src;

			$(modal_picture).on('load', function ()
			{
				modal_picture.style.visibility = "visible";
				loader.style.display = "none";
			});
			$('#modal-picture').show();
			modal_caption.innerHTML = current_element.previousElementSibling.children[0].alt;
			current_element = current_element.previousElementSibling;
		}
	});

	function detectmob()
	{
		if (navigator.userAgent.match(/Android/i)
				|| navigator.userAgent.match(/webOS/i)
				|| navigator.userAgent.match(/iPhone/i)
				|| navigator.userAgent.match(/iPad/i)
				|| navigator.userAgent.match(/iPod/i)
				|| navigator.userAgent.match(/BlackBerry/i)
				|| navigator.userAgent.match(/Windows Phone/i)
				)
		{
			return true;
		}
		else
		{
			return false;
		}
	}

	function lowScreenWidth()
	{
		modal_caption.style.fontSize = '8px';
	}
	