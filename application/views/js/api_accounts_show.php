<?php
/**
 * Making QR code for user informations
 * easy transfer to mobile app.
 * 
 */
// IDE complementation
if (FALSE): ?><script type="text/javascript"><?php endif

?>
    
    var login = "<?= $api_account->username ?>";
    var token = "<?= $api_account->token ?>";
    var address = "<?= url_lang::base() ?>" + "api/";
    var delimiter = '*.*';
    var size = "chs=300x300";
    
    var QR_url = 'https://chart.googleapis.com/chart';
    var QR_params = '?cht=qr&chl=' + address + delimiter + login + delimiter + token + "&" + size;
    
    $("#qr_code").attr('src', QR_url + QR_params);