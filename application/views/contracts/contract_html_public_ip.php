<!doctype html>
<html>
	<head>
		<title><?php echo __('Contract') ?></title>
                
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/1.5.3/jspdf.debug.js" integrity="sha384-NaWTHo/8YCBYJ59830LTz/P4aQZK1sS0SneOgAvhsIl3zBu8r9RevNg5lHCHAuQ/" crossorigin="anonymous"></script>
        <?php echo html::script('media/js/jquery.min', FALSE) ?>
        <script src="/media/js/html2canvas.js"></script>
        <meta name=”viewport” content=”width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no” />
		<STYLE type="text/css">
            <?= file_get_contents(APPPATH . "views/contracts/shards/style.css") ?>
		</STYLE>
	</head>

    <?php 
        if(isset($form_data['contract']))
        {
            $has_same_domicile = $form_data['address_point']->id == $form_data['domicile']->id;
        
            if($has_same_domicile)
            {
                $domicile = $form_data['address_point'];
                $conn_place = $form_data['address_point'];
            }
            else
            {
                $conn_place = $form_data['address_point'];
                $domicile = $form_data['domicile'];
                $gps_result = ORM::factory('address_point')->get_gps_coordinates($conn_place->id);
                $gps = $gps_result ? gps::degrees($gps_result->gpsx, $gps_result->gpsy, true) : null;
            }
        }
    ?>

