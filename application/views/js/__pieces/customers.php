<?php
/** 
 *  
 * @author Jakub Juracka
 */

// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>

var overlay = $('#verify-overlay');
var context = "";
var loader = $('.verify-overlay-loader');
var window = $('.verify-overlay-window');
var verify_input = $('#verify-overlay-input');
var verify_button = $('#verify-overlay-button');
var verify_status = $('#verify-status');
var verify_status_text = $('#verify-status-text');
var verify_status_time = $('#verify-status-time');
var verify_error = $('#verify-error');
var validated = false;
var token = null;
var expire_date = null;
var interval = null;

function sleep(ms) {
    return new Promise(resolve => setTimeout(resolve, ms));
}

function toggle_loader(show = true)
{
    if(show)
    {
        $(loader).attr('display', 'flex');
    }
    else
    {
        $(loader).hide();
    }
}

function toggle_verify_status(show = true)
{
    if(show)
    {
        $(verify_status).show();
    }
    else
    {
        $(verify_status).hide();
    }
}


$("form[id=verify_request]").submit(function()
{
    if(validated)
    {
        return true;
    }

    context = $(this).data('context');

    if(!context)
    {
        context = "<?= url::current()?>"
    }

    validate();
    return false;
});

$(".verify-overlay-close").click(function()
{
    validated = false;
    $(overlay).hide();
    $(loader).hide();
});

function add_countdown(expire_date)
{
    if(interval)
    {
        clearInterval(interval);
    }

    interval = setInterval(function()
    {
        var final_date = new Date(expire_date);
        var now = new Date().getTime();

        var distance = final_date - now;

        if(distance <= 0)
        {
            clearInterval(interval);
            $(verify_status_time).html('00:00');
            return true;
        }

        var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
        var seconds = Math.floor((distance % (1000 * 60)) / 1000);

        minutes = minutes.toString().length == 1 ? '0' + minutes.toString() : minutes.toString();
        seconds = seconds.toString().length == 1 ? '0' + seconds.toString() : seconds.toString();

        $(verify_status_time).html(minutes + ':' + seconds);

    }, 1000);
}

function toggle_button_activity(text = '<?= __('Processing') ?>', active = true, bind = function(){})
{
    $(verify_button).html(text);
    if(active)
    {
        $(verify_button).removeClass('disabled');
        $(verify_button).on('click', bind);
    }
    else
    {
        $(verify_button).addClass('disabled');
        $(verify_button).off('click');
    }
}

async function verify_code()
{
    var usr_input = verify_input.val();

    var result = false;
    var answer_data = null;

    $(verify_error).html('');

    toggle_button_activity("<?= __('Verifying') . "..." ?>", false)
    await sleep(500);
    
    $.ajax({
        url: '<?php echo url_lang::base() ?>json/authentication_validate',
        type: "POST",
        data: {
            'token': token,
            'code': usr_input
        },  
        async: false,
        success: function(data)
        {
            if(!data)
            {
                return;
            }

            data = JSON.parse(data);

            if(!data)
            {
                return;
            }

            answer_data = data; 
            result = true;
        }
    });

    if(!result || !answer_data)
    {
        toggle_button_activity("<?= __('Send SMS') ?>", true, send_sms)
        $(verify_error).html('<?= __('Cannot verify code.') . " " . __("Please, try again.") ?>');
        return false;
    }

    if(!answer_data.status)
    {
        $(verify_error).html('<?= __('Cannot verify code.') . " " . __('Please check code validity.') ?>');
        toggle_button_activity("<?= __("Validate code") ?>", true, verify_code)
        return;
    }
    else if(answer_data.status == '<?= Customer_authentication_Model::STATE_EXPIRED?>')
    {
        $(verify_error).html('<?= __("Code expired.") . " " . __("Please try again.") ?>');
        toggle_button_activity("<?= __('Send SMS') ?>", true, send_sms)
        return;
    }

    validated = true;
    toggle_button_activity("<?= __('Verificated') ?>", true, function(){ $("form[id=verify_request]").submit();})

    await sleep(200);

    // Add token to the form detail
    var token_input = document.createElement("input");
    token_input.setAttribute("name", "token");
    token_input.setAttribute("value", token);

    $("form[id=verify_request]").append(token_input);

    // Finally send form
    validated = true;
    $("form[id=verify_request]").submit();
}

async function send_sms()
{
    $(verify_button).off('click');
    var phone_num = $('#ver-number').html();
    toggle_button_activity("<?= __("Sending sms") ?>", false)

    await sleep(500);

    $.ajax({
        url: '<?php echo url_lang::base() ?>json/authentication_send_sms',
        type: "POST",
        data: {
            'phone': phone_num,
            'context': context
        },  
        async: false,
        success: function(data)
        {
            if(!data)
            {
                return;
            }

            data = JSON.parse(data);

            if(!data || !data.status || !data.data || !data.data.token || !data.data.expire_date)
            {
                return;
            }

            token = data.data.token;
            expire_date = data.data.expire_date;
        }
    });

    if(!token || !expire_date)
    {
        $(verify_status_text).html("<?= __("Cannot send SMS with code.") . " " . __("Please try again.") ?> ");
        return false;
    }

    // Add info about expiration info
    add_countdown(expire_date)
    $(verify_status_text).html("<?= __("SMS message was sent.") . ' ' . __("Code expires in") ?> ");
    toggle_verify_status(true);

    // Change button callback and text
    toggle_button_activity("<?= __("Validate code") ?>", true, verify_code)
}

async function validate()
{
    if(validated)
    {
        return true;
    }

    // Show overlay and loader
    $(overlay).show();
    toggle_loader();

    await sleep(500);

    // Load customer data
    var phone = null;
    $.ajax({
        url: '<?php echo url_lang::base() ?>json/authentication_start',
        async: false,
        success: function(data)
        {
            if(!data)
            {
                return;
            }

            data = JSON.parse(data);

            if(!data || !data.status || !data.data || !data.data.phone)
            {
                return;
            }

            phone = data.data.phone;
        }
    });

    // Not validated, then try to load phone from the form
    if(!phone)
    {  
        phone = $('input[name=phone]:checked').val();
    }

    if(!phone)
    {
        return false;
    }

    $('#ver-number').html(phone);

    // Get function to the button
    toggle_button_activity('<?= __("Send code") ?>', true, send_sms)

    // Show authentication form
    toggle_loader(false);
    $(window).show();

    return false;
}