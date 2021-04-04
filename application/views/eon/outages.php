<h2><?php echo $headline ?></h2>
<script type="text/javascript" src="https://api.mapy.cz/loader.js"></script>
<script type="text/javascript">Loader.load(null, {pano: true});</script>
<?= $filter_form ?>
<div class="top-header">
	<div class="map-column">
		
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

<!-- <div class="t_count_div">
	<p><?= __("Shown tickets count");?>: &nbsp;</p>
	<p id="tickets-count-number">0</p>
</div>
<br /> -->
<!-- <table id="clustered-tickets" class="main grid_table tablesorter">
	<thead>
		<tr class='table-header map-tickets'>
			<td id="m_town"><?= __('Town')?></td>
			<td id="m_street"><?= __('Street')?></td>
			<td id="m_info"><?= __('Info')?></td>
			<td id="m_street_numbers"><?= __('Street numbers')?></td>
			<td id="m_from"><?= __('From')?></td>
			<td id="m_to"><?= __('Until point')?></td>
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
</select> -->

<script>
	var outages = JSON.parse('<?= json_encode($outages) ?>');
	var pointers = [];
	var data = [];
	var markers = [];
	var coords = [];
	var cards = [];
	var layer = new SMap.Layer.Marker();
	var clusterer;
	var signals;
	var loaded = false;
	var todo = [];
	var done = [];
	var m = new SMap(JAK.gel("m"));
	var APs = {};
	var APsArr = [];

	outages.forEach((outage) =>
	{
		if(outage.adresy && outage.terminy)
		{
			outage.adresy.forEach((adresa) => 
            {   
				var key = adresa.stredUlice.sirka + ";" + adresa.stredUlice.delka;

				// Check, if coordinates are still in czech republic
				if(adresa.stredUlice.sirka < 48.6313069 || 
					adresa.stredUlice.sirka > 51.0467775 || 
					adresa.stredUlice.delka > 18.8613303 || 
					adresa.stredUlice.delka < 12.1047386 || 
					APs[key])
					{
						return;
					}

				APs[key] = 1;

                APsArr.push({
                    address: adresa.ulice + ', ' + adresa.obec + ', ' + adresa.psc,
					popis: outage.popis,
					cislo: outage.cislo,
					terminy: outage.terminy,
                    gps: {
                        y: adresa.stredUlice.sirka,
                        x: adresa.stredUlice.delka
                    }
                })
            });
		}
	});

	function geolocate(ap) 
	{
        var address = ap.address;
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

	function get_date(date){
		let dd = date.getDate();
		let mm = date.getMonth()+1; 
		const yyyy = date.getFullYear();
		let hh = date.getHours();
		let MM = date.getMinutes();
		if(dd<10) 
		{
			dd=`0${dd}`;
		} 

		if(mm<10) 
		{
			mm=`0${mm}`;
		} 

		if(hh<10) 
		{
			hh=`0${hh}`;
		} 

		if(MM<10) 
		{
			MM=`0${MM}`;
		} 

		return `${dd}.${mm}.${yyyy} ${hh}:${MM}`;
	}

	function buildMap()
	{
		APsArr.forEach( (ap) => 
		{
            var coord = SMap.Coords.fromWGS84(ap.gps.x, ap.gps.y);
			
			data.push(coord);

            image = '/media/images/icons/drop-electricity.png';

			var options = 
			{
				url:image,
				title: ap.popis,
			}

			var card = new SMap.Card();

			var dates = "";

			ap.terminy.forEach((date) => 
			{
				var from = new Date(date.datumOd);
				var to = new Date(date.datumDo);

				dates += get_date(from) + " - " + get_date(to);
				if(date.stav)
				{
					dates += " (Nejspíše nebude realizováno)";
				}
				dates += "<br/>"
			});

			card.getBody().innerHTML += 
				'<div class="marker-popout">'
					+ '<div class="po-title"> <?=__("Outage")?> č. ' + ap.cislo + '</div>'
					+ '<div class="po-description"><i>'
						+ ap.popis
					+ '</i></div>'
					+ '<div class="po-address">'
						+ '<b>' + ap.address + '</b>'
					+ '</div>'
					+ '<div class="po-dates">'
					+ dates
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