<?php
$ticket_states_decoded = json_decode($ticket_states, true);
?>
<h2><?php echo $headline ?></h2>
<script type="text/javascript" src="https://api.mapy.cz/loader.js"></script>
<script type="text/javascript">Loader.load(null, {pano: true});</script>
<?php echo $filter_form;?>
<div class="top-header">
	<div class="map-column">
		<div class="map-legend">
			<div class="legend-item">
				<img src="/media/images/icons/drop-black.png"/>
				<p><?= $ticket_states_decoded[1] ?></p>		
			</div>
			<div class="legend-item">
				<img src="/media/images/icons/drop-blue.png"/>
				<p><?= $ticket_states_decoded[2] ?></p>	
			</div>
			<div class="legend-item">
				<img src="/media/images/icons/drop-red.png"/>
				<p><?= $ticket_states_decoded[3] ?></p>	
			</div>
			<div class="legend-item">
				<img src="/media/images/icons/drop-green.png"/>
				<p><?= $ticket_states_decoded[4] ?></p>	
			</div>
			<div class="legend-item">
				<img src="/media/images/icons/drop-yellow.png"/>
				<p><?= $ticket_states_decoded[5] ?></p>	
			</div>
		</div>
	</div>

	<div id='progress-bar'>
		<div id='bar'></div>
	</div>

	<div class="map-div">
		
		<div id="m" style="height:600px; width: 100%;"></div>
		<div id='panorama' style="height:600px; width:0;">
			<div id='view_panorama' style="height:600px;"></div>
			<button class="close-pano-button" hidden></button>
		</div>
	</div>
</div>
<br/>

<div class="t_count_div">
	<p><?= __("Shown tickets count");?>: &nbsp;</p>
	<p id="tickets-count-number">0</p>
</div>
<br />
<table id="clustered-tickets" class="main grid_table tablesorter">
	<thead>
		<tr class='table-header map-tickets'>
			<td id="m_id">ID</td>
			<td id="m_type"><?= __('Type')?></td>
			<td id="m_state"><?= __('State')?></td>
			<td id="m_priority"><?= __('Priority')?></td>
			<td id="m_member"><?= __('Member')?></td>
			<td id="m_author"><?= __('Author')?></td>
			<td id="m_address_point"><?= __('Address point')?></td>
			<td id=""><?= __('Anchor')?></td>
		</tr>
	</thead>
	<tbody id="body_m_tickets">
	</tbody>
</table>
<br />
<div class="pagination-container">
	<nav>
		<ul class="pagination-ul"></ul>
	</nav>
</div>
<br />
<select name="state" id="maxRows">
	<option value=10>10</option>
	<option value=20>20</option>
	<option value=30>30</option>
	<option value=40>40</option>
	<option value=50>50</option>
</select>

