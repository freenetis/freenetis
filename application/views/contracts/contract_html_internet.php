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
            <div id="contract" class='space-between' style="position:relative; flex-direction: column; padding: 0.5cm 1.2cm 0.5cm 1.2cm; min-width: <?php echo $page_width ?>; width: <?php echo $page_width ?>; height: <?php echo $page_height ?>; min-height: <?php echo $page_height ?>">
                <!-- <form method="post" id="main_form"> -->
                <div>
                    <?= Contract_Model::get_contract_shard(Contract_Model::TEMPLATE_SHARD_LOGO, [], Contract_Model::TYPE_CONTRACT) ?>
                    
                    <div class="head_under">
                        <div> Smlouva o poskytování služeb elektronických komunikací </div><div> Č.  <?= isset($form_data['contract']) ?  ( $form_data['contract']->contract_id ? $form_data['contract']->contract->number : $form_data['contract']->number) : '<input class="large" style="text-align:right; border: none; width: 120px;" type="text">'?> 
                        <input hidden id="member_id" value="<?= isset($form_data['contract']) ?  $form_data['contract']->member_id : '' ?>"></div>
                    </div>
                    <div style="display: flex; flex-direction: row; justify-content:center;">
                        <div style="margin-left: 20px;">
                            <strong>Středisko:</strong> 
                            <?php foreach($form_data['sequences'] as $id => $name) : ?>
                            <input type="checkbox" name="strd" <?= isset($form_data['valid_member_sequence']) && $form_data['valid_member_sequence'] ? 'disabled' : '' ?> <?= isset($form_data['contract']) && $form_data['contract']->member->sequence_id == $id ? 'checked' : '' ?>> 
                            <label class="<?= isset($form_data['contract']) && $form_data['contract']->member->sequence_id == $id ? 'system-info' : '' ?>"><?=$name ?></label>
                            <?php endforeach ?>
                        </div>
                    </div>
                    <script>
                        $('input[name="strd"]').on('change', function(){$('input[name="strd"]').not(this).prop('checked', false);});
                    </script>
                    
                    <div class="content">
                        <?= Contract_Model::get_contract_shard(Contract_Model::TEMPLATE_SHARD_INFOTABLE, ['form_data' => $form_data]) ?>
                        <div class="content-text">
                            <?= Contract_Model::get_contract_shard(Contract_Model::TEMPLATE_SHARD_TEXT_1, [], Contract_Model::TYPE_CONTRACT) ?>
                        </div>

                        <div class="bullet-point">
                            <div style="display: flex; flex-direction: row;"><strong>Specifikace Služeb - předmět Smlouvy:</strong> <div style="margin-left: 20px;"><input type="checkbox" checked/><label>na samostatné příloze</label></div></div>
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
                        
                        <?= Contract_Model::get_contract_shard(Contract_Model::TEMPLATE_SHARD_FEES, ['form_data' => $form_data]) ?>
                        
                        <div class="bullet-point">
                            <div style="display: flex; flex-direction: row; justify-content: flex-start;">
                                <strong>Měsíční platba za zvolený tarif &nbsp;</strong>
                                <div style="height: 1em; border-bottom: 1px dashed black; width: 45px; text-align: right;"><strong><?= isset($form_data['fee']) ? Invoice_Model::get_rounded_price($form_data['fee']->amount, Settings::get('default_rounding')) : '<input style="text-align:right; border: none; border-bottom: 1px dashed black; width: 100%;" type="text">' ?></strong></div> &nbsp;<strong> Kč bez DPH,</strong> &nbsp;
                                <div style="height: 1em; border-bottom: 1px dashed black; width: 45px; text-align: right;"><strong><?= isset($form_data['fee']) ? Invoice_Model::get_rounded_price($form_data['fee']->amount * (1+$form_data['vat_rate']), Settings::get('default_rounding')) : '<input style="text-align:right; border: none; border-bottom: 1px dashed black; width: 100%;" type="text">' ?></strong></div> &nbsp;<strong>Kč včetně DPH. </strong>
                            </div>
                        </div>
                        <div id="device_change_add">
                            <?= Contract_Model::get_contract_shard(Contract_Model::TEMPLATE_SHARD_INSTALL_PRICE, [], Contract_Model::TYPE_CONTRACT) ?>
                        </div>
                        <div class="bullet-point">
                            <div style="display: flex; flex-direction: row; justify-content: flex-start; align-items: center;">
                                <strong>Doba trvání smlouvy: &nbsp; </strong>
                                <table>
                                    <tr>
                                        <td><span><input type="checkbox" name="duration"  <?= isset($form_data['fee']) ? "disabled" : "" ?> <?= isset($form_data['fee']) && (!is_numeric($form_data['fee']->duration) || $form_data['fee']->duration < 1) ? "checked" : "" ?> /> <label class="<?= isset($form_data['fee']) && (!is_numeric($form_data['fee']->duration) || $form_data['fee']->duration) < 1 ? "system-info" : "" ?>">na dobu neurčitou</label> </span> <span style="margin-right: 10px;"></span> </td>
                                        <td><span><input type="checkbox" name="duration" <?= isset($form_data['fee']) ? "disabled" : "" ?> <?= isset($form_data['fee']) && $form_data['fee']->duration == 24 ? "checked" : "" ?>/> <label class="<?= isset($form_data['fee']) && $form_data['fee']->duration == 24 ? "system-info" : "" ?>">na dobu 2 let</label> </span> <span style="margin-right: 10px;"></span> </td>
                                        <td><div style="display: flex; justify-content: flex-start;"><input type="checkbox" name="duration" <?= isset($form_data['fee']) ? "disabled" : "" ?> <?= isset($form_data['fee']) && is_numeric($form_data['fee']->duration) && $form_data['fee']->duration > 0 && $form_data['fee']->duration != 24 ? "checked" : "" ?> />
                                        <label class="<?= isset($form_data['fee']) && is_numeric($form_data['fee']->duration) && $form_data['fee']->duration > 0 && $form_data['fee']->duration != 24 ? "system-info" : "" ?>">jiná: </label> <input style="text-align:right; width: 30px;" <?= isset($form_data['fee']) ? 'disabled' : '' ?> type="text" value="<?= isset($form_data['fee']) && is_numeric($form_data['fee']->duration) && $form_data['fee']->duration > 0 && $form_data['fee']->duration != 24 ? $form_data['fee']->duration : "" ?>"><label> měsíců</label> </div> </td>
                                    </tr>
                                </table>
                                <script>
                                    $('input[name="duration"]').on('change', function(){$('input[name="duration"]').not(this).prop('checked', false);});
                                </script>
                            </div>
                        </div>
                        <div class="bullet-point">
                            <div style="display: flex; flex-direction: row; justify-content: flex-start; align-items: center;">
                                <strong> Nabývá účinnosti dne:</strong>&nbsp;
                                <input <?= isset($form_data['fee']) ? 'disabled' : '' ?> type="text" class="<?= isset($form_data['fee']) ? 'system-info' : '' ?>" style="width: 150px;" value="<?= isset($form_data['fee']) ? date('d.m.Y', strtotime($form_data['fee']->start_date)) : '' ?>">
                            </div>
                        </div>
                        <div class="bullet-point">
                            <div style="display: flex; flex-direction: row; justify-content: flex-start; align-items: center;">
                                <strong>Fakturační období: &nbsp; </strong>
                                <table>
                                    <tr>
                                        <td><span><input type="checkbox" name="inv_period" <?= isset($form_data['fee']) ? "disabled" : "" ?> <?= isset($form_data['fee']) && $form_data['fee']->invoicing_period == 1 ? 'checked' : ''?> /> <label class="<?= isset($form_data['fee']) && $form_data['fee']->invoicing_period == 1 ? 'system-info' : ''?>">kalendářní měsíc</label> </span> <span style="margin-right: 10px;"></span> </td>
                                        <td><span><input type="checkbox" name="inv_period" <?= isset($form_data['fee']) ? "disabled" : "" ?> <?= isset($form_data['fee']) && $form_data['fee']->invoicing_period == 3 ? 'checked' : ''?> /> <label class="<?= isset($form_data['fee']) && $form_data['fee']->invoicing_period == 3 ? 'system-info' : ''?>">kalendářní čtvrtletí</label> </span> <span style="margin-right: 10px;"></span> </td>
                                        <td><span><input type="checkbox" name="inv_period" <?= isset($form_data['fee']) ? "disabled" : "" ?> <?= isset($form_data['fee']) && $form_data['fee']->invoicing_period == 6 ? 'checked' : ''?> /> <label class="<?= isset($form_data['fee']) && $form_data['fee']->invoicing_period == 6 ? 'system-info' : ''?>">kalendářní pololetí</label> </span> <span style="margin-right: 10px;"></span> </td>
                                        <td><span><input type="checkbox" name="inv_period" <?= isset($form_data['fee']) ? "disabled" : "" ?> <?= isset($form_data['fee']) && $form_data['fee']->invoicing_period == 12 ? 'checked' : ''?> /> <label class="<?= isset($form_data['fee']) && $form_data['fee']->invoicing_period == 12 ? 'system-info' : ''?>">kalendářní rok</label> </span> <span style="margin-right: 10px;"></span> </td>
                                    </tr>
                                </table>
                            </div>
                            <script>
                                $('input[name="inv_period"]').on('change', function(){$('input[name="inv_period"]').not(this).prop('checked', false);});
                            </script>
                        </div>
                        <div class="bullet-point">
                            <div style="display: flex; flex-direction: row; justify-content: flex-start; align-items: center;">
                                <strong> Poznámka:</strong> &nbsp;
                                <input style="width: 100%; line-height: 1.5em;" type="text" value="<?= isset($form_data['contract']) ? $form_data['contract']->comment : "" ?>">
                            </div>
                                <input type="text" style=" width: 100%; padding-left: 5px; line-height: 1.5em;">
                        </div>
                        <div>
                            <?= Contract_Model::get_contract_shard(Contract_Model::TEMPLATE_SHARD_TEXT_2, [], Contract_Model::TYPE_CONTRACT) ?>
                        </div>
                    </div>
                </div>
                <?= Contract_Model::get_contract_shard(Contract_Model::TEMPLATE_SHARD_FOOTER, ['page' => 1]) ?>
            </div>
            <div class="page-delimiter">
                Strana 2
            </div>
            <div id="vop" class='space-between' style="position:relative; flex-direction: column; padding: 0.5cm 1cm 0.5cm 1cm; min-width: <?php echo $page_width ?>; width: <?php echo $page_width ?>; height: <?php echo $page_height ?>; min-height: <?php echo $page_height ?>">
                <div>
                    <?= Contract_Model::get_contract_shard(Contract_Model::TEMPLATE_SHARD_LOGO,[], Contract_Model::TYPE_CONTRACT) ?>
                    <?= Contract_Model::get_contract_shard(Contract_Model::TEMPLATE_SHARD_TERMS_AND_CONDITIONS, [], Contract_Model::TYPE_CONTRACT) ?>
                </div>
                <?= Contract_Model::get_contract_shard(Contract_Model::TEMPLATE_SHARD_FOOTER, ['page' => 2]) ?>
            </div>
            <div class="page-delimiter">
                Strana 3
            </div>
            <div id="protocol" class='space-between' style="position:relative; flex-direction: column; padding: 0.5cm 1cm 0.5cm 1cm; min-width: <?php echo $page_width ?>; width: <?php echo $page_width ?>; height: <?php echo $page_height ?>; min-height: <?php echo $page_height ?>">
                <div>
                    <?= Contract_Model::get_contract_shard(Contract_Model::TEMPLATE_SHARD_LOGO,[], Contract_Model::TYPE_CONTRACT) ?>
                    <?= Contract_Model::get_contract_shard(
                        Contract_Model::TEMPLATE_SHARD_PROTOCOL, 
                        isset($form_data['contract']) ?
                            [
                                // 'amendment_nr' => $form_data['contract']->number,
                                'contract_nr'  => $form_data['contract']->number
                            ] : [], 
                            Contract_Model::TYPE_CONTRACT) ?>
                </div>
                <?= Contract_Model::get_contract_shard(Contract_Model::TEMPLATE_SHARD_FOOTER, ['page' => 3]) ?>
            </div>
            </div>
        </div>
        <div class="btn-download">
            <button type="submit" class="download" onclick="download()">Stáhnout smlouvu</button>
        </div>
            <!-- </form> -->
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
            var member_id = document.getElementById("member_id").value;
            canvas.toDataURL('image/png')
            var doc = new jsPDF();
            doc.addImage(canvas, 0, 0, 211, 298);
            doc.addPage();
            // Add VOP
            var vop = await html2canvas(document.querySelector("#vop"), {scale: 4});
            vop.toDataURL('image/png');
            doc.addImage(vop, 0, 0, 211, 298);
            doc.addPage();
            // Add protocol
            var vop = await html2canvas(document.querySelector("#protocol"), {scale: 4});
            vop.toDataURL('image/png');
            doc.addImage(vop, 0, 0, 211, 298);
            if(member_id)
                doc.save("Smlouva c." + member_id + ".pdf");
            else
                doc.save("Smlouva.pdf");
        });
    }   

</script>
