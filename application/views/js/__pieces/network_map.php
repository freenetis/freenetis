<?php
/**
 * Google API javascript view.
 * 
 * @author Jakub Juračka
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>

// Create the script tag, set the appropriate attributes
var script = document.createElement('script');
script.src = 'https://maps.googleapis.com/maps/api/js?key=<?= Settings::get("google_maps_token") ?>&callback=initMap';
script.async = true;

var triangles = [];
var init_gps = $('#google_map').data('init-coords');

if(!init_gps || !init_gps.gpsx || !init_gps.gpsy)
{
    init_gps = {
        gpsx: 49.0872561,
        gpsy: 17.8818164,
        zoom: 14
    };
}

let init_pos = {
    lat: parseFloat(init_gps.gpsx), lng: parseFloat(init_gps.gpsy)
}

var mapHandler;
var basic_layer;
var markerCluster;

console.log(init_gps.zoom);

// Attach your callback function to the `window` object
window.initMap = async function() {
    // Data
    var data = [];

    // Map handler
    mapHandler = new Google_map(
        document.getElementById("google_map"),
        init_pos,
        init_gps.zoom
    );

    map = mapHandler.object();

    // Create stack of layers
    mapHandler.create_layers_stack();

    basic_layer = new Google_map_layer(mapHandler, Google_map_layer.TYPE_BASIC);

    // Create an info window to share between markers
    basic_layer.init_info_window(); 

    // Loads device markers
    await basic_layer.create_devices_legend();

    // Wait for legend 1sec
    await timeout(1000);

    // Link callbacks to checkboxes in legend
    var checkboxes = $('input[name="device_type[]"]');
    checkboxes.change(async function()
    {   
        await timeout(500);
        update_device_markers();
    });

    // Update map
    await update_device_markers();

    // Add distance measurement
    // mapHandler.make_distance_measurement_button(() => {
    //     new Google_map_layer(mapHandler, Google_map_layer.TYPE_DISTANCE_MEASUREMENT);
    //     mapHandler.hide_distance_measurement_button();
    // });

    // Traffic info
    mapHandler.make_traffic_layer_button();

    // Handle street view to new window
    const panorama = new google.maps.StreetViewPanorama(
        document.getElementById("google_map_street_view"),
        {
            enableCloseButton: true,
            visible: false
        }
    );

    panorama.addListener("visible_changed", () => {
        let isVisible = panorama.getVisible();

        if(isVisible)
        {
            $('#google_map_street_view').css("width", "50%");
            $('#google_map').css("width", "50%");
            mapHandler.set_zoom(16);
        }
        else
        {
            $('#google_map_street_view').css("width", "0%");
            $('#google_map').css("width", "100%");
        }
    });

    panorama.addListener("position_changed", () => {
        mapHandler.object().setCenter(panorama.getPosition());
    });

    mapHandler.object().setStreetView(panorama);
};


var updating = false;

async function update_device_markers()
{
    if(updating)
    {
        return;
    }

    updating = true;
    await mapHandler.set_loader_text("<?= __("Downloading data") ?>");

    // Firstly clear all
    basic_layer.clear();

    var data = [];
    var type_ids = [];

    var checkboxes = $('input[name="device_type[]"]');
    checkboxes.filter(':checked').map(function()
    {
        type_ids.push(this.value);
    });

    try
    {
        await $.getJSON('/json/get_network_map_devices', {type_ids: type_ids.join(",")}, function (d){
            data = d;
        });
    }
    catch(e)
    {
        console.log(e);
        await mapHandler.set_loader_text("Server error.", Google_map.color_error);
        updating = false;
        return;
    }

    await mapHandler.set_loader_text("<?= __("Data downloaded.") . " " . __("Updating map.") ?>", Google_map.color_success);

    basic_layer.load_device_markers(data, true);

    // Check, if matching checkboxes are checked
    checkboxes.prop('checked', false);

    checkboxes.map(function()
    {
        if(type_ids.includes(this.value))
        {
            $(this).prop('checked', true);
        }
    });

    mapHandler.hide_loader();
    updating = false;
}


function timeout(ms) {
    return new Promise(resolve => setTimeout(resolve, ms));
}



// Append the 'script' element to 'head'
document.head.appendChild(script);