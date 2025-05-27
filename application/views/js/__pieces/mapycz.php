<?php
/**
 * MapyCZ javascript view.
 * 
 * @author Jakub Juracka
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>

const API_KEY = '<?= Settings::get('mapycz_token') ?>';

/**
 * Shows MapyCZ centered on given GPS coordinates with attached marker.
 */
window.mapycz_with_marker = function (divId, gpsx, gpsy, zoom = 17)
{
    const map = L.map(divId).setView([gpsx, gpsy], zoom);

    tileLayers = {
        '<?= __('Basic') ?>': L.tileLayer(`https://api.mapy.cz/v1/maptiles/basic/256/{z}/{x}/{y}?apikey=${API_KEY}`, {
            minZoom: 0,
            maxZoom: 19,
            attribution: '<a href="https://api.mapy.cz/copyright" target="_blank">&copy; Seznam.cz a.s. a další</a>',
        }),
        '<?= __('Outdoor') ?>': L.tileLayer(`https://api.mapy.cz/v1/maptiles/outdoor/256/{z}/{x}/{y}?apikey=${API_KEY}`, {
            minZoom: 0,
            maxZoom: 19,
            attribution: '<a href="https://api.mapy.cz/copyright" target="_blank">&copy; Seznam.cz a.s. a další</a>',
        }),
        '<?= __('Aerial') ?>': L.tileLayer(`https://api.mapy.cz/v1/maptiles/aerial/256/{z}/{x}/{y}?apikey=${API_KEY}`, {
            minZoom: 0,
            maxZoom: 19,
            attribution: '<a href="https://api.mapy.cz/copyright" target="_blank">&copy; Seznam.cz a.s. a další</a>',
        }),
    };

    // Default layer
    tileLayers['<?= __('Basic') ?>'].addTo(map);

    L.control.layers(tileLayers).addTo(map);

    // Add marker
    var marker = L.marker([gpsx, gpsy]).addTo(map);

    // Required by Seznam 
    const LogoControl = L.Control.extend({
        options: {
            position: 'bottomleft',
        },

        onAdd: function (map) {
            const container = L.DomUtil.create('div');
            const link = L.DomUtil.create('a', '', container);

            link.setAttribute('href', 'https://mapy.com/zakladni?x=' + gpsy + "&y=" + gpsx + "&z=" + zoom);
            link.setAttribute('target', '_blank');
            link.innerHTML = '<img src="https://api.mapy.cz/img/api/logo.svg" />';
            L.DomEvent.disableClickPropagation(link);

            return container;
        },
    });

    new LogoControl().addTo(map);
};

// Call automatically if element is set and gps exists
var $map = $('#ap_gmap');

if ($map.length && $map.data('gpsx') && $map.data('gpsy'))
{
    mapycz_with_marker('ap_gmap', $map.data('gpsx'), $map.data('gpsy'));
}

$(".leaflet-control-layers-selector").click(function () {
    $(".leaflet-control-layers-selector").next().css('font-weight', 'normal');
    $(this).next().css('font-weight', 'bold');
});

$(".leaflet-control-layers-selector:first").trigger('click');