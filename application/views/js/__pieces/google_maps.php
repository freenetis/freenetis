<?php
/**
 * Google maps javascript view.
 * 
 * @author Jakub Juračka
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>


function sort_by_keys(t)
{
    const ordered = Object.keys(t).sort().reduce(
        (obj, key) => { 
          obj[key] = t[key]; 
          return obj;
        }, 
        {}
      );

    return ordered;
}


/**
 * Holds global map object
 */
var G_MAP = null;

/**
 * Google map class 
 * 
 * @author Jakub Juracka
 */
class Google_map
{
    static R = 6378.1;
    static stack_content_id = "gm_layers_stack_content";
    static loader_id = "google_map_loader";

    /** Loader colors */
    static color_warning = '#ff890d';
    static color_error = '#e32417';
    static color_success = '#18b310';
    static color_info = '#0a70c4';

    /**
     * Constructor
     * 
     * @param {object} element
     * @param {object} coordinates
     * @param {int} zoom_level
     */
    constructor(element, coordinates, zoom_level = 6)
    {
        this.coordinates = coordinates;
        this.zoom_level = zoom_level;
        this.layer_stack = [];
        this.layer_stack_content_div = null;

        this.map = new google.maps.Map(element, {
            center: this.coordinates,
            zoom: this.zoom_level,
            gestureHandling: "greedy",
        });

        G_MAP = this;

        // Add loader window
        this.add_loader_window();
    }

    /**
     * Returns Map object
     */
    object()
    {
        return this.map;
    }

    /**
     * Sets center of map
     * 
     */
    set_center(lng = null, lat = null)
    {
        this.map.setCenter(new google.maps.LatLng(lng, lat));
    }

    /**
     * Sets center of map
     * 
     */
    set_zoom(zoom = 14)
    {
        if(zoom < 1)
        {
            zoom = 1;
        }
        else if (zoom > 16)
        {
            zoom = 16;
        }

        this.map.setZoom(zoom);
    }

    /**
     * 
     * @param {object} init_position 
     * @param {float} bearing 
     * @param {float} distance 
     * @returns {object}
     */
    static compute_new_coordinates(init_position, bearing, distance)
    {
        // Convert bearing to radians
        bearing = Google_map.toRadians(bearing);
        // To radians
        let init_lat = Google_map.toRadians(init_position.x);
        let init_long = Google_map.toRadians(init_position.y);

        let res_lat = Math.asin(Math.sin(init_lat)*Math.cos(distance/this.R) +
                        Math.cos(init_lat)*Math.sin(distance/this.R)*Math.cos(bearing));

        let res_long = init_long + Math.atan2(Math.sin(bearing)*Math.sin(distance/this.R)*Math.cos(init_lat),
                Math.cos(distance/this.R)-Math.sin(init_lat)*Math.sin(res_lat));

        return {
            lat: Google_map.toDegres(res_lat),
            lng: Google_map.toDegres(res_long)
        };
    }

    /**
     * Converts degrees to radians
     * 
     * @param {float} val 
     * @returns {float}
     */
    static toRadians(val)
    {
        return val * (Math.PI / 180);
    }

    /**
     * Radians to degrees
     * 
     * @param {float} val 
     * @returns {float}
     */
    static toDegres(val)
    {
        return val / (Math.PI / 180);
    }

    /**
     * Computes distance between two coordinates in kilometres
     * 
     * @param {object} position_1
     * @param {object} position_2
     * 
     */
    static compute_distance(position_1, position_2)
    {
        var lat1 = position_1.x;
        var lat2 = position_2.x;
        var lng1 = position_1.y;
        var lng2 = position_2.y;

        let fi1 = this.toRadians(lat1);
        let fi2 = this.toRadians(lat2);
        let d_fi = this.toRadians(lat2 - lat1);
        let d_lambda = this.toRadians(lng2 - lng1);

        const a = Math.sin(d_fi/2) * Math.sin(d_fi/2) + Math.cos(fi1) * Math.cos(fi2) * 
            Math.sin(d_lambda/2) * Math.sin(d_lambda / 2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));

