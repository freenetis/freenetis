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


<script>
	var outages = JSON.parse('<?= json_encode($outages) ?>');
	var pointers = [];
	var data = [];
	var markers = [];
	var markers_aps = [];
	var coords = [];
	var cards = [];
	var layer = new SMap.Layer.Marker();
	var layer_aps = new SMap.Layer.Marker();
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

				var popis = outage.popis ? outage.popis + "\n" : "";
				var cp = [];

				adresa.detail.forEach((c) => {
					if(c.cisloPopisne)
					{
						cp.push(c.cisloPopisne);
					}
				});

				if(cp.length)
				{
					popis += '<?= __("Street numbers") ?>' + ": " + cp.join(", ");
				}

                APsArr.push({
                    address: adresa.ulice + ', ' + adresa.obec + ', ' + adresa.psc,
					popis: popis,
					cislo: outage.cislo,
					terminy: outage.terminy,
					cps: adresa.detail,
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

	var data_l = [];
	var coords_l = [];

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

			// Parse address points houses
			ap.cps.forEach((ap) => {
				var coord = SMap.Coords.fromWGS84(ap.poloha.delka, ap.poloha.sirka);
			
				data_l.push(coord);

				image = '/media/images/icons/house-electricity.png';

				var options = 
				{
					url:image,
				}

				var marker = new SMap.Marker(coord, null, options);
				marker.decorate(SMap.Marker.Feature.Card, card);
				coords_l.push(coord);
				markers_aps.push(marker);
			});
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
		m.addLayer(layer_aps);
		layer.enable();  
		
		var cz = m.computeCenterZoom(coords);
		m.setCenterZoom(cz[0], cz[1]);
		m.addDefaultControls();
		m.addControl(layerSwitch, {left:"8px", top:"9px"});

		for (var i=0;i<markers.length;i++) 
		{
			layer.addMarker(markers[i]);
		}

		for (var i=0;i<markers_aps.length;i++) 
		{
			layer_aps.addMarker(markers_aps[i]);
		}

		clusterer = new SMap.Marker.Clusterer(m);
		layer.setClusterer(clusterer);

		var listener = function(e) 
		{ 
			if(m.getZoom() > 14)
			{
				layer_aps.enable();
			}
			else
			{
				layer_aps.disable();
			}
		}

		signals = m.getSignals();
		signals.addListener(window, "zoom-start marker-click map-redraw", listener);

		if(m.getZoom() > 14)
		{
			layer_aps.enable();
		}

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

	function move(i) 
	{
		var elem = document.getElementById("bar");
		elem.style.width = i + "%";
	}
</script>