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
                    .table-tarif table td{text-align: center; padding: 0 10px; font-size: 13px; min-width: 80px;;} .table-tarif table thead{font-weight: bold;}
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
    ?>

	<body>
        <div id="contract" class='space-between' style="position:relative; flex-direction: column; padding: 0.5cm 1cm 0.5cm 1cm; min-width: <?php echo $page_width ?>; width: <?php echo $page_width ?>; height: <?php echo $page_height ?>; min-height: <?php echo $page_height ?>">
            <!-- <form method="post" id="main_form"> -->
            <div>
                <div class="logo"><img src="/media/images/unartel_logo.jpg"/></div>
                <div class="head_under">
                    <div> Dodatek <?=$form_data['contract']->number ? "č. " . $form_data['contract']->number : ""?> smlouvy o poskytování služeb elektronických komunikací </div><div> Č.  <?=$form_data['contract']->contract->number?> 
                    <input hidden id="member_id" value="<?= $form_data['contract']->member_id ?>"></div>
                </div>
                <div style="display: flex; flex-direction: row; justify-content:center;">
                    <div style="margin-left: 20px;">
                        <strong>Středisko:</strong> 
                        <?php foreach($form_data['sequences'] as $id => $name) : ?>
                        <input type="checkbox" <?= $form_data['valid_member_sequence'] ? 'disabled' : '' ?> <?= $form_data['contract']->member->sequence_id == $id ? 'checked' : '' ?>> 
                        <label class="<?= $form_data['contract']->member->sequence_id == $id ? 'system-info' : '' ?>"><?=$name ?></label>
                        <?php endforeach ?>
                    </div>
                </div>
                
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
                                    <td class="system-info" colspan="3"><?= $form_data['contract']->member->organization_identifier == '' ?
                                            $form_data['user'] :
                                            $form_data['contract']->member->name?></td>
                                </tr>
                                <tr>
                                    <td>Jméno zástupce</td>
                                    <td class="system-info"><?= $form_data['contract']->member->organization_identifier != '' ?
                                            $form_data['user'] :
                                                ''?></td>
                                    <td>Způsob oprávnění zástupce</td>
                                    <td><input style="border: none; width: 100%;" type="text"></td>
                                </tr>
                                <tr>
                                    <td>Rodné číslo / Datum narození / IČO</td>
                                    <td class="system-info"><?= ($form_data['contract']->member->organization_identifier != '' ?
                                            $form_data['contract']->member->organization_identifier :
                                            ($form_data['contract']->member->birth_certificate_number != '' ? $form_data['contract']->member->birth_certificate_number : date("d.m.Y", strtotime($form_data['user']->birthday))))?></td>
                                    <td>DIČ</td>
                                    <td class="system-info"> <?= $form_data['contract']->member->vat_organization_identifier ?></td>
                                </tr>
                                <tr>
                                    <td>Telefon</td>
                                    <td class="system-info"><?= $form_data['phones'] ?></td>
                                    <td>Email</td>
                                    <td class='small-text system-info'>
                                        <?= $form_data['emails'] ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="4"><i>Adresa trvalého bydliště / sídlo</i></td>
                                </tr>
                                <tr>
                                    <td>Ulice a č.p.</td>
                                    <td colspan="3" class='small-text system-info'><?= ($domicile->street->street != '' ?
                                            $domicile->street->street :
                                            $domicile->town->quarter) . " $domicile->street_number" ?></td>
                                </tr>
                                <tr>
                                    <td>Obec / město</td>
                                    <td class="system-info"><?= $domicile->town->town  ?></td>
                                    <td>PSČ</td>
                                    <td class="system-info"><?= $domicile->town->zip_code ?></td>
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
                        uzavírá dnešního dne tento Dodatek smlouvy o poskytování služeb elektronických komunikací (dále jen "<strong>Dodatek</strong>") 
                        se společností UnArtel s.r.o., Dlouhá 300, 763 21, Slavičín, IČ: 29284074, DIČ: CZ29284074, tel: 571 110 963,
                        e-mail: info@unartel.cz, zapsaná u KS v Brně pod sp. zn. C&nbsp;70903 (dále jen "<strong>Poskytovatel</strong>") za následujících podmínek:
                    </div>

                    <div class="bullet-point">
                        <div style="display: flex; flex-direction: row; justify-content: flex-start; align-items: center;">
                            <strong>Předmět dodatku: &nbsp; </strong>
                            <table>
                                <tr>
                                    <td><span><input type="checkbox" disabled <?= $form_data['type'] != Contracts_Controller::AMENDMENT_IP_CANCEL ? "checked" : "" ?> /> <label class="<?= $form_data['type'] != Contracts_Controller::AMENDMENT_IP_CANCEL ? 'system-info' : '' ?>">zřízení veřejné IP adresy</label> </span> <span style="margin-right: 10px;"></span> </td>
                                    <td><span><input type="checkbox" disabled <?= $form_data['type'] == Contracts_Controller::AMENDMENT_IP_CANCEL ? "checked" : "" ?>/> <label class="<?= $form_data['type'] == Contracts_Controller::AMENDMENT_IP_CANCEL ? "system-info" : "" ?>">zrušení veřejné IP adresy</label> </span> <span style="margin-right: 10px;"></span> </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    <div class="bullet-point">
                        <div>
                            <strong>Specifikace služeb</strong> (dále jen <b>Služba</b>):</div>
                        </div>
                    <div class="level-2 bullet-point-2">
                        <div>
                            Místo připojení: <span style="margin-right: 40px;"></span>
                            <input name="conn_place" required type="checkbox" <?= $has_same_domicile ? 'checked' : '' ?> disabled> <span class="<?= $has_same_domicile ? 'system-info' : '' ?>">adresa bydliště/sídla</span> <span style="margin-right: 40px;"></span>
                            <input name="conn_place" required type="checkbox" disabled> korespondenční adresa <span style="margin-right: 40px;"></span>
                            <input name="conn_place" required type="checkbox" <?= !$has_same_domicile ? 'checked' : '' ?> disabled> <span class="<?= !$has_same_domicile ? 'system-info' : '' ?>">jiné:</span>
                        </div>
                        <div style="border-bottom: 1px dashed black; <?= !$has_same_domicile ? "" : "margin-top:20px;" ?>"><span class="<?= !$has_same_domicile ? 'system-info' : '' ?>"><?= !$has_same_domicile ? (
                            $conn_place->to_str()
                        ) : '' ?> <?= isset($gps) ? " - GPS: $gps" : '' ?></span></div>
                    </div>
                    
                    <div class="level-2 bullet-point-2">
                        <div style="margin-top: 10px;"></div>
                        <label>Veřejná IP:</label> 
                        <input id="public_ip_text" class="system-info" disabled type="text" value="<?= $form_data['fee']->data ?>">
                    </div>
                        
                    <div class="bullet-point">
                        <div style="display: flex; flex-direction: row; justify-content: flex-start;">
                            <strong>Měsíční platba za službu &nbsp;</strong>
                            <div style="height: 1em; border-bottom: 1px dashed black; width: 45px; text-align: right;"><strong><?= $form_data['fee']->amount  ?></strong></div> &nbsp;<strong> Kč bez DPH,</strong> &nbsp;
                            <div style="height: 1em; border-bottom: 1px dashed black; width: 45px; text-align: right;"><strong><?= ceil($form_data['fee']->amount * 1.21) ?></strong></div> &nbsp;<strong>Kč včetně DPH. </strong>
                        </div>
                    </div>
                    <div class="bullet-point">
                        <div style="display: flex; flex-direction: row; justify-content: flex-start;">
                            <strong>Celková měsíční platba za poskytované služby &nbsp;</strong>
                            <div style="height: 1em; border-bottom: 1px dashed black; width: 45px; text-align: right;"><strong><?= $form_data['parental_contract_total_fee']  ?></strong></div> &nbsp; <strong> Kč bez DPH, &nbsp;</strong>
                            <div style="height: 1em; border-bottom: 1px dashed black; width: 45px; text-align: right;"><strong><?= ceil($form_data['parental_contract_total_fee'] * 1.21) ?></strong></div> &nbsp;<strong> Kč včetně DPH.</strong>
                        </div>
                    </div>
                    <div class="bullet-point">
                        <div style="display: flex; flex-direction: row; justify-content: flex-start; align-items: center;">
                            <strong> Nabývá účinnosti dne:</strong>&nbsp;
                            <input class="system-info" disabled type="text" style="width: 150px;" value="<?= date('d.m.Y', strtotime($form_data['type'] == Contracts_Controller::AMENDMENT_IP_CANCEL ? $form_data['contract']->end_date : $form_data['contract']->start_date)) ?>">
                        </div>
                    </div>
                    <div class="bullet-point">
                        <div style="display: flex; flex-direction: row; justify-content: flex-start; align-items: center;">
                            <strong> Poznámka:</strong> &nbsp;
                            <input style="width: 100%" type="text" value="<?= $form_data['contract']->comment ?>">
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
                            Dodatek pokračuje na další straně.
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
        // At first, validate form


        var scale = 'scale(1)';
        document.body.style.webkitTransform =  scale;    // Chrome, Opera, Safari
        document.body.style.msTransform =   scale;       // IE 9
        document.body.style.transform = scale; 
        
        html2canvas(document.querySelector("#contract"), {scale: 4}).then(canvas => {
            var member_id = document.getElementById("member_id").value;
            canvas.toDataURL('image/png')
            var doc = new jsPDF();
            doc.addImage(canvas, 0, 0, 211, 298);
            doc.save("Dodatek - ver. IP c." + member_id + ".pdf");
        });
    }   

</script>