        return this.R * c; // [Km]
    }

    /**
     * Computes bearing between two coordinates in degrees
     * Ref: https://www.movable-type.co.uk/scripts/latlong.html
     * 
     * @param {object} position_1
     * @param {object} position_2
     * 
     * @return {object}
     */
    static compute_bearing(position_1, position_2)
    {
        var lat1 = position_1.x;
        var lat2 = position_2.x;
        var lng1 = position_1.y;
        var lng2 = position_2.y;

        let fi1 = this.toRadians(lat1);
        let fi2 = this.toRadians(lat2);
        let lb1 = this.toRadians(lng1);
        let lb2 = this.toRadians(lng2);

        const y = Math.sin(lb2 - lb1) * Math.cos(fi2);
        const x = Math.cos(fi1) * Math.sin(fi2) - 
                Math.sin(fi1) * Math.cos(fi2)*Math.cos(lb2-lb1);

        const z = Math.atan2(y,x);

        return (z*180/Math.PI + 360) % 360; // Degrees [°]
    }

    /**
     * Add loader window
     */
    async add_loader_window() {
        let position = google.maps.ControlPosition.TOP_CENTER;

        var b = document.createElement("div");
        b.id = Google_map.loader_id;
        b.innerHTML = "";

        this.map.controls[position].push(b);

        await timeout(500)
        this.hide_loader();
    }

    /**
     * Sets loader text
     */
    async set_loader_text(text, color = Google_map.color_info, dismiss_time = false)
    {
        let content = "... " + text + " ...";

        this.show_loader();
        $('#' + Google_map.loader_id).css('color', color);
        $('#' + Google_map.loader_id).css('border-color', color);
        $('#' + Google_map.loader_id).css('left', "calc(50% - " + (content.length*2.5) + "px)");
        $('#' + Google_map.loader_id).html(content);

        if(!dismiss_time)
        {
            await timeout(100)
        }
        else
        {
            await timeout(dismiss_time);
            this.hide_loader();
        }
    }

    show_loader()
    {
        $('#' + Google_map.loader_id).show();
    }

    hide_loader()
    {
        $('#' + Google_map.loader_id).hide();
    }

    /**
     * Makes button for traffic layer
     */
    make_traffic_layer_button()
    {
        let position = google.maps.ControlPosition.RIGHT_TOP;

        var b = document.createElement("div");
        b.classList.add("g_traffic_button");
        b.innerHTML = "<div title='<?= __("Traffic info") ?>'></div>";

        this.map.controls[position].push(b);

        let t = this;

        $('.g_traffic_button').on('click', function()
        {
            if(t.traffic_layer_visible)
            {
                t.hide_traffic_layer();
            }
            else
            {
                t.show_traffic_layer();
            }
        });
    }

    /**
     * Shows traffic layer
     */
    show_traffic_layer()
    {
        if(!this.traffic_layer)
        {
            this.traffic_layer = new google.maps.TrafficLayer();
        }

        this.traffic_layer.setMap(this.object());
        this.traffic_layer_visible = true;

        $('.g_traffic_button').addClass("g_traffic_button_active");
    }

    /**
     * Hides traffic layer
     */
    hide_traffic_layer()
    {
        if(!this.traffic_layer)
        {
            return;
        }

        this.traffic_layer.setMap(null);
        this.traffic_layer_visible = false;

        $('.g_traffic_button').removeClass("g_traffic_button_active");
    }

    /**
     * Makes button for distance measurement layer
     */
    make_distance_measurement_button(callback = function(){})
    {
        let position = google.maps.ControlPosition.RIGHT_BOTTOM;

        var b = document.createElement("div");
        b.classList.add("g_measurement_button");
        b.innerHTML = "<div title='<?= __("Distance measurement") ?>'></div>";

        this.map.controls[position].push(b);

        let t = this;

        $('.g_measurement_button').on('click', callback);
    }

    hide_distance_measurement_button()
    {
        $('.g_measurement_button').hide();
    }

    show_distance_measurement_button()
    {
        $('.g_measurement_button').show();
    }

    /**
     * Creates stack of layers
     */
    create_layers_stack()
    {
        var m = document.createElement("div");
        m.classList.add("gm_layers_stack");

        var t = document.createElement("div");
        t.classList.add("gm_layers_stack_title")
        t.innerHTML = "<?= __("Map layers") ?>";

        var c = document.createElement("div");
        c.classList.add("gm_layers_stack_content");
        c.setAttribute("id", this.stack_content_id);

        m.appendChild(t);
        m.appendChild(c);

        this.layer_stack_content_div = c;

        this.map.controls[google.maps.ControlPosition.LEFT_TOP].push(m);
    }

    /**
     * Adds layer to the stack
     * 
     * @param {Google_map_layer} layer
     * 
     */
    add_layer_to_stack(layer)
    {
        if(!layer)
        {
            console.log("Invalid layer.");
            return;
        }

        // No add more than 1 distance measurement
        if(layer.type == Google_map_layer.TYPE_DISTANCE_MEASUREMENT)
        {
            for(var i = 0; i < this.layer_stack.length; i++)
            {
                if(this.layer_stack[i].type == Google_map_layer.TYPE_DISTANCE_MEASUREMENT)
                {
                    return false;
                }
            }
        }

        // Hide basic layer while adding second layer
        if(this.layer_stack.length == 1)
        {
            this.layer_stack[0].hide();
            $('.gm_devices_legend').hide();  
        }

        this.layer_stack.push(layer);

        // Rerender
        this.update_stack_content();

        return (this.layer_stack.length - 1);
    }

    /**
     * Updates layer stack content
     * 
     */
    async update_stack_content()
    {
        // Clear all
        this.layer_stack_content_div.innerHTML = "";

        // Add new layer list
        for(var i = this.layer_stack.length -1; i >= 0; i--)
        {
            var l = this.layer_stack[i];

            var el = document.createElement("div");
            var nl = document.createElement("div");

            // Add number
            var n = document.createElement("div");
            n.innerHTML = i+1;

            // Add label
            var label = document.createElement("div");
            label.innerHTML = l.get_enum_type();

            // Add actions
            var as = document.createElement("div");
            as.classList.add("gm-icons");

            var a1 = document.createElement("div");
            var a2 = document.createElement("div");

            if(l.is_visible())
            {
                a1.classList.add("gm-eye");
                a1.title = "<?= __("Hide layer") ?>";
            }
            else
            {   
                a1.classList.add("gm-eye-cross");
                a1.title = "<?= __("Show layer") ?>";
            }

            a2.classList.add("gm-cross");
            a2.title = "<?= __("Delete layer") ?>";

            a1.setAttribute("data-layer-index", i);
            a2.setAttribute("data-layer-index", i);

            as.appendChild(a1);

            if(l.type != Google_map_layer.TYPE_BASIC)
            {
                as.appendChild(a2);
            }

            nl.appendChild(n);
            nl.appendChild(label);
            el.appendChild(nl);
            el.appendChild(as);

            this.layer_stack_content_div.appendChild(el);
        }

        this.update_stack_callbacks();
    }

    /**
     * Updates stack button callbacks
     */
    async update_stack_callbacks(quick = false)
    {
        if(this.updating_stack_callbacks)
        {
            return;
        }

        this.updating_stack_callbacks = true;

        // APPENDCHILD IS NOT ASYNC!
        // Timeout must be set
        if(!quick)
        {
            await timeout(500);
        }

        var ls = this.layer_stack;
        var o = this;

        // Add callbacks
        $('.gm-eye-cross').on('click', function()
        {
            let index = $(this).data('layer-index');
            
            if(index == 0)
            {
                $('.gm_devices_legend').show();  
            }

            // Show layer data
            ls[index].show();

            this.classList.toggle('gm-eye-cross');
            this.classList.add('gm-eye');

            o.update_stack_callbacks(true);
        });

        // Add callbacks
        $('.gm-eye').on('click', function()
        {
            let index = $(this).data('layer-index');

            // If main layer, then show also device_types overlay
            if(index == 0)
            {
                $('.gm_devices_legend').hide();  
            }

            // Hide layer data
            ls[index].hide();

            this.classList.toggle('gm-eye');
            this.classList.add('gm-eye-cross');

            o.update_stack_callbacks(true);
        });

        // Add callbacks
        $('.gm-cross').on('click', function()
        {
            let index = $(this).data('layer-index');

            o.pop_layer(index);

            // Update stack
            o.update_stack_content();
        });

        this.updating_stack_callbacks = false;
    }

    pop_last_layer()
    {
        let index = this.layer_stack.length - 1;
        let ls = this.layer_stack;

        if(index == 0)
        {
            return;
        }

        // If blocked, then end
        if(ls[index].blocking)
        {
            return;
        }

        // hide layer data
        ls[index].hide();

        // Remove layer from list
        let t = ls.filter((value, i, arr) => {
            return i != index;
        });

        this.layer_stack = t;

        // If remains just basic layer, show it
        if(this.layer_stack.length == 1)
        {
            this.layer_stack[0].show();
        }

        // Update stack
        this.update_stack_content();
    }

    pop_layer(index)
    {
        let ls = this.layer_stack;

        if(index == 0 || index >= ls.length)
        {
            return;
        }

        // If blocked, then end
        if(ls[index].blocking)
        {
            return;
        }

        // hide layer data
        ls[index].hide();

        if(ls[index].type == Google_map_layer.TYPE_DISTANCE_MEASUREMENT)
        {
            this.show_distance_measurement_button();
        }

        // Remove layer from list
        let t = ls.filter((value, i, arr) => {
            return i != index;
        });

        this.layer_stack = t;

        // If remains just basic layer, show it
        if(this.layer_stack.length == 1)
        {
            this.layer_stack[0].show();

            $('.gm_devices_legend').show();  
        }

        // Update stack
        this.update_stack_content();
    }
}




