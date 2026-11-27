<?php
/**
 * 
 * @author Jakub Juracka
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>

var apd_xhr = null;

$('#simple_address').autocomplete({
    source: function(request, response){
        if (apd_xhr !== null)
            apd_xhr.abort();

        apd_xhr = $.ajax({
            url: '<?php echo url_lang::base() ?>json/get_address',
            dataType: "json",
            data: "ap="+encodeURIComponent($('#simple_address').val()),
            success: function( data ) {
                $('#simple_address').removeClass('ui-autocomplete-loading');
                if(!data)
                {
                    return;
                }
                console.log(data);
                response( $.map(data, function ( item ) {
                    return {
                        label: item.address_point.value,
                        town: item.address_point.town,
                        district: item.address_point.district,
                        street: item.address_point.street_full,
                        zip_code: item.address_point.zip_code,
                        gpsx: item.gps.x,
                        gpsy: item.gps.y,
                    }
                }));
                
                apd_xhr = null;
            },
            error: function(data){
                console.log(data);
            }
        });
    },
    minLength: 3,
    select: function( event, ui ) {
        $('#gpsx').val(ui.item.gpsy);
        $('#gpsy').val(ui.item.gpsx);
    }
});

$('#domicile_simple_address').autocomplete({
    source: function(request, response){
        if (apd_xhr !== null)
            apd_xhr.abort();

        apd_xhr = $.ajax({
            url: '<?php echo url_lang::base() ?>json/get_address',
            dataType: "json",
            data: "ap="+encodeURIComponent($('#domicile_simple_address').val()),
            success: function( data ) {
                if(!data)
                {
                    return;
                }
                console.log(data);
                $('#domicile_simple_address').removeClass('ui-autocomplete-loading');
                response( $.map(data, function ( item ) {
                    return {
                        label: item.address_point.value,
                        town: item.address_point.town,
                        district: item.address_point.district,
                        street: item.address_point.street_full,
                        zip_code: item.address_point.zip_code,
                        gpsx: item.gps.x,
                        gpsy: item.gps.y,
                    }
                }));
                
                apd_xhr = null;
            },
            error: function(data){
                console.log(data);
            }
        });
    },
    minLength: 3,
    select: function( event, ui ) {
        $('#domicile_gpsx').val(ui.item.gpsy);
        $('#domicile_gpsy').val(ui.item.gpsx);
    }
});

function toggle_simple_input(obj = null)
{
    if ($("#simple_adress_format").attr('checked'))
    {
        $('#simple_address').parent().parent().show();
        $('#town_id').parent().parent().hide();
        $('th.town_id').removeClass('label_required');
        $('td.town_id').removeClass('required');
        $('td.town_id').find('input, select').removeClass('required');
        $('#street_id').parent().parent().hide();
        $('#street_number').parent().parent().hide();
        $('#country_id').parent().parent().hide();
        $('th.country_id').removeClass('label_required');
        $('td.country_id').removeClass('required');
        $('td.country_id').find('input, select').removeClass('required');
    }
    else
    {
        $('#simple_address').parent().parent().hide();
        $('#town_id').parent().parent().show();
        $('th.town_id').addClass('label_required');
        $('td.town_id').addClass('required');
        $('td.town_id').find('input, select').addClass('required');
        $('#street_id').parent().parent().show();
        $('#street_number').parent().parent().show();
        $('#country_id').parent().parent().show();
        $('th.country_id').addClass('label_required');
        $('td.country_id').addClass('required');
        $('td.country_id').find('input, select').addClass('required');
    }

    if ($("#domicile_simple_adress_format").attr('checked'))
    {
        $('#domicile_simple_address').parent().parent().show();
        $('#domicile_town_id').parent().parent().hide();
        $('th.domicile_town_id').removeClass('label_required');
        $('td.domicile_town_id').removeClass('required');
        $('td.domicile_town_id').find('input, select').removeClass('required');
        $('#domicile_street_id').parent().parent().hide();
        $('#domicile_street_number').parent().parent().hide();
        $('#domicile_country_id').parent().parent().hide();
        $('th.domicile_country_id').removeClass('label_required');
        $('td.domicile_country_id').removeClass('required');
        $('td.domicile_country_id').find('input, select').removeClass('required');
        $('th.domicile_street_number').removeClass('label_required');
        $('td.domicile_street_number').removeClass('required');
        $('td.domicile_street_number').find('input, select').removeClass('required');
        $('#domicile_simple_address').autocomplete("search");
    }
    else
    {
        $('#domicile_simple_address').parent().parent().hide();
        $('#domicile_town_id').parent().parent().show();
        $('#domicile_street_id').parent().parent().show();
        $('#domicile_street_number').parent().parent().show();
        $('#domicile_country_id').parent().parent().show();

        if ($("#use_domicile").attr("checked"))
        {
            $('th.domicile_town_id').addClass('label_required');
        	$('td.domicile_town_id').addClass('required');
        	$('td.domicile_town_id').find('input, select').addClass('required');
			$('th.domicile_country_id').addClass('label_required');
        	$('td.domicile_country_id').addClass('required');
        	$('td.domicile_country_id').find('input, select').addClass('required');
            $('th.domicile_street_number').addClass('label_required');
        	$('td.domicile_street_number').addClass('required');
        	$('td.domicile_street_number').find('input, select').addClass('required');
        }
    }
}

$('#simple_adress_format').change(toggle_simple_input);
$('#domicile_simple_adress_format').change(toggle_simple_input);

$(document).ready(function()
{
    toggle_simple_input();
});


var curr_el_id = null;

// Add whispers
$('input[id^="town"]').autocomplete({
    source: function(request, response){
        if (apd_xhr !== null)
            apd_xhr.abort();

        curr_el_id = $(this.element).attr('id');
        
        if(curr_el_id.includes("town_")){
            suffix = "_" + curr_el_id.replace('town_', '');
        }
        else
        {
            suffix = "";
        }

        apd_xhr = $.ajax({
            url: '<?php echo url_lang::base() ?>json/whisper_town',
            dataType: "json",
            data: "town="+encodeURIComponent($('#'+curr_el_id).val())+"&zip_code="+encodeURIComponent($('#zip_code' + suffix).val()),
            success: function( data ) {
                $("#"+curr_el_id).removeClass('ui-autocomplete-loading');
                if(!data)
                {
                    return;
                }
                console.log(data);
                response( $.map(data, function ( item ) {
                    return {
                        label: item.label,
                        value: item.value
                    }
                }));
                
                apd_xhr = null;
            },
            error: function(data){
                console.log(data);
            }
        });
    },
    minLength: 3,
    select: function( event, ui ) {
        $(curr_el_id).val(ui.value);
    }
});


$('input[id^="district"]').autocomplete({
    source: function(request, response){
        if (apd_xhr !== null)
            apd_xhr.abort();

        curr_el_id = $(this.element).attr('id');
        
        if(curr_el_id.includes("district_")){
            suffix = "_" + curr_el_id.replace('district_', '');
        }
        else
        {
            suffix = "";
        }

        apd_xhr = $.ajax({
            url: '<?php echo url_lang::base() ?>json/whisper_district',
            dataType: "json",
            data: "district="+encodeURIComponent($('#district'+suffix).val())+"&town="+encodeURIComponent($('#town' + suffix).val()),
            success: function( data ) {
                $("#"+curr_el_id).removeClass('ui-autocomplete-loading');
                if(!data)
                {
                    return;
                }
                console.log(data);
                response( $.map(data, function ( item ) {
                    return {
                        label: item.label,
                        value: item.value
                    }
                }));
                
                apd_xhr = null;
            },
            error: function(data){
                console.log(data);
            }
        });
    },
    minLength: 0,
    select: function( event, ui ) {
        $(curr_el_id).val(ui.value);
    }
});


$('input[id^="street"]').autocomplete({
    source: function(request, response){
        if (apd_xhr !== null)
            apd_xhr.abort();

        curr_el_id = $(this.element).attr('id');
        
        if(curr_el_id.includes("street_")){
            suffix = "_" + curr_el_id.replace('street_', '');
        }
        else
        {
            suffix = "";
        }

        apd_xhr = $.ajax({
            url: '<?php echo url_lang::base() ?>json/whisper_street',
            dataType: "json",
            data: "street="+encodeURIComponent($('#street'+suffix).val())+"&town="+encodeURIComponent($('#town' + suffix).val())+"&district="+encodeURIComponent($('#district' + suffix).val()),
            success: function( data ) {
                $("#"+curr_el_id).removeClass('ui-autocomplete-loading');
                if(!data)
                {
                    return;
                }
                console.log(data);
                response( $.map(data, function ( item ) {
                    return {
                        label: item.label,
                        value: item.value
                    }
                }));
                
                apd_xhr = null;
            },
            error: function(data){
                console.log(data);
            }
        });
    },
    minLength: 0,
    select: function( event, ui ) {
        $(curr_el_id).val(ui.value);
    }
});