<body>  
    <div id="printable">
        <div id="contract" class='space-between' style="position:relative; flex-direction: column; padding: 0.5cm 1cm 0.5cm 1cm; min-width: <?php echo $page_width ?>; width: <?php echo $page_width ?>; height: <?php echo $page_height ?>; min-height: <?php echo $page_height ?>">
            <!-- <form method="post" id="main_form"> -->
            <div>
                <?= Contract_Model::get_contract_shard(Contract_Model::TEMPLATE_SHARD_LOGO, [], Contract_Model::TYPE_AMENDMENT_PUBLIC_IP) ?>
                <div class="head_under">
                    <div> Dodatek č. <?=isset($form_data['contract']) && $form_data['contract']->number ?  $form_data['contract']->number : '<input class="large" style="border: none; width: 20px;" type="text">'?> smlouvy o poskytování služeb elektronických komunikací </div><div> Č.  <?= isset($form_data['contract']) ? $form_data['contract']->contract->number : '<input class="large" style="text-align:right; border: none; width: 100px;" type="text">'?> </div>
                </div>
                <div style="display: flex; flex-direction: row; justify-content:center;">
                    <div style="margin-left: 20px;">
                        <strong>Středisko:</strong> 
                        <?php foreach($form_data['sequences'] as $id => $name) : ?>
                        <input name="strd" type="checkbox" <?= isset($form_data['valid_member_sequence']) && $form_data['valid_member_sequence'] ? 'disabled' : '' ?> <?= isset($form_data['contract']) && $form_data['contract']->member->sequence_id == $id ? 'checked' : '' ?>> 
                        <label class="<?= isset($form_data['contract'])  && $form_data['contract']->member->sequence_id == $id ? 'system-info' : '' ?>"><?=$name ?></label>
                        <?php endforeach ?>
                    </div>
                </div>
                <script>
                    $('input[name="strd"]').on('change', function(){$('input[name="strd"]').not(this).prop('checked', false);});
                </script>
                
                <div class="content">
                    <?= Contract_Model::get_contract_shard(Contract_Model::TEMPLATE_SHARD_INFOTABLE, ['form_data' => $form_data]) ?>
                    <div class="content-text">
                        <?= Contract_Model::get_contract_shard(Contract_Model::TEMPLATE_SHARD_TEXT_1, [], Contract_Model::TYPE_AMENDMENT_PUBLIC_IP) ?>
                    </div>

                    <div class="bullet-point">
                        <div style="display: flex; flex-direction: row; justify-content: flex-start; align-items: center;">
                            <strong>Předmět dodatku: &nbsp; </strong>
                            <table>
                                <tr>
                                    <td><span><input name="amendment_type" type="checkbox" <?= isset($form_data['type']) ? "disabled" : "" ?> <?= !isset($form_data['type']) ||  $form_data['type'] != Contracts_Controller::AMENDMENT_IP_CANCEL ? "checked" : "" ?> /> <label class="<?= isset($form_data['type']) && $form_data['type'] != Contracts_Controller::AMENDMENT_IP_CANCEL ? 'system-info' : '' ?>">zřízení veřejné IP adresy</label> </span> <span style="margin-right: 10px;"></span> </td>
                                    <td><span><input name="amendment_type" type="checkbox" <?= isset($form_data['type']) ? "disabled" : "" ?> <?= isset($form_data['type']) && $form_data['type'] == Contracts_Controller::AMENDMENT_IP_CANCEL ? "checked" : "" ?>/> <label class="<?= isset($form_data['type']) && $form_data['type'] == Contracts_Controller::AMENDMENT_IP_CANCEL ? "system-info" : "" ?>">zrušení veřejné IP adresy</label> </span> <span style="margin-right: 10px;"></span> </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    <script>
                        $('input[name="amendment_type"]').on('change', function(){$('input[name="amendment_type"]').not(this).prop('checked', false);});
                    </script>
                    <div class="bullet-point">
                        <div>
                            <strong>Specifikace služeb</strong> (dále jen <b>Služba</b>):</div>
                        </div>
                    <div class="level-2 bullet-point-2">
                        <div>
                            Místo připojení: <span style="margin-right: 40px;"></span>
                            <input name="conn_place" required type="checkbox" <?= isset($domicile) && $has_same_domicile ? 'checked' : '' ?> <?= isset($domicile) ? "disabled" : "" ?>> <span class="<?= isset($domicile) && $has_same_domicile ? "system-info" : "" ?>"> adresa bydliště/sídla </span> <span style="margin-right: 40px;"></span>
                            <input name="conn_place" required type="checkbox" <?= isset($domicile) ? "disabled" : "" ?>> korespondenční adresa <span style="margin-right: 40px;"></span>
                            <input name="conn_place" required type="checkbox" <?= isset($domicile) && !$has_same_domicile ? 'checked' : '' ?> <?= isset($domicile) ? "disabled" : "" ?>> <span class="<?= isset($domicile) && !$has_same_domicile ? "system-info" : "" ?>"> jiné: </span>
                        </div>
                        <script>$('input[name="conn_place"]').on('change', function(){$('input[name="conn_place"]').not(this).prop('checked', false);});</script>
                        <div style="border-bottom: 1px dashed black; height: 1.5em;">
                            <?php if(isset($domicile)) : ?>
                                <span class="<?= !$has_same_domicile ? "system-info" : "" ?>"> <?= !$has_same_domicile ? (
                                    $conn_place->to_str()
                                ) : '' ?> <?= isset($gps) ? " - GPS: $gps" : '' ?></span>
                            <?php else: ?>
                                <input style="border: none; width: 100%;" type="text">
                            <?php endif ?>
                        </div>
                    </div>
                    
                    <div class="level-2 bullet-point-2">
                        <div style="margin-top: 10px;"></div>
                        <label>Veřejná IP:</label> 
                        <input id="public_ip_text" class="system-info" <?= isset($form_data['fee']) ? 'disabled' : '' ?> type="text" value="<?= isset($form_data['fee']) ? $form_data['fee']->data : '' ?>">
                    </div>
                        
                    <div class="bullet-point">
                        <div style="display: flex; flex-direction: row; justify-content: flex-start;">
                            <strong>Měsíční platba za službu &nbsp;</strong>
                            <div style="height: 1em; border-bottom: 1px dashed black; width: 45px; text-align: right;"><strong><?= isset($form_data['fee']) ? Invoice_Model::get_rounded_price($form_data['fee']->amount, Settings::get('default_rounding')) : '<input style="text-align:right; border: none; border-bottom: 1px dashed black; width: 100%;" type="text">' ?></strong></div> &nbsp;<strong> Kč bez DPH,</strong> &nbsp;
                            <div style="height: 1em; border-bottom: 1px dashed black; width: 45px; text-align: right;"><strong><?= isset($form_data['fee']) ? Invoice_Model::get_rounded_price($form_data['fee']->amount * (1+$form_data['vat_rate']), Settings::get('default_rounding')) : '<input style="text-align:right; border: none; border-bottom: 1px dashed black; width: 100%;" type="text">' ?></strong></div> &nbsp;<strong>Kč včetně DPH. </strong>
                        </div>
                    </div>
                    <div class="bullet-point">
                        <div style="display: flex; flex-direction: row; justify-content: flex-start;">
                            <strong>Celková měsíční platba za poskytované služby &nbsp;</strong>
                            <div style="height: 1em; border-bottom: 1px dashed black; width: 45px; text-align: right;"><strong><?= isset($form_data['parental_contract_total_fee']) ? Invoice_Model::get_rounded_price($form_data['parental_contract_total_fee'], Settings::get('default_rounding')) : '<input style="text-align:right; border: none; border-bottom: 1px dashed black; width: 100%;" type="text">'  ?></strong></div> &nbsp; <strong> Kč bez DPH, &nbsp;</strong>
                            <div style="height: 1em; border-bottom: 1px dashed black; width: 45px; text-align: right;"><strong><?= isset($form_data['parental_contract_total_fee']) ? Invoice_Model::get_rounded_price($form_data['parental_contract_total_fee'] * (1+$form_data['vat_rate']), Settings::get('default_rounding')) : '<input style="text-align:right; border: none; border-bottom: 1px dashed black; width: 100%;" type="text">' ?></strong></div> &nbsp;<strong> Kč včetně DPH.</strong>
                        </div>
                    </div>
                    <div class="bullet-point">
                        <div style="display: flex; flex-direction: row; justify-content: flex-start; align-items: center;">
                            <strong> Nabývá účinnosti dne:</strong>&nbsp;
                            <input <?= isset($form_data['fee']) ? 'disabled' : '' ?> type="text" class="<?= isset($form_data['fee']) ? 'system-info' : '' ?>" style="width: 150px;" value="<?= isset($form_data['fee']) ? 
                                date('d.m.Y', strtotime(!isset($form_data['type']) ||  $form_data['type'] != Contracts_Controller::AMENDMENT_IP_CANCEL ? $form_data['fee']->start_date : $form_data['fee']->end_date)) : '' ?>">
                         </div>
                    </div>
                    <div class="bullet-point">
                        <div style="display: flex; flex-direction: row; justify-content: flex-start; align-items: center;">
                            <strong> Poznámka:</strong> &nbsp;
                            <input style="width: 100%" type="text" value="<?= isset($form_data['contract']) ? $form_data['contract']->comment : "" ?>">
                        </div>
                        <input type="text" style=" width: 100%; padding-left: 5px; line-height: 1.5em;">
                    </div>
                        <?= Contract_Model::get_contract_shard(Contract_Model::TEMPLATE_SHARD_TEXT_2, [], Contract_Model::TYPE_AMENDMENT_PUBLIC_IP) ?>
                </div>
            </div>
            <?= Contract_Model::get_contract_shard(Contract_Model::TEMPLATE_SHARD_FOOTER, ['page' => 1]) ?>
        </div>
        <div class="page-delimiter">
            Strana 2
        </div>
        <div id="vop" class='space-between' style="position:relative; flex-direction: column; padding: 0.5cm 1cm 0.5cm 1cm; min-width: <?php echo $page_width ?>; width: <?php echo $page_width ?>; height: <?php echo $page_height ?>; min-height: <?php echo $page_height ?>">
            <div>
                <?= Contract_Model::get_contract_shard(Contract_Model::TEMPLATE_SHARD_LOGO,[], Contract_Model::TYPE_AMENDMENT_DEVICE_REPLACEMENT) ?>
                <?= Contract_Model::get_contract_shard(Contract_Model::TEMPLATE_SHARD_TERMS_AND_CONDITIONS, [], Contract_Model::TYPE_AMENDMENT_DEVICE_REPLACEMENT) ?>
            </div>
            <?= Contract_Model::get_contract_shard(Contract_Model::TEMPLATE_SHARD_FOOTER, ['page' => 2]) ?>
        </div>
    </div>
    <div class="btn-download">
        <button type="submit" class="download" onclick="download()">Stáhnout smlouvu</button>
    </div>
</body>
</html>



<script>    
    
    function download()
    {
        window.scrollTo(0, 0);
        var scale = 'scale(1)';
        document.body.style.webkitTransform =  scale;    // Chrome, Opera, Safari
        document.body.style.msTransform =   scale;       // IE 9
        document.body.style.transform = scale; 
        
        html2canvas(document.querySelector("#contract"), {scale: 4}).then(async canvas => {
            var member_id = '<?= isset($form_data['contract']) ? $form_data['contract']->member_id : '' ?>'
            canvas.toDataURL('image/png')
            var doc = new jsPDF();
            doc.addImage(canvas, 0, 0, 211, 298);
            doc.addPage();
            // Add VOP
            var vop = await html2canvas(document.querySelector("#vop"), {scale: 4});
            vop.toDataURL('image/png');
            doc.addImage(vop, 0, 0, 211, 298);
            doc.save("Dodatek - ver. IP c." + member_id + ".pdf");
        });
    }   

</script>