/**
 * Map layer class
 */
class Google_map_layer
{
    // Layer types
    static TYPE_BASIC = 1;
    static TYPE_LINK_MAP = 2;
    static TYPE_DEVICE_BEAM = 3;
    static TYPE_DISTANCE_MEASUREMENT = 4;

    // Layer enum types
    static enum_types = {
        '1': "<?= __("Basic layer") ?>",
        '2': "<?= __("Device link") ?>",
        '3': "<?= __("Signal direction") ?>",
        '4': "<?= __("Distance measurement") ?>"
    }

    /**
     * Constructor
     * 
     * @param {Google_map} map
     */
    constructor(map, type = Google_map_layer.TYPE_BASIC)
    {
        this.map = map;
        this.info_window = null;
        this.type = type;
        this.visible = true;
        this.blocking = false;

        this.popup_active_index = 0;
        // this.popup_active_marker_index = null;
        this.popup_element = null;
        
        this.markers = [];
        this.google_markers = [];
        this.markerClusterer = null;
        this.lines = [];

        // Add new layer to the map stack
        this.layer_stack_index = this.map.add_layer_to_stack(this);

        if(this.layer_stack_index === false)
        {
            return;
        }

        // Distance measurement
        if(this.type == Google_map_layer.TYPE_DISTANCE_MEASUREMENT)
        {
            this.init_distance_measurement();
            this.distance_info_windows = [];
        }
    }

    /**
     * Indicates, that data are loading and layer cannot be deleted
     */
    block()
    {
        this.blocking = true;
    }

    /**
     * Unblock layer
     */
    unblock()
    {
        this.blocking = false;
    }

    init_distance_measurement()
    {
        let o = this;
        let map = this.map.object();

        let distance_window = document.createElement("div");
        distance_window.classList.add("measurement_window");
        let distance_content = document.createElement("div");
        distance_content.setAttribute("id", "measurment_detail");
        distance_window.innerHTML = "<?= __("Distance") ?>:";
        distance_window.appendChild(distance_content);

        // if(!$('#measurment_detail'))
        // {
            // this.map.object().controls[google.maps.ControlPosition.TOP_CENTER].push(distance_window);
        // }

        // Add listener
        this.map.object().addListener("click", (e) => {
            if(o.google_markers.length > 1)
            {
                return;
            }

            let pos = e.latLng;
            let label = o.markers.length + 1;

            // Make new marker
            let marker = new google.maps.Marker({
                position: pos,
                map,
                title: "<div><?= __("Position") ?>: " + pos + "</div>",
                label: label.toString(),
                animation: google.maps.Animation.DROP,
                draggable: true
            });

            // Set callback for position change of marker
            google.maps.event.addListener(marker, "position_changed", () => {
                o.remake_distance_info_windows();
                o.redraw_distance_lines();
            })

            o.markers.push(marker);
            o.google_markers.push(marker);
            marker.setMap(o.map.object());

            // Set marker listener
            marker.addListener("click", () => {
                o.remake_distance_info_windows();
            });

            o.redraw_distance_lines();
            o.remake_distance_info_windows();
        });
    }

    redraw_distance_lines()
    {
        // Hide all lines
        this.lines.forEach(function(el, i)
        {
            el.setMap(null);
        });
        this.lines = [];

        for(var i = 0; i < this.markers.length - 1; i++)
        {
            let first = this.markers[i];
            let second = this.markers[i+1];

            let path = [
                first.getPosition(),
                second.getPosition()
            ];

            let line = new google.maps.Polyline({
                map: first.getMap(),
                path: path,
                strokeColor: "#f79000",
                strokeWeight: 4,
                // editable: true,
                // draggable: true
            });

            this.lines.push(line);
        }
    }

    remake_distance_info_windows()
    {
        // Clear info windows
        this.distance_info_windows.forEach((e, i) => {
            e.close();
        });

        let o = this;
        let map = this.map.object();

        this.distance_info_windows = [];

        let first = this.markers[0];
        let second = this.markers[1];

        // Make info window for markers and print position
        // iw.setContent(first.getTitle())
        // iw.open(this.map.object(), first);S

        // this.distance_info_windows.push(iw);

        if(!second)
        {
            return;
        }

        // Compute distance betweem points
        let distance = Google_map.compute_distance({
            x: first.getPosition().lat(),
            y: first.getPosition().lng()
        },
        {
            x: second.getPosition().lat(),
            y: second.getPosition().lng()
        })

        let bearing = Google_map.compute_bearing({
            x: first.getPosition().lat(),
            y: first.getPosition().lng()
        },
        {
            x: second.getPosition().lat(),
            y: second.getPosition().lng()
        });

        // Get tip position
        let tip_position = Google_map.compute_new_coordinates(
            {
                x: first.getPosition().lat(),
                y: first.getPosition().lng()
            },
            bearing,
            distance / 2
        );

        // To metres
        distance = Math.round(distance * 10000) / 10;

        // Make info window for markers and print position
        // let iw2 = new google.maps.InfoWindow();
        // iw2.setContent(second.getTitle())
        // iw2.open(this.map.object(), second);

        // this.distance_info_windows.push(iw);
        // this.distance_info_windows.push(iw2);

        // Update distance info
        $('#measurment_detail').html(distance + "m");
    }

    reload_popup_index()
    {
        this.popup_active_index = 0;
        
        let t = $('.google-popup-content[id=popup_element_' + this.layer_stack_index + "]");
        
        if(!t || !t.length)
        {
            console.log('Target not found.');
            this.popup_element = null;
            return;
        }

        t = $(t)[0];
        this.popup_element = $(t).children();

        if(!this.popup_element.length)
        {
            console.log('No elements found.');
            this.popup_element = null;
            return;
        }
    }