<script>
	var tickets = JSON.parse('<?= $tickets ?>');
	var ticket_states = JSON.parse('<?= $ticket_states ?>');
	var priorities = JSON.parse('<?= $ticket_priorities?>');
	var pointers = [];
	var data = [];
	var markers = [];
	var coords = [];
	var cards = [];
	var layer = new SMap.Layer.Marker();
	var clusterer;
	var m = new SMap(JAK.gel("m"));
	var signals;
	var loaded = false;
	var todo = [];
	var done = [];
	var m = new SMap(JAK.gel("m"));
	var APs = {};
	var APsArr = [];

	tickets.forEach((ticket) =>
	{
		if(!ticket.gps_x || !ticket.gps_y)
		{
			if(ticket.address_point && ticket.street_number)
			{
				var a = ticket.address_point;
				APs[a] = 0;
				if(!APsArr.includes(a))
				{
					APsArr.push(a);
				}
			}
		}	
	});

	function geolocate(address) 
	{
		new SMap.Geocoder(address, resFunction);
	}

	function resFunction(geocoder) 
	{
		var results = geocoder.getResults();

		for(var i = 0; i < results.length; i++)
		{
			var query = results[i].query;

			if (!results[i].results.length) 
			{
				APs[query] = null;
				continue;
			}
			
			var vysledky = results[i].results[0];
			var query = results[i].query;
			var data = [];

			APs[query] = vysledky.coords;
			percent = parseInt((1 - Object.values(APs).reduce((n, x) => n + (x == 0), 0) / APsArr.length) * 100);
		}
	}

	function timeout(ms) {
		return new Promise(resolve => setTimeout(resolve, ms));
	}

	var perIter = 10;
	var len = APsArr.length;
	var limit = parseInt(len / perIter);
	limit = (len / perIter) == limit ? limit : limit + 1;
	var percent = 0;
	 
	async function mainAsyncFunction() {
		var last = APsArr[APsArr.length - 1];
		for(var i = 0; i < limit; i++)
		{
			var tab = APsArr.slice(i*perIter, ((i+1)*perIter));
			geolocate(tab);
		}

		var max_iter = 10000;
		var old_percent = 0;
		while(max_iter)
		{
			move(percent);

			if(APs[last] !== 0)
			{
				break;
			}

			await timeout(250);
			max_iter--;
		}
		
		move(100);
		await timeout(1250);
		$('#progress-bar').hide();
		buildMap();
	}

	mainAsyncFunction();

	function buildMap()
	{
		tickets.forEach( (ticket) => 
		{
			if(!APs[ticket.address_point])
			{
				if(!ticket.gps_x || !ticket.gps_y)
				{
					return;
				}
				else 
				{
					var coord = SMap.Coords.fromWGS84(ticket.gps_y, ticket.gps_x);
				}
			}
			else
			{
				var coord = SMap.Coords.fromWGS84(APs[ticket.address_point].x, APs[ticket.address_point].y);
			}

			data.push(coord);

			switch(ticket.state)
			{
				case String(<?= Ticket_Model::STATE_NEW?>):
					image = '/media/images/icons/drop-black.png';
					break;
				case String(<?= Ticket_Model::STATE_PLANNED?>):
					image = '/media/images/icons/drop-blue.png';
					break;
				case String(<?= Ticket_Model::STATE_IN_PROGRESS?>):
					image = '/media/images/icons/drop-red.png';
					break;
				case String(<?= Ticket_Model::STATE_DONE?>):
					image = '/media/images/icons/drop-green.png';
					break;
				case String(<?= Ticket_Model::STATE_FOR_INVOICING?>):
					image = '/media/images/icons/drop-yellow.png';
					break;
			}

			var options = 
			{
				url:image,
				title:ticket.id,
				anchor: {left: 10, bottom: 32 } 
			}

			var card = new SMap.Card();

			if(ticket.comment == "")
			{
				ticket.comment = '<?= __("No comment") ?>';
			}

			card.getBody().innerHTML += 
			'<div class="marker-popout">'
				+ '<div class="po-title">' + ticket.type_name + ' - ' + ticket.member_name + '</div>'
				+ '<div class="po-info">' 
					+ '<a target="_blank" href="/ticket_system/change_ticket_state/' + ticket.id + '">' 
						+ '<b><?= __("State")?></b>' + ': ' + ticket_states[ticket.state] 
					+ '</a>' 
					+ '<div><b>' + '<?= __("Priority")?>' + '</b>' + ': ' + priorities[ticket.priority] + '</div>'
				+ '</div>'
				+ '<div class="po-description"><i>'
					+ ticket.comment
				+ '</i></div>'
				+ '<div class="po-address">'
					+ '<b>' + ticket.address_point + '</b>'
				+ '</div>'
				+ '<div class="po-additional">'
					+ '<a target="_blank" href="/ticket_system/show/' + ticket.id + '"> <?= __('Show ticket') ?> </a>'
					+ '<a target="_blank" id="pano" class="panorama_link">'
						+ '<div data-coords="' + coord + '" hidden></div>'
						+ '<?= __('Show panorama') ?>'
					+ '</a>'
				+ '</div>'
			+ '</div>';

			cards.push(card);

			var marker = new SMap.Marker(coord, null, options);
			marker.decorate(SMap.Marker.Feature.Card, card);
			coords.push(coord);
			
			markers.push(marker);
		}); 
		
		var layerSwitch = new SMap.Control.Layer(
		{
			width: 65,
			items: 2,
			page: 1
		});

		layerSwitch.addDefaultLayer(SMap.DEF_BASE);
		layerSwitch.addDefaultLayer(SMap.DEF_OPHOTO);

		var mouse = new SMap.Control.Mouse(SMap.MOUSE_PAN | SMap.MOUSE_WHEEL | SMap.MOUSE_ZOOM);
		m.addControl(new SMap.Control.Sync());
		m.addDefaultLayer(SMap.DEF_OPHOTO);
		m.addDefaultLayer(SMap.DEF_BASE).enable();
		m.addControl(mouse); 
		m.addLayer(layer);
		layer.enable();  
		
		var cz = m.computeCenterZoom(coords);
		m.setCenterZoom(cz[0], cz[1]);
		m.addDefaultControls();
		m.addControl(layerSwitch, {left:"8px", top:"9px"});

		for (var i=0;i<markers.length;i++) 
		{
			layer.addMarker(markers[i]);
		}

		clusterer = new SMap.Marker.Clusterer(m);
		layer.setClusterer(clusterer);
		showClusteredTicketList(clusterer);

		var listener = function(e) 
		{ 
			showClusteredTicketList(clusterer);
		}

		signals = m.getSignals();
		signals.addListener(window, "zoom-start marker-click map-redraw", listener);

		$('.panorama_link').live('click', function()
		{
			var divMap = $("#m");
			var divPano = $("#panorama");
			var coords = new SMap.Coords(parseFloat($(this).children('div').data('coords').replace(/[{()}]/g, '').split(",")[0]), parseFloat($(this).children('div').data('coords').replace(/[{()}]/g, '').split(",")[1]));

			$('.close-pano-button').show();
			$("#view_panorama").children().remove();

			divMap.css("width", "50%");
			divPano.css("width", "50%");

			var sync = new SMap.Control.Sync();
			m.addControl(sync);

			m.setCenterZoom(coords, 19);

			var panoramaScene = new SMap.Pano.Scene(document.querySelector("#view_panorama"));

			SMap.Pano.getBest(coords).then(function(place)
			{
				panoramaScene.show(place);
			}, function() 
			{
				alert('<?= __("Panorama for this object does not exists")?>');
			});
		});

		$('.close-pano-button').live('click', function() 
		{
			var divMap = $("#m");
			var divPano = $("#panorama");
			$("#view_panorama").children().remove();
			divMap.css("width", "100%");
			divPano.css("width", "0");

			var sync = new SMap.Control.Sync();
			m.addControl(sync);
			$('.close-pano-button').hide();
		})

		$('#maxRows').on('change', function()
		{
			pagination();
		});
	}

	function showClusteredTicketList(clusterer)
	{
		var ticketsMarkers;
		var markerClicked;
		var unclusteredMarkers = clusterer.getMarkers();
		var clusters = clusterer.getClusters();

		$('#body_m_tickets').empty();

		unclusteredMarkers.forEach((marker) => 
		{
			var coords = new SMap.Coords(marker.getCoords().x, marker.getCoords().y);
			if(coords.inMap(m, coords))
			{
				tickets.forEach((ticket) =>
				{
					if(ticket.id == marker._options.title)
					{
						appendRow(ticket, coords);
					}
				});
			}
		});

		clusters.forEach((cluster) =>
		{
			cluster._markers.forEach((marker) =>
			{
				var coords = new SMap.Coords(marker.getCoords().x, marker.getCoords().y);
				if(coords.inMap(m, coords))
				{
					tickets.forEach((ticket) =>
					{
						if(ticket.id == marker._options.title)
						{
							appendRow(ticket, coords);
						}
					});
				}
			});
		});
		pagination();
	}

	$(document).ready(function() 
	{
		pagination();
	});
	
	function appendRow(ticket, coords)
	{
		var row = 
			'<tr>'
				+'<td>' + ticket.id + '</td>'
				+ '<td>' + (ticket.type_name || '') + '</td>'
				+ '<td>' + (ticket_states[ticket.state] || '') +'</td>'
				+ '<td>' + (priorities[ticket.priority] || '') + '</td>'
				+ '<td>' + (ticket.member_name || '') + '</td>'
				+ '<td>' + ticket.user + '</td>'
				+ '<td>' + (ticket.address_point || '')  + '</td>'
				+ '<td>'
					+ '<a target="_blank" class="action_field_icon" href="/cs/ticket_system/show/' + ticket.id + '/?path_qsurl=ticket_system%2Fmap">' 
						+ '<img src="/media/images/icons/grid_action/show.png" />'
					+ '</a>'
					+ '<a target="_blank" class="action_field_icon" href="/cs/ticket_system/edit/' + ticket.id + '">' 
						+ '<img src="/media/images/icons/grid_action/edit.png" />'
					+ '</a>'
					+ '<a target="_blank" class="action_field_icon" href="/cs/ticket_system/add_comment/' + ticket.id + '/?path_qsurl=ticket_system%2Fmap">' 
						+ '<img src="/media/images/icons/grid_action/new.png" />'
					+ '</a>'
					+ '<a target="_blank" class="action_field_icon" href="/cs/ticket_system/change_ticket_state/' + ticket.id + '/?path_qsurl=ticket_system%2Fmap">' 
						+ '<img src="/media/images/icons/grid_action/transfer.png" />'
					+ '</a>'
					+ '<a target="_blank" class="panorama_link action_field_icon" >' 
						+ '<div data-coords="' + coords + '" hidden></div>'
						+ '<img class="panorama_img" src="/media/images/icons/address_point.png" />'
					+ '</a>'
				+ '</td>'
			+ '</tr>';
		
		$('#clustered-tickets').append(row);
	}

	function pagination()
	{
		var table = '#clustered-tickets';
		$('.pagination-ul').html('');
		var trnum = 0;
		var maxRows = parseInt($('#maxRows').val());
		var totalRows = $(table + ' tbody tr').length;
		$('#tickets-count-number').text(totalRows);

		$(table + ' tr:gt(0)').each(function() 
		{
			trnum++;

			if(trnum > maxRows)
			{
				$(this).hide();
			}

			if(trnum <= maxRows)
			{
				$(this).show();
			}
		})

		if(totalRows > maxRows)
		{
			var pagenum = Math.ceil(totalRows/maxRows);

			for(var i = 1; i <= pagenum;)
			{
				$('.pagination-ul').append('<li data-page="' + i + '">\<span>' + i++ + '<span></span></span>\</li>').show();
			}				
		}

		$('.pagination-ul li:first-child').addClass('active-li');

		$('.pagination-ul li').on('click', function () 
		{
			var pageNum = $(this).attr('data-page');
			var trIndex = 0;

			$('.pagination-ul li').removeClass('active-li');
			$(this).addClass('active-li');

			$(table + ' tr:gt(0)').each(function () 
			{
				trIndex++;

				if(trIndex > (maxRows * pageNum) || trIndex <= ((maxRows * pageNum) - maxRows))
				{
					$(this).hide();
				}
				else
				{
					$(this).show();
				}
			})
		})
	}

	function move(i) 
	{
		var elem = document.getElementById("bar");
		elem.style.width = i + "%";
	}
</script>