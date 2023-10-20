<!doctype html>
<html>
	<head>
		<title><?php echo __('Contract') ?></title>
                
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/1.5.3/jspdf.debug.js" integrity="sha384-NaWTHo/8YCBYJ59830LTz/P4aQZK1sS0SneOgAvhsIl3zBu8r9RevNg5lHCHAuQ/" crossorigin="anonymous"></script>
        <?php echo html::script('media/js/jquery.min', FALSE) ?>
        <script src="/media/js/html2canvas.js"></script>
        <meta name=”viewport” content=”width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no” />
                
		<STYLE type="text/css">
                    *{font-family:"Calibri", sans-serif; font-size: 15px;}
                    .head{ width: 100%;}
                    .space-between{display:flex; justify-content: space-between;}
                    .logo img{width: 5cm; height: auto;} .logo{margin-left: -6px;}
                    .info, .info ul{list-style: none; text-align: right; font-size: 15px;  padding-right: 10px;}
                    .content{padding: 0 20px; font-size: 15px; } .content>div{margin: 7px 0;}
                    .head_under{margin: -10px 20px 0 20px; display: flex; justify-content: space-between;}
                    .head_under div {text-align: left; font-weight: bold; font-size: 18px !important; text-transform: uppercase;}
                    td{ -webkit-box-sizing: border-box; -moz-box-sizing: border-box; box-sizing: border-box;}
                    .main_table table td, .table-tarif table td{border: 1px solid black;} .main_table table, .table-tarif table{border-collapse:collapse; width: 100%;}
                    .main_table table thead td{font-weight: bold; padding: 1px 5px; font-size: 14px; width: 50%; max-width: 50%;}
                    .main_table table tbody tr td:nth-child(odd){width: 15%; max-width: 15%; padding: 5px; font-size: 14px;} 
                    .main_table table tbody tr td:nth-child(even){width: 28%; max-width: 28%; padding: 5px 3px; font-size: 14px;}
                    .content-text{text-align: justify; padding: 0 3px; font-size: 13px !important;}
                    .table-tarif table td{text-align: center; padding: 0 10px; font-size: 13px; min-width: 80px;} .table-tarif table thead{font-weight: bold;}
                    .invoicing_period{padding: 0 20px;} .invoicing_period> div:first-child{font-weight: bold;} 
                    .p_choices{font-style: italic; display: flex; justify-content: space-between; margin-top: 3px; font-size: 15px;} .p_choices > div {text-decoration: line-through;} .chosen{text-decoration: none !important;}
                    .contract_info ul, .contract_info ul li{padding-left: 10px; text-align: justify;}
                    .signature_container {display:flex; flex-direction: column; justify-content: flex-end; font-size: 15px; padding: 0 20px;}
                    .signature div{border-top: 1px solid black; padding: 0 20px;} .signature{text-align: center; }
                    body{display: flex; flex-direction: row; margin:0;}
                    .btn-download button{ margin-left: 150px; background: transparent; padding: 5px 10px; cursor: pointer; border: 2px solid #009fe3; border-radius: 10px; color: #666666; font-size: 25px; margin-top: 1cm;}
                    .btn-download button:focus, .btn-download button:active{border: 2px solid #009900; outline: 0;}
                    .orderNumber{position: absolute; top: 20px; right: 55px; font-size: 17px;}
                    .checkbox input[type="checkbox"]:checked + label::after {
                    font-family: 'FontAwesome';
                    content: "\f00d";
                    }
                    .bullet-point{
                        display: list-item;
                        margin-left: 1em;
                    }
                    .bullet-point-2{
                        display: list-item;
                        list-style-type: circle;
                        margin-left: 1em;
                    }
                    .level-2{
                        margin: 0 0 0 3em !important;
                    }
                    .bottom-text{
                        font-size: 13px;
                    }

                    .footer table{
                        width: 100%;
                    }

                    .footer table td:not(:nth-child(1)) {
                        border-left: 1px solid black;
                    }

                    .footer table td {
                        padding: 5px;
                        color: #888;
                    }

                    input[type="text"], textarea{
                        border: none;
                        outline: none;
                        padding: 0;
                        border-bottom: 1px dashed black; /* You can adjust the color and thickness of the outline */
                    }
                    input[type="checkbox"]
                    {
                        margin: 0 3px;
                        width: 11px;
                        height: 11px
                    }
                    input:disabled {
                        background-color: transparent;
                        color: black;
                    }

                    .system-info
                    {
                        font-weight: bold;
                    }
		</STYLE>
	</head>

    <?php 
    if(isset($form_data['contract']))
    {
        $has_same_domicile = $form_data['contract']->member->address_point_id == $form_data['domicile']->id;
        
        if($has_same_domicile)
        {
            $domicile = $form_data['contract']->member->address_point;
            $conn_place = $form_data['contract']->member->address_point;
        }
        else
        {
            $conn_place = $form_data['contract']->member->address_point;
            $domicile = $form_data['domicile'];
            $gps_result = ORM::factory('address_point')->get_gps_coordinates($conn_place->id);
            $gps = gps::degrees($gps_result->gpsx, $gps_result->gpsy, true);
        }
    }
    ?>

	<body>
        <div id="contract" class='space-between' style="position:relative; flex-direction: column; padding: 0.5cm 1cm 0.5cm 1cm; min-width: <?php echo $page_width ?>; width: <?php echo $page_width ?>; height: <?php echo $page_height ?>; min-height: <?php echo $page_height ?>">
            <!-- <form method="post" id="main_form"> -->
            <div>
                <div class="logo"><img src="/media/images/unartel_logo.jpg"/></div>
                
                <div class="head_under">
                    <div> Smlouva o poskytování služeb elektronických komunikací </div><div> Č.  <?= isset($form_data['contract']) ? $form_data['contract']->number : '<input style="text-align:right; border: none; width: 120px;" type="text">'?> 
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
                    <div class="main_table">
                        <div style="display: flex; flex-direction: row; justify-content:space-between;">
                            <div><strong class="bullet-point">Zákazník</strong></div>
                            <div><?= !empty($form_data['oku_code']) ? 'Ověřovací kód: ' . $form_data['oku_code'] : '' ?></div>
                        </div>
                        <table>
                            <tbody>
                                <tr>
                                    <td>Jméno a příjmení / Obchodní jméno</td>
                                    <td class="system-info" colspan="3">
                                        <?php if(isset($form_data['contract'])) : ?>
                                            <?= $form_data['contract']->member->organization_identifier == '' ?
                                            $form_data['user'] :
                                            $form_data['contract']->member->name?>
                                        <?php else: ?>
                                            <input style="border: none; width: 100%;" type="text">
                                        <?php endif ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Jméno zástupce</td>
                                    <td class="system-info">
                                        <?php if(isset($form_data['contract'])) : ?>
                                            <?= $form_data['contract']->member->organization_identifier != '' ?
                                            $form_data['user'] :
                                                ''?>
                                        <?php else: ?>
                                            <input style="border: none; width: 100%;" type="text">
                                        <?php endif ?>
                                    </td>
                                    <td>Způsob oprávnění zástupce</td>
                                    <td><input style="border: none; width: 100%;" type="text"></td>
                                </tr>
                                <tr>
                                    <td>Rodné číslo / Datum narození / IČO</td>
                                    <td class="system-info">
                                        <?php if(isset($form_data['contract'])) : ?>
                                            <?= $form_data['contract']->member->organization_identifier != '' ?
                                            $form_data['contract']->member->organization_identifier :
                                            ($form_data['contract']->member->birth_certificate_number != '' ? $form_data['contract']->member->birth_certificate_number : date("d.m.Y", strtotime($form_data['user']->birthday)))?>
                                        <?php else: ?>
                                            <input style="border: none; width: 100%;" type="text">
                                        <?php endif ?>
                                        
                                    </td>
                                    <td>DIČ</td>
                                    <td class="system-info"> 
                                        <?php if(isset($form_data['contract'])) : ?>
                                            <?=$form_data['contract']->member->vat_organization_identifier ?>
                                        <?php else: ?>
                                            <input style="border: none; width: 100%;" type="text">
                                        <?php endif ?>
                                   </td>
                                </tr>
                                <tr>
                                    <td>Telefon</td>
                                    <td class="system-info">
                                        <?php if(isset($form_data['phones'])) : ?>
                                            <?=$form_data['phones'] ?>
                                        <?php else: ?>
                                            <input style="border: none; width: 100%;" type="text">
                                        <?php endif ?>
                                    <td>Email</td>
                                    <td class='small-text system-info'>
                                        <?php if(isset($form_data['emails'])) : ?>
                                            <?=$form_data['emails'] ?>
                                        <?php else: ?>
                                            <input style="border: none; width: 100%;" type="text">
                                        <?php endif ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="4"><i>Adresa trvalého bydliště / sídlo</i></td>
                                </tr>
                                <tr>
                                    <td>Ulice a č.p.</td>
                                    <td colspan="3" class='small-text system-info'>
                                        <?php if(isset($domicile)) : ?>
                                            <?= ($domicile->street->street != '' ?
                                            $domicile->street->street :
                                            $domicile->town->quarter) . " " . $domicile->street_number ?>
                                        <?php else: ?>
                                            <input style="border: none; width: 100%;" type="text">
                                        <?php endif ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Obec / město</td>
                                    <td class="system-info">
                                        <?php if(isset($domicile)) : ?>
                                            <?= $domicile->town->town  ?>
                                        <?php else: ?>
                                            <input style="border: none; width: 100%;" type="text">
                                        <?php endif ?>
                                    </td>
                                    <td>PSČ</td>
                                    <td class="system-info">
                                        <?php if(isset($domicile)) : ?>
                                            <?= chunk_split($domicile->town->zip_code, 3, ' ') ?>
                                        <?php else: ?>
                                            <input style="border: none; width: 100%;" type="text">
                                        <?php endif ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="4"><i>Korespondenční adresa</i> (vyplnit pouze, je-li odlišná od adresy trvalého bydliště / sídla)</td>
                                </tr>
                                <tr>
                                    <td>Ulice a č.p.</td>
                                    <td colspan="3"><input style="border: none; width: 100%;" type="text"></td>
                                </tr>
                                <tr>
                                    <td>Obec / město</td>
                                    <td><input style="border: none; width: 100%;" type="text"></td>
                                    <td>PSČ</td>
                                    <td><input style="border: none; width: 100%;" type="text"></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="content-text">
                        uzavírá dnešního dne tuto Smlouvu o poskytování služeb elektronických komunikací (dále jen "<strong>Smlouva</strong>") 
                        se společností UnArtel s.r.o., Dlouhá 300, 763 21, Slavičín, IČ: 29284074, DIČ: CZ29284074, tel: 571 110 963,
                        e-mail: info@unartel.cz, zapsaná u KS v Brně pod sp. zn. C&nbsp;70903 (dále jen "<strong>Poskytovatel</strong>") za následujících podmínek:
                    </div>

                    <div class="bullet-point">
                        <div style="display: flex; flex-direction: row;"><strong>Specifikace Služeb - předmět Smlouvy:</strong> <div style="margin-left: 20px;"><input type="checkbox"/><label>na samostatné příloze</label></div></div>
                    </div>
                    <div class="level-2 bullet-point-2">
                        <div>
                            Místo připojení: <span style="margin-right: 40px;"></span>
                            <input name="conn_place" required type="checkbox" <?= isset($domicile) && $has_same_domicile ? 'checked' : '' ?> <?= isset($domicile) ? "disabled" : "" ?>> <span class="<?= isset($domicile) && $has_same_domicile ? "system-info" : "" ?>"> adresa bydliště/sídla </span> <span style="margin-right: 40px;"></span>
                            <input name="conn_place" required type="checkbox" <?= isset($domicile) ? "disabled" : "" ?>> korespondenční adresa <span style="margin-right: 40px;"></span>
                            <input name="conn_place" required type="checkbox" <?= isset($domicile) && !$has_same_domicile ? 'checked' : '' ?> <?= isset($domicile) ? "disabled" : "" ?>> <span class="<?= isset($domicile) && !$has_same_domicile ? "system-info" : "" ?>"> jiné: </span>
                        </div>
                        <script>
                            $('input[name="conn_place"]').on('change', function(){$('input[name="conn_place"]').not(this).prop('checked', false);});
                        </script>
                        <div style="border-bottom: 1px dashed black;">
                            <?php if(isset($domicile)) : ?>
                                <span class="<?= !$has_same_domicile ? "system-info" : "" ?>"> <?= !$has_same_domicile ? (
                                    $conn_place->to_str()
                                ) : '' ?> <?= isset($gps) ? " - GPS: $gps" : '' ?></span>
                            <?php else: ?>
                                <input style="border: none; width: 100%;" type="text">
                            <?php endif ?>
                        </div>
                    </div>
                    
                    <table>
                        <tr>
                            <td rowspan="3" style="vertical-align:top;"> <div class="level-2 bullet-point-2">Tarif:  </div></td>
                            <td>
                                <span><input name="tariff" type="checkbox"/> <label>WIFI M</label> </span> 
                            </td>
                            <td>
                                <span><input name="tariff" type="checkbox"/> <label>WIFI L</label> </span> 
                            </td>
                            <td>
                                <span><input name="tariff" type="checkbox"/> <label>WIFI XL</label> </span> 
                            </td>
                            <td colspan="">
                                <span><input name="tariff" type="checkbox"/> <label>WIFI XXL</label> </span>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <span><input name="tariff" type="checkbox"/> <label>OPTIKA M</label> </span> 
                            </td>   
                            <td>
                                <span><input name="tariff" type="checkbox"/> <label>OPTIKA L</label> </span> 
                                </td>   
                            <td>
                                <span><input name="tariff" type="checkbox"/> <label>OPTIKA XL</label> </span> 
                                </td>   
                            <td>
                                <span><input name="tariff" type="checkbox"/> <label>OPTIKA XXL</label> </span>
                                &nbsp;
                            </td>  
                            <td style="border-left: 1px solid black; padding-left: 3px;">
                                &nbsp;
                                <label><b>Typ:</b></label>
                                <span><input name="tariff_opt_type" type="checkbox"/> <label>FTTBuild</label> </span>
                            </td>   
                            <td colspan="">
                                <span><input name="tariff_opt_type" type="checkbox"/> <label>FTTHome</label> </span> 
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <span><input name="tariff" type="checkbox"/> <label>INDIVIDUAL</label> </span>
                                </td>   
                            <td>
                                <span><input id="public_ip" type="checkbox"/> <label>VEŘEJNÁ IP:</label> </span>
                            </td>
                            <td colspan="3">
                                <input id="public_ip_text" disabled type="text">
                            </td>
                        </tr>
                    </table>
                        
                    <script>
                        $('#public_ip').on('change', function() {
                            if($(this).prop('checked'))
                            {
                                $('#public_ip_text').prop('disabled', false);
                            }
                            else
                            {
                                $('#public_ip_text').prop('disabled', true);
                            }
                        });
                    </script>
                    
                    <div class="bullet-point">
                        <div style="display: flex; flex-direction: row; justify-content: flex-start;">
                            <strong>Měsíční platba za zvolený tarif &nbsp;</strong>
                            <div style="height: 1em; border-bottom: 1px dashed black; width: 45px; text-align: right;"><strong><?= isset($form_data['fee']) ? $form_data['fee']->amount : '<input style="text-align:right; border: none; border-bottom: 1px dashed black; width: 100%;" type="text">' ?></strong></div> &nbsp;<strong> Kč bez DPH,</strong> &nbsp;
                            <div style="height: 1em; border-bottom: 1px dashed black; width: 45px; text-align: right;"><strong><?= isset($form_data['fee']) ? ceil($form_data['fee']->amount * 1.21) : '<input style="text-align:right; border: none; border-bottom: 1px dashed black; width: 100%;" type="text">' ?></strong></div> &nbsp;<strong>Kč včetně DPH. </strong>
                        </div>
                    </div>
                    <div class="bullet-point">
                        <strong>Instalační poplatek</strong> (uvedená cena je bez DPH):
                    </div>
                    <div class="level-2">
                        <table>
                            <tr>
                                <td><span><input name="install_price" type="checkbox" checked/> <label>0 Kč</label> </span> <span style="margin-right: 10px;"></span> </td>
                                <td><span><input name="install_price" type="checkbox"/> <label>5.000 Kč</label> </span> <span style="margin-right: 10px;"></span> </td>
                                <td><span><input name="install_price" type="checkbox"/> <label>7.000 Kč</label> </span> <span style="margin-right: 10px;"></span> </td>
                                <td><span><input name="install_price" type="checkbox"/> <label>12.000 Kč</label> </span> <span style="margin-right: 10px;"></span> </td>
                                <td><div style="display: flex; justify-content: flex-start; align-items: center;"><input name="install_price" id="install_price_custom" required type="checkbox"/><input disabled id="install_price_custom_value" style=" text-align:right; width: 50px; height: 1em;" type="text"> <label>&nbsp;Kč</label> <span style="margin-right: 10px;"></span> </div> </td>
                                <td><span><input type="checkbox" /> <label>100% sleva na poplatek</label> </span> </td>
                            </tr>
                        </table>
                    </div>
                    <script>
                        $('input[name="install_price"]').on('change', function()
                        {
                            $('input[name="install_price"]').not(this).prop('checked', false);
                            $('#install_price_custom_value').val('');
                            $('#install_price_custom_value').prop('disabled', true);
                        });

                        $('#install_price_custom').on('change', function()
                        {
                            if($(this).prop('checked'))
                            {
                                $('#install_price_custom_value').prop('disabled', false);
                            }
                            else
                            {
                                $('#install_price_custom_value').prop('disabled', true);
                            }
                        });
                    </script>
                    <div class="bullet-point">
                        <div><strong>Poskytoval pro provoz služby</strong> poskytuje zákazníkovi koncové zařízení formou:  <span style="margin-right:10px;"><input type="checkbox"/> <label>nájmu</label> </span> <span><input type="checkbox"/> <label>bezúplatné zápůjčky</label> </span></div>
                        <div style="display: flex; flex-direction: row; justify-content: flex-start; margin-top: 5px; align-items: center;">
                            Měsíční platba za nájem zařízení &nbsp;
                            <input style="width:50px; text-align: right;" type="text" value="" >&nbsp;Kč bez DPH, &nbsp;
                            <input style="width:50px; text-align: right;" type="text" value="" >&nbsp;Kč včetně DPH. 
                        </div>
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
                            <input style="width: 100%" type="text" value="<?= isset($form_data['contract']) ? $form_data['contract']->comment : "" ?>">
                        </div>
                    </div>
                    <div class="">
                        <div class="bullet-point-2 bottom-text">
                            Bližší specifikaci Služby obsahuje Ceník připojení k síti internet Poskytovatele.
                        </div>
                        <div class="bullet-point-2 bottom-text">
                            Forma vyúčtování: Faktury jsou vystaveny a zaslány elektronicky (e-mailem). V případně zaslání poštou bude účtován poplatek 50 Kč + DPH.
                        </div>
                        <div class="bullet-point-2 bottom-text">
                            Způsob platby: Bankovním převodem (platební údaje jako číslo účtu a variabilní symbol jsou součástí zasílané faktury).
                        </div>
                        <div class="bullet-point-2 bottom-text">
                            Smlouva pokračuje na další straně.
                        </div>
                    </div>
                </div>
            </div>
            <div class="footer">
                <table>
                    <tr>
                        <td>
                            <div>Strana: 1</div>
                        </td>
                        <td>
                            <div>UnArtel s.r.o</div>
                            <div>Dlouhá 300</div>
                            <div>763 21, Slavičín</div>
                        </td>
                        <td>
                            <div>IČO: 29284074</div>
                            <div>DIČ: CZ29284074</div>
                            <div>Sp. zn. C 70903, Kr. soud v Brně</div>
                        </td>
                        <td>
                            <div>+420 774 720 196</div>
                            <div>+420 571 110 963</div>
                            <div>info@unartel.cz</div>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
        <div class="btn-download">
            <button type="submit" onclick="download()">Stáhnout smlouvu</button>
        </div>
            <!-- </form> -->
	</body>
</html>



<script>    
    
    function download()
    {
        var scale = 'scale(1)';
        document.body.style.webkitTransform =  scale;    // Chrome, Opera, Safari
        document.body.style.msTransform =   scale;       // IE 9
        document.body.style.transform = scale; 
        
        html2canvas(document.querySelector("#contract"), {scale: 4}).then(canvas => {
            var member_id = document.getElementById("member_id").value;
            canvas.toDataURL('image/png')
            var doc = new jsPDF();
            doc.addImage(canvas, 0, 0, 211, 298);
            if(member_id)
                doc.save("Smlouva c." + member_id + ".pdf");
            else
                doc.save("Smlouva.pdf");
        });
    }   

</script>