    popup_next()
    {
        if(!this.popup_element)
        {
            console.log("No popup element");
            return;
        }

        let i = this.popup_active_index;

        if(i === null)
        {
            this.popup_active_index = 0;
        }
        else
        {
            let size = this.popup_element.length;

            if(i+1 >= size)
            {
                this.popup_active_index = 0;
            }
            else
            {
                this.popup_active_index++;
            }
        }

        this.popup_show();
    }

    popup_prev(){
        if(!this.popup_element)
        {
            console.log("No popup element");
            return;
        }

        let i = this.popup_active_index;

        if(i === null)
        {
            this.popup_active_index = 0;
        }
        else
        {
            let size = this.popup_element.length;

            if(!i)
            {
                this.popup_active_index = size-1;
            }
            else
            {
                this.popup_active_index--;
            }
        }

        this.popup_show();
    }

    popup_show()
    {
        if(!this.popup_element || !this.popup_element.length)
        {
            console.log("No popup element in popup_show.");
            return;
        }

        $(this.popup_element).hide();
        $($(this.popup_element)[this.popup_active_index]).css('display', 'flex');
    }

    /**
     * Returns enum type
     * 
     * @return {string}
     */
    get_enum_type()
    {
        return Google_map_layer.enum_types[this.type.toString()];
    }

    /**
     * Checks, if layer is visible
     * 
     * @return {boolean}
     */
    is_visible()
    {
        return this.visible;
    }


    /**
     * Clears layer
     */
    clear()
    {
        // Hide all
        this.hide();

        // Clear variables
        this.markerClusterer = null;
        this.markers = [];
        this.google_markers = [];
        this.lines = [];
        this.distance_info_windows = [];
    }

    /**
     * Shows all layer elements
     */
    show() {
        this.show_all_markers();
        this.show_markers_beams();

        var t = this;

        this.lines.forEach(function(el, i)
        {
            el.setMap(t.map.object());
        });

        this.visible = true;
    }

    /**
     * Hides all layer elements
     */
    hide()
    {
        this.hide_all_markers();
        this.hide_markers_beams();
        this.lines.forEach(function(el, i)
        {
            el.setMap(null);
        });
        this.visible = false;

        if(this.distance_info_windows)
        {
            this.distance_info_windows.forEach(function(el, i)
            {
                el.setMap(null);
            });
        }
    }


    /**
     * Hides marker beams
     */
    hide_markers_beams()
    {
        this.markers.forEach((el, i) => {
            if(el instanceof Device_marker)
            {
                el.hide_beams();
            }
        });
    }

    /**
     * Shows marker beams
     */
    show_markers_beams()
    {
        this.markers.forEach((el, index) => {
            if(el instanceof Device_marker)
            {
                el.show_beams();
            }
        });
    }

    /**
     * Hides all layer markers
     */
    hide_all_markers()
    {
        if(this.markerClusterer)
        {
            this.markerClusterer.clearMarkers();
        }
        else
        {
            for(var i = 0; i < this.google_markers.length; i++)
            {
                let el = this.google_markers[i];
                el.setMap(null);
            }
        }
    }

    /**
     * Shows all markers
     */
    show_all_markers()
    {
        if(this.markerClusterer)
        {
            this.markerClusterer.addMarkers(this.google_markers);
        }
        else
        {
            for(var i = 0; i < this.google_markers.length; i++)
            {
                let el = this.google_markers[i];
                el.setMap(this.map.object());
            }
        }
    }

    /**
     * Creates info window
     */
    init_info_window()
    {
        if(!this.info_window)
        {
            this.info_window = new google.maps.InfoWindow();
        }
    }

    /**
     * Returns info window object
     */
    get_info_window()
    {
        return this.info_window;
    }

    /**
     * Returns markers
     * 
     */
    get_markers()
    {
        return this.markers;
    }

    /**
     * 
     * @param 
     */
    get_google_markers()
    {
        return this.google_markers;
    }

    /**
     * Insert device link markers
     * 
     * @param {int} device_id 
     */
    async load_device_link(device_id)
    {
        let d;
        try
        {
            await $.getJSON('/json/get_device_link_data', {id: device_id}, function (data, status){
                d = data;
            });
        }
        catch(e)
        {
            d = null;
        }

        if(!d)
        {
            alert("<?= __("Device link not found.") ?>");
            return false;
        }

        console.log(d);

        let gps_all = {};

        this.markers = d.map((row, index) => {
            let gps = row.gps;
            let gpsData = row.data;
            let t = {
                max_order: 0,
                min_order: 100,
                max: null,
                min: null
            }

            gpsData.forEach(function(el, i)
            {
                if(el.order > t.max_order)
                {
                    t["max_order"] = el.order;
                    t['max'] = el;
                }

                if(el.order < t.min_order)
                {
                    t["min_order"] = el.order;
                    t['min'] = el;
                }
            });

            gps_all[t.min_order] = [
                t.min,
                t.max
            ];

            return new Device_marker(gps, gpsData, index, this);
        });

        // Save raw markers
        this.google_markers = this.markers.map((row, index) => {
            return row.getMarker();
        });

        let m = this.map;
        let marker_layer = this;

        this.show_all_markers();

        this.init_info_window();

        this.set_marker_click_listener();

        // Show all lines
        let ks = Object.keys(gps_all);
        let map = this.map.object();
        for(var i = 0; i < ks.length - 1; i++)
        {   
            let k1 = ks[i];
            let k2 = ks[i+1];

            let d1 = gps_all[k1][gps_all[k1].length - 1];
            let d2 = gps_all[k2][0];

            let line = new Line(
                this, 
                d1["gps"], 
                d2["gps"],
                {
                    path: google.maps.SymbolPath.CIRCLE,
                    scale: 3,
                    strokeColor: '#3b86ff'
            });

            let iw = this.info_window;

            let whisper_content = "<div class='link_whisper'>" + 
                    "<b><?= __("Link info") ?></b>" +
                    "<div class='link_whisper_row'>" + 
                        "<div><label><?= __("Device name") ?></label>" + d1.name + "</div>" +
                        "<span class='row_arrow'></span>" + 
                        "<div><label><?= __("Device name") ?></label>" + d2.name + "</div>" +
                    "</div>" + 
                    "<div class='link_whisper_row'>" + 
                        "<div><label><?= __("Order") ?></label>" + d1.order + "</div>" +
                        "<span class='row_arrow'></span>" + 
                        "<div><label><?= __("Order") ?></label>" + d2.order + "</div>" +
                    "</div>" + 
                    "<div class='link_whisper_row'>" + 
                        "<div><label><?= __("Type") ?></label>" + d1.type + "</div>" +
                        "<span class='row_arrow'></span>" + 
                        "<div><label><?= __("Type") ?></label>" + d2.type + "</div>" +
                    "</div>" + 
                    "<div class='link_whisper_row'>" + 
                        "<div><label><?= __("Status") ?></label>" + d1.status + "</div>" +
                        "<span class='row_arrow'></span>" + 
                        "<div><label><?= __("Status") ?></label>" + d2.status + "</div>" +
                    "</div>";

                
                if(d1.downtime || d2.downtime)
                {
                    whisper_content += "<div class='link_whisper_row'>" + 
                            "<div><label><?= __("Downtime") ?></label>" + d1.downtime + "</div>" +
                            "<span class='row_arrow'></span>" + 
                            "<div><label><?= __("Downtime") ?></label>" + d2.downtime + "</div>" +
                        "</div>";
                }

                whisper_content += "</div>";

            // Show whisper if clicked
            line.get_object().addListener("click", function(ev)
            {
                iw.setContent(whisper_content);
                iw.setPosition({
                    lat: ev.latLng.lat(),
                    lng: ev.latLng.lng()
                });
                iw.open(map);
            });

            this.lines.push(
                line
            );
        }

        this.set_closeclick_callback();

        return true;
    }   

    /**
     * Creates devices legend
     */
    create_devices_legend()
    {
        var m = document.createElement("div");
        m.classList.add("gm_devices_legend");

        var t = document.createElement("h4");
        t.innerHTML = "<?= __("Device types") ?>";

        m.appendChild(t);

        let icons = Device_marker.icons;

        for(var i = 0; i < Device_marker.types.length; i++)
        {
            let sc = Device_marker.types[i];

            var e = document.createElement("div");
            var cb = document.createElement("input");
            var l = document.createElement("label");
            var im = document.createElement("img");

            cb.setAttribute("type", "checkbox");
            cb.setAttribute("name", "device_type[]");
            cb.setAttribute("value", Device_marker.type_ids[sc]);

            if(sc == "ap"){
                cb.setAttribute("checked", "true");
            }

            l.innerHTML = sc;
            im.src = icons[sc];

            e.appendChild(cb);
            e.appendChild(im);
            e.appendChild(l);

            m.appendChild(e);
        }

        this.map.object().controls[google.maps.ControlPosition.LEFT_BOTTOM].push(m);
    }


    /**
     * Set layer device markers
     * 
     * @param {object} data 
     */
    load_device_markers(data, clustering = false)
    {
        if(!data)
        {
            return;
        }

        this.markers = data.map((row, index) => {
            let gps = row.gps;
            let gpsData = row.data;
            return new Device_marker(gps, gpsData, index, this);
        });

        this.google_markers = this.markers.map((row, index) => {
            return row.getMarker();
        });

        this.set_marker_click_listener();

        if(clustering)
        {
            this.markerClusterer = new MarkerClusterer(this.map.object(), this.google_markers, {
                averageCenter: true,
                ignoreHidden: true,
                styles: [{
                    url: "<?= url_lang::base() ?>media/images/icons/maps/cluster_blue.png",
                    width: 55,
                    height: 55,
                    textColor: 'white',
                    backgroundPosition: 'center'
                }]
            });
        }
        else
        {
            this.google_markers.forEach((marker, i)=>{
                marker.setMap(this.map.object());
            });
        }

        this.set_closeclick_callback();

        this.visible = true;

        this.map.update_stack_content();
    }

    set_marker_click_listener()
    {
        let map = this.map;
        let markers = this.markers;
        let layer = this;

        // Set markers listeners
        this.google_markers.forEach((marker, i)=>{
            marker.addListener('click', async () => {
                for(var j in this.google_markers)
                {
                    this.google_markers[j].setAnimation(null);
                }

                marker.setAnimation(google.maps.Animation.BOUNCE)
                
                this.init_info_window();

                let infoWindow = this.get_info_window();

                infoWindow.close();
                infoWindow.setContent(marker.getTitle());
                await infoWindow.open(marker.getMap(), marker);

                layer.reload_popup_index();
                layer.popup_show();

                let btn = $('.google-popup-content[id=popup_element_' + this.layer_stack_index + "]");

                if(btn)
                {
                    btn = btn.parent();
                    let left_btn = $(btn).find('.google-marker-popup-arrow-left');
                    let right_btn = $(btn).find('.google-marker-popup-arrow-right');

                    $(left_btn).on('click', function()
                    {
                        layer.popup_prev();
                    });

                    $(right_btn).on('click', function()
                    {
                        layer.popup_next();
                    });
                }
                // After show, link button callbacks
                $('.btn-link').on('click', async function()
                {
                    let marker_index = $(this).data('marker-index');
                    let device_index = $(this).data('device-index');
                    let device_id = $(this).data('device-id');

                    let g_link_layer = new Google_map_layer(map, Google_map_layer.TYPE_LINK_MAP);
                    g_link_layer.block();

                    let result = await g_link_layer.load_device_link(device_id);
                    if(!result)
                    {
                        g_link_layer.unblock();
                        map.pop_layer(g_link_layer.layer_stack_index);
                    }
                    g_link_layer.unblock();
                });

                // After show, link button callbacks
                $('.btn-detail').on('click', function()
                {
                    let device_id = $(this).data('device-id');
                    window.open('<?= url_lang::base() ?>devices/show/' + device_id, '_blank');
                });

                // After show, link button callbacks
                $('.btn-beam').on('click', async function()
                {
                    let marker_index = $(this).data('marker-index');
                    let device_index = $(this).data('device-index');
                    let device_id = $(this).data('device-id');

                    let g_beam_layer = new Google_map_layer(map, Google_map_layer.TYPE_DEVICE_BEAM);
                    g_beam_layer.block();

                    try
                    {
                        map.set_loader_text("<?= __("Downloading data") ?>");
                        let r = await g_beam_layer.show_beam_angle(device_id);
                        if(!r)
                        {
                            throw 'Error';
                        }
                    }
                    catch(e)
                    {
                        g_beam_layer.unblock();
                        map.pop_layer(g_beam_layer.layer_stack_index);
                    }

                    g_beam_layer.unblock();
                });
            });
        });
    }

    set_closeclick_callback()
    {
        if(!this.info_window)
        {
            this.init_info_window();
        }

        let gm = this.google_markers;

        google.maps.event.addListener(this.info_window,'closeclick',function()
        {
            for(var i in gm)
            {
                gm[i].setAnimation(null);
            }
    });
    }

    async load_device(device_id)
    {
        let d;
        await $.getJSON('/json/gm_get_device_detail', {id: device_id}, function (data){
            d = data;
        })

        return d;
    }


    async show_beam_angle(device_id)
    {
        let device_data = await this.load_device(device_id);

        if(!device_data)
        {
            console.log('No device data.');
            return false;
        }

        let dev_marker = new Device_marker(
            device_data.gps,
            [device_data],
            0,
            this
        );

        this.markers.push(dev_marker);
        this.google_markers.push(dev_marker.getMarker());

        let dev = dev_marker.getDevice(0);

        let data = await dev.get_beam_angle_data();

        this.map.set_loader_text("<?= __("Connecting to device.")?>", Google_map.color_info);
        let connected_devices = await dev.get_connected_devices(true);

        if(!connected_devices) // If not found realtime, try to get database data
        {
            await this.map.set_loader_text("<?= __("Cannot get realtime data.")?> <?= __("Getting local data.") ?>", Google_map.color_warning, 2000);
            connected_devices = await dev.get_connected_devices(false);
        }

        if(!connected_devices) 
        {
            console.log("Cannot find data");
            this.map.set_loader_text("<?= __("Cannot get device data.") ?>", Google_map.color_error);
            return false;
        }

        connected_devices = Object.values(connected_devices);

        for(var i = 0; i < connected_devices.length; i++)
        {
            let d = connected_devices[i];

            if(!d.gps || !d.gps.gpsx || !d.gps.gpsy)
            {
                continue;
            }

            let m = new Device_marker(
                d.gps,
                [d],
                i+1,
                this
            )

            // Show lines between AP and device
            this.lines.push(new Line_dashed(
                this,
                device_data.gps,
                d.gps,
            ))

            this.markers.push(m);
            this.google_markers.push(m.getMarker());
        }

        this.show_all_markers();

        this.set_marker_click_listener();

        this.set_closeclick_callback();

        // Show beam
        dev_marker.show_beam_angle(0);

        // Center map
        this.map.set_center(device_data.gps.gpsx, device_data.gps.gpsy);
        this.map.set_zoom(15);

        this.map.set_loader_text("<?= __("Data downloaded.")?>", Google_map.color_success, 4000);

        return true;
    }
}


/**
 * 
 * 
 */
class Basic_marker
{
    /**
     * Constructor
     * 
     */
    constructor(gpsData, label)
    {
        this.gpsx = gpsData.gpsx;
        this.gpsy = gpsData.gpsy;
        this.label = label;

        this.marker = new google.maps.Marker({
            position,
            icon: icon,
            index: index,
            title: this.make_popup_content(data, index, gps),
            label: label,
            optimized: true,
            animation: google.maps.Animation.DROP
        });
    }   
}


/**
 * Device marker class
 */
class Device_marker
{
    /**
     * Map icons
     */
    static tip_icons = {
        ap: "/media/images/icons/maps/tip_access_point.png",
        cctv: "/media/images/icons/maps/tip_cctv.png",
        client: "/media/images/icons/maps/tip_client.png",
        home: "/media/images/icons/maps/tip_home.png",
        router: "/media/images/icons/maps/tip_router.png",
        switch: "/media/images/icons/maps/tip_switch.png",
    };

    /**
     * Whisper icons
     */
    static icons = {
        ap: "/media/images/icons/maps/access_point.png",
        cctv: "/media/images/icons/maps/cctv.png",
        client: "/media/images/icons/maps/client.png",
        home: "/media/images/icons/maps/home.png",
        router: "/media/images/icons/maps/router.png",
        switch: "/media/images/icons/maps/switch.png",
    };

    static types = ["ap", "cctv", "client", "router", "switch"];

    /**
     * Device type ids
     */
    static type_ids = {
        ap: 62,
        cctv: 98,
        client: 8,
        router: 9,
        switch: 10,
    };

    get_icon(type, tip = false)
    {
        switch(type.toString().toLowerCase())
        {
            case "ap":
                return tip ? Device_marker.tip_icons.ap : Device_marker.icons.ap;
            case "client":
                return tip ? Device_marker.tip_icons.client : Device_marker.icons.client;
            case "klient":
                return tip ? Device_marker.tip_icons.client : Device_marker.icons.client;
            case "kamera":
                return tip ? Device_marker.tip_icons.cctv : Device_marker.icons.cctv;
            case "switch":
                return tip ? Device_marker.tip_icons.switch : Device_marker.icons.switch;
            case "router":
                return tip ? Device_marker.tip_icons.router : Device_marker.icons.router;
            case "home":
                return tip ? Device_marker.tip_icons.home : Device_marker.icons.home;
            default:
                return null;
        }   
    }

    /**
     * Constructor
     * 
     * @param {object} gps
     * @param {object} data
     * @param {int} index
     * @param {Google_map_layer} parent
     */
    constructor(gps, data, index, parent)
    {
        this.gpsx = parseFloat(gps.gpsx);
        this.gpsy = parseFloat(gps.gpsy);
        this.devices = [];
        this.parent = parent;
        this.index = index;
        this.remote_data = null;
        this.beams = [];
        this.connected_devices = [];

        if(Array.isArray(data))
        {
            data.forEach((el,i) => {
                this.devices.push(
                    new Device(el, gps)
                );
            });
        }
        else
        {
            this.devices.push(new Device(data, gps))
        }

        let position = {
            lat: this.gpsx,
            lng: this.gpsy
        };

        // Set icon and label
        let icon = null;
        let label = Array.isArray(data) ? data.length.toString() : "";

        if(!Array.isArray(data) || data.length == 1)
        {
            let d = Array.isArray(data) ? data[0] : data;
            label = null;
            icon = this.get_icon(d.type, true);
        }

        this.marker = new google.maps.Marker({
            position,
            icon: icon,
            index: index,
            title: this.make_popup_content(data, index, gps),
            label: label,
            optimized: true,
            animation: google.maps.Animation.DROP
        });
    }

    async show_beam_angle(device_index)
    {
        let dev = this.devices[device_index];
        let data = await dev.get_beam_angle_data();

        for(var i = 0; i < data.length; i++)
        {
            let row = data[i];

            if(!row)
            {
                continue;
            }

            let gain = floatval(row.antenna_gain);
            let azimuth = floatval(row.azimuth);
            let beam_angle = floatval(row.beam_angle);

            if(!gain)
            {
                gain = 16;
            }

            if(!azimuth)
            {
                azimuth = 0;
            }

            if(!beam_angle)
            {
                beam_angle = 360;
            }

            let distance = 1;

            this.beams.push(new Beam(
                this.gpsx,
                this.gpsy,
                azimuth,
                beam_angle,
                distance
            ));
        }

        this.show_beams();
    }

    hide_beams()
    {
        this.beams.forEach((el, index) => {
            el.setMap(null);
        });
    }

    show_beams()
    {
        this.beams.forEach((el, index) => {
            el.setMap(this.parent.map.object());
        });
    }

    getDevice(index)
    {
        return this.devices[index];
    }

    getMarker()
    {
        return this.marker;
    }

    make_popup_content(data, marker_index, gps)
    {
        var main_el = document.createElement('div');
        main_el.classList.add('google-marker-popup');

        var content = document.createElement('div');
        content.classList.add('google-popup-content');
        content.setAttribute("id", "popup_element_" + this.parent.layer_stack_index);

        let btns = [
            {
                class: "btn-link",
                title: "<?= __("Show link") ?>"
            },
            {
                class: "btn-beam",
                title: "<?= __("Signal direction") ?>"
            },
            {
                class: "btn-detail",
                title: "<?= __("Detail") ?>"
            }
        ];

        data.forEach((el, i) => {
            el["marker_index"] = marker_index;
            el["gps"] = gps;

            var device_el = document.createElement("div");
            device_el.classList.add("google-marker-popup-detail");

            var first_row = document.createElement("div");
            first_row.classList.add("first-row");
            var middle_row = document.createElement("div");
            middle_row.classList.add("middle-row");
            var last_row = document.createElement("div");
            last_row.classList.add("last-row");

            var mr_c1 = document.createElement("div");
            var mr_c2 = document.createElement("div");
            
            var id = el.id;

            var title = document.createElement("div");
            var device_type = document.createElement("div");
            var status = document.createElement("div");
            var downtime = document.createElement("div");
            var address = document.createElement("div");
            var anchor = document.createElement("a");

            // Set info about realtime status
            var rt_data = document.createElement("div");
            rt_data.classList.add("gm_realtime_data");

            if(el.realtime_data)
            {
                rt_data.innerHTML = "<b><?= __("Realtime data") ?>:</b> " + el.realtime_data.remote.rx_throughput + "/" + el.realtime_data.remote.tx_throughput + " Mb/s";

                // let detail = document.createElement("div");
                let t = el.realtime_data.remote;

                // Proccess remote realtime data
                rt_data.innerHTML += "<div class='gm_realtime_detail'>"
                    + "<div><b><?= __("Platform") ?>:</b> " + t.platform + "</div>"
                    + "<div><b><?= __("Uptime") ?>:</b> " + t.uptime + "</div>"
                    + "<div><b><?= __("CPU load") ?>:</b> " + t.cpuload + "%</div>"
                    + "<div><b><?= __("Distance") ?>:</b> " + t.distance + "m</div>"
                    + "<div><b><?= __("RAM (total/free)") ?>:</b> " + t.total_ram + "/" + t.free_ram + "</div>"
                    + "<div><b><?= __("IP address") ?>:</b> " + (t.ip_addresses.length ? t.ip_addresses[0] : "") + "</div>"
                    + "<div><b><?= __("Signal") ?>:</b> " + t.signal + "db</div>"
                    + "<div><b><?= __("Output power") ?>:</b> " + t.output_power + "db</div>"
                    + "<div><b><?= __("Total download") ?>:</b> " + t.stats.rx_bytes + "</div>"
                    + "<div><b><?= __("Total upload") ?>:</b> " + t.stats.tx_bytes + "</div>"
            }
            else
            {
                rt_data.innerHTML = "<?= __("Realtime data are unavailable.") ?>";
            }

            var icon = document.createElement("img");
            icon.src = this.get_icon(el.type);

            title.innerHTML = el.order ? "[" + el.order + "] " + el.name : el.name;
            device_type.innerHTML = '<label><?= __("Device type") ?>: </label>' + el.type;
            status.innerHTML = '<label><?= __("Status") ?>: </label>' + el.status;
            downtime.innerHTML = el.downtime ? '<label><?= __("Downtime") ?>: </label>' + el.downtime : "";
            address.innerHTML = '<label><?= __("Address") ?>: </label>' + el.address;

            anchor.setAttribute("href", "/devices/show/" + id);
            anchor.setAttribute("target", "__blank");
            anchor.innerHTML = "<?= __("Show device") ?>";

            for(var j = 0; j < btns.length; j++)
            {
                let b = btns[j];

                if(b.class == "btn-beam" && !el.bearing_available)
                {
                    continue;
                }

                var button = document.createElement("button");
                button.innerHTML = b.title;
                button.classList.add(b.class);
                button.setAttribute("data-marker-index", marker_index);
                button.setAttribute("data-device-index", i);
                button.setAttribute("data-device-id", id);
                button.setAttribute("type", "button");

                last_row.appendChild(button);
            }

            first_row.appendChild(title);
            first_row.appendChild(middle_row);

            mr_c1.appendChild(device_type);
            mr_c1.appendChild(status);
            mr_c1.appendChild(downtime);
            mr_c1.appendChild(address);
            mr_c1.appendChild(rt_data);

            mr_c2.appendChild(icon);

            middle_row.appendChild(mr_c1);
            middle_row.appendChild(mr_c2);

            device_el.appendChild(first_row);
            device_el.appendChild(last_row);

            content.appendChild(device_el);
        });

        if(data.length > 1)
        {
            var arrow_left = document.createElement('div');
            var arrow_right = document.createElement('div');
            arrow_left.classList.add('google-marker-popup-arrow-left');
            arrow_right.classList.add('google-marker-popup-arrow-right');
            arrow_left.innerHTML = '&#10094;';
            arrow_right.innerHTML = '&#10095;';

            // Layer index
            arrow_left.setAttribute("data-layer-index", this.parent.layer_stack_index);
            arrow_right.setAttribute("data-layer-index", this.parent.layer_stack_index);

            main_el.appendChild(arrow_left);
            main_el.appendChild(arrow_right);
        }

        main_el.appendChild(content);

        return main_el.outerHTML;
    }
}

class Device
{
    /**
     * 
     * @param {object} data 
     * @param {object} gps 
     */
    constructor(data, gps)
    {
        this.id = data.id;
        this.name = data.name;
        this.status = data.status;
        this.downtime = data.downtime;
        this.type = data.type;
        this.type_id = data.type_id;
        this.address = data.address;
        this.address_point_id = data.address_point_id;
        this.gpsx = gps.gpsx;
        this.gpsy = gps.gpsy;
        this.has_bearing = data.bearing_available ? true : false;

        this.beam_angle_data = null;
        this.connected_devices = null;

        if(data.realtime_data)
        {
            this.realtime_data = data.realtime_data;
        }
    }

    /**
     * 
     */
    async get_beam_angle_data()
    {
        if(!this.beam_angle_data)
        {
            let d;
            try
            {
                await $.getJSON('/json/get_device_beam_angle_data', {id: this.id}, function (data){
                    d = data;
                }).fail(function() {d = false});;
            }
            catch(e)
            {
                d = false;
            }

            this.beam_angle_data = d;
        }

        return this.beam_angle_data;
    }

    /**
     * 
     */
    async get_connected_devices(realtime = false)
    {
        if(!this.connected_devices)
        {
            let d;
            try
            {
                await $.getJSON('/json/get_connected_devices', {id: this.id, realtime: realtime ? 1 : 0}, function (data){
                    d = data;
                })
            }
            catch(e)
            {
                d = false;
            }

            this.connected_devices = d;
        }

        return this.connected_devices;
    }

    /**
     * 
     */
    async get_link_data()
    {
        if(!this.link_data)
        {
            let d;
            try
            {
                await $.getJSON('/json/get_device_link_data', {id: this.id}, function (data){
                    d = data;
                }).fail(function() {d = false});
            }
            catch(e)
            {
                d = false;
            }

            this.link_data = d;
        }

        return this.link_data;
    }
}

class Line_dashed
{
    /**
     * 
     * @param {Google_map_layer} parent_layer
     * @param {object} gpsFrom
     * @param {object} gpsTo
     * @param {object} lineSymbol
     * 
     * @author Jakub Juracka
     */
    constructor(parent_layer, gpsFrom, gpsTo)
    {
        this.parent_layer = parent_layer;
        this.gpsFrom = gpsFrom;
        this.gpsTo = gpsTo;
        this.lineSymbol = {
            path: "M 0,-1 0,1",
            strokeOpacity: 1,
            scale: 4,
        };

        let params = {
            path: [
                {lat: floatval(gpsFrom.gpsx), lng: floatval(gpsFrom.gpsy)},
                {lat: floatval(gpsTo.gpsx), lng: floatval(gpsTo.gpsy)}
            ],
            map: this.parent_layer.map.object(),
            strokeColor: "#f79000",
            // strokeWeight: 2,
            strokeOpacity: 0,
            icons: [{
                icon: this.lineSymbol,
                offset: "0",
                repeat: "20px" 
            }]
        };

        this.line = new google.maps.Polyline(params);
    }

    /**
     * 
     */
    setMap(map)
    {
        this.line.setMap(map);
    }

    get_object()
    {
        return this.line;
    }
}


class Line
{
    /**
     * 
     * @param {Google_map_layer} parent_layer
     * @param {object} gpsFrom
     * @param {object} gpsTo
     * @param {object} lineSymbol
     * 
     * @author Jakub Juracka
     */
    constructor(parent_layer, gpsFrom, gpsTo, lineSymbol = null, animated = true)
    {
        this.parent_layer = parent_layer;
        this.gpsFrom = gpsFrom;
        this.gpsTo = gpsTo;
        this.lineSymbol = lineSymbol;

        let params = {
            path: [
                {lat: floatval(gpsFrom.gpsx), lng: floatval(gpsFrom.gpsy)},
                {lat: floatval(gpsTo.gpsx), lng: floatval(gpsTo.gpsy)}
            ],
            map: this.parent_layer.map.object(),
            strokeColor: "#f79000",
            strokeWeight: 4
        };

        if(lineSymbol)
        {
            params['icons'] = [{
                icon: lineSymbol,
                offset: "100%"
            }]
        }

        this.line = new google.maps.Polyline(params);

        if(lineSymbol && animated)
        {
            this.animateIcon();
        }
    }

    /**
     * 
     */
    setMap(map)
    {
        this.line.setMap(map);
    }

    /**
     * 
     */
    animateIcon()
    {
        let count = 0;
        let timeout = 10;

        window.setInterval(() => {
            count = (count+1) % 400;
            const icons = this.line.get('icons');
            icons[0].offset = count / 4 + '%';
            // icons[1].offset = count / 2 + '%';
            this.line.set('icons', icons);
        }, timeout);
    }

    get_object()
    {
        return this.line;
    }
}


class Beam
{
    /**
     * 
     * @param {float} lat 
     * @param {float} lng 
     * @param {float} azimuth 
     * @param {float} angle 
     * @param {float} distance 
     */
    constructor(lat, lng, azimuth, angle, distance)
    {
        this.lat = lat;
        this.lng = lng;
        this.azimuth = azimuth;
        this.angle = Math.abs(angle);
        this.distance = distance;

        // Compute total points
        this.total_points = angle * 3;
        this.start_angle = azimuth - (angle/2);
        this.end_angle = azimuth + (angle/2);
        let angle_step = (this.end_angle - this.start_angle) / this.total_points;

        // Get list of points
        this.coords = [
            {lat: lat, lng: lng}
        ];

        if(this.angle < 350)
        {
            for(var i = 1; i < this.total_points; i++)
            {
                let angle = this.start_angle + (i*angle_step);
                let new_coordinates = Google_map.compute_new_coordinates({
                        x: parseFloat(lat),
                        y: parseFloat(lng)
                    },
                    angle, 
                    this.distance
                );

                this.coords.push({
                    lat: new_coordinates.lat,
                    lng: new_coordinates.lng
                });
            }

            this.triangle = new google.maps.Polygon({
                paths: this.coords,
                strokeColor: "#0068bd",
                strokeOpacity: 0.8,
                strokeWeight: 2,
                fillColor: "#0068bd",
                fillOpacity: 0.25,
            });
        }
        else
        {
            this.triangle = new google.maps.Circle({
                center: this.coords[0],
                strokeColor: "#0068bd",
                strokeOpacity: 0.8,
                strokeWeight: 2,
                fillColor: "#0068bd",
                fillOpacity: 0.25,
                radius: distance * 1000 // In meters
            });
        }
    } 
    
    /**
     * 
     * @param {*} map 
     */
    setMap(map)
    {
        this.map = map;
        this.triangle.setMap(this.map);
    }

    /**
     * 
     */
    show()
    {
        if(this.map)
        {
            this.triangle.setMap(this.map);
        }
    }

    /**
     * 
     */
    hide()
    {
        this.triangle.setMap(null);
    }
}
