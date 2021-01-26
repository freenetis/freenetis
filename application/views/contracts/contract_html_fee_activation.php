<!doctype html>
<html>
	<head>
		<title><?php echo __('Contract') ?></title>
                
                <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/1.5.3/jspdf.debug.js" integrity="sha384-NaWTHo/8YCBYJ59830LTz/P4aQZK1sS0SneOgAvhsIl3zBu8r9RevNg5lHCHAuQ/" crossorigin="anonymous"></script>
                <script src="/media/js/html2canvas.js"></script>
                <meta name=”viewport” content=”width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no” />
                
		<STYLE type="text/css">
                    .head{ width: 100%;}
                    .space-between{display:flex; justify-content: space-between;}
                    .logo img{width: 5cm; height: auto;} .logo{margin-left: -10px;}
                    .info, .info ul{list-style: none; text-align: right; font-size: 15px;  padding-right: 10px;}
                    .content{padding: 0 20px; font-size: 15px; margin-top: -25px;} .content>div{margin: 7px 0;}
                    .head_under{margin-top: -10px; text-align: right;}
                    td{ -webkit-box-sizing: border-box; -moz-box-sizing: border-box; box-sizing: border-box;}
                    .main_table table td, .table-tarif table td{border: 1px solid black;} .main_table table, .table-tarif table{border-collapse:collapse; width: 100%;}
                    .main_table table thead td{font-weight: bold; padding: 1px 5px; font-size: 14px; width: 50%; max-width: 50%;}
                    .main_table table tbody tr td:nth-child(odd){width: 22%; max-width: 22%; font-style: italic; padding: 5px; font-size: 15px;} 
                    .main_table table tbody tr td:nth-child(even){width: 28%; max-width: 28%; padding: 5px 3px; font-size: 14px;}
                    .content-text{text-align: justify; padding: 0 3px;}
                    .table-tarif table td{text-align: center; padding: 0 10px; font-size: 13px; min-width: 80px;;} .table-tarif table thead{font-weight: bold;}
                    .invoicing_period{padding: 0 20px;} .invoicing_period> div:first-child{font-weight: bold;} 
                    .p_choices{font-style: italic; display: flex; justify-content: space-between; margin-top: 3px; font-size: 15px;} .p_choices > div {text-decoration: line-through;} .chosen{text-decoration: none !important;}
                    .contract_info ul, .contract_info ul li{padding-left: 10px; text-align: justify;}
                    .signature_container {display:flex; flex-direction: column; justify-content: flex-end; font-size: 15px; padding: 150px 20px 0 20px;}
                    .signature div{border-top: 1px solid black; padding: 0 20px;} .signature{text-align: center; }
                    body{display: flex; flex-direction: row;}
                    .btn-download button{ margin-left: 150px; background: transparent; padding: 5px 10px; cursor: pointer; border: 2px solid #009fe3; border-radius: 10px; color: #666666; font-size: 25px; margin-top: 1cm;}
                    .btn-download button:focus, .btn-download button:active{border: 2px solid #009900; outline: 0;}
                    .orderNumber{position: absolute; top: 20px; right: 55px; font-size: 17px;}
		</STYLE>
	</head>
	<body>
		<div id="contract" class='space-between' style="position:relative; flex-direction: column; padding: 1cm; min-width: <?php echo $page_width ?>; width: <?php echo $page_width ?>; height: <?php echo $page_height ?>; min-height: <?php echo $page_height ?>">
                    <div class="orderNumber">
                        <i><b><?= $form_data['contract']->member->order_number ?></b></i>
                    </div>
                    <div>
                        <div class="head space-between">
                            <div class="logo"><img src="/media/images/unartel_logo.jpg"></div>
                            <div class="info">
                                <ul>
                                    <li>www.unartel.cz</li>
                                    <li>podora@unartel.cz</li>
                                    <li>tel.: 571 110 963, 774 720 196</li>
                                </ul>
                            </div>
			</div>
                        <div class="content">
                            <div class="head_under">
                                Dodatek ke smlouvě o poskytování telekomunikačních služeb
                            </div>
                            <div>
                                <h3 style="font-weight: normal;">Předmět dodatku: <strong>Doplnění Smlouvy o poskytování telekomunikačních služeb</strong></h3>
                            </div>
                            <div class="main_table">
                            <table>
                                    <thead>
                                        <tr>
                                            <td colspan="2">Poskytovatel</td>
                                            <td colspan="2">Účastník <div style="text-align: right; font-weight: normal; font-size: 12px; display: inline-table; width: 82.5%">* - povinný údaj</div></td>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td>Obchodní jméno</td>
                                            <td><b>UnArtel s.r.o.</b></td>
                                            <td>Obchodní jméno / jméno a příjmení *</td>
                                            <td><?= $form_data['contract']->member->organization_identifier == '' ?
                                                    $form_data['user']->name . ' ' . $form_data['user']->surname :
                                                    $form_data['contract']->member->name?></td>
                                        </tr>
                                        <tr>
                                            <td>Odpovědný zástupce</td>
                                            <td>Jaroslav Macejko, jednatel</td>
                                            <td>Odpovědný zástupce <br/>(u firmy)</td>
                                            <td><?= $form_data['contract']->member->organization_identifier != '' ?
                                                    $form_data['user']->name . ' ' . $form_data['user']->surname :
                                                    ''?></td>
                                        </tr>
                                        <tr>
                                            <td>Sídlo</td>
                                            <td>Dlouhá 300 <br/>763 21 Slavičín</td>
                                            <td>Sídlo / bydliště *</td>
                                            <td class='small-text'><?= ($form_data['domicile']->street->street != '' ?
                                                    $form_data['domicile']->street->street :
                                                    $form_data['domicile']->town->quarter) . ' ' .
                                                    $form_data['domicile']->street_number . ', ' .
                                                    $form_data['domicile']->town->town . ', ' . 
                                                    $form_data['domicile']->town->zip_code?></td>
                                        </tr>
                                        <tr>
                                            <td>IČO</td>
                                            <td>29284074</td>
                                            <td>Místo připojení *</td>
                                            <td class='small-text'><?= ($form_data['contract']->member->address_point->street->street != '' ?
                                                    $form_data['contract']->member->address_point->street->street :
                                                    $form_data['contract']->member->address_point->town->quarter) . ' ' .
                                                    $form_data['contract']->member->address_point->street_number . ', ' .
                                                    $form_data['contract']->member->address_point->town->town . ', ' . 
                                                    $form_data['contract']->member->address_point->town->zip_code?></td>
                                        </tr>
                                        <tr>
                                            <td>DIČ</td>
                                            <td>CZ29284074</td>
                                            <td>IČO / Datum narození *</td>
                                            <td><?= ($form_data['contract']->member->organization_identifier != '' ?
                                                    $form_data['contract']->member->organization_identifier :
                                                    date("d.m.Y", strtotime($form_data['user']->birthday)))?></td>
                                        </tr>
                                        <tr>
                                            <td>Bankovní spojení</td>
                                            <td>2100149880/2010</td>
                                            <td>DIČ / Rodné číslo</td>
                                            <td><?= $form_data['contract']->member->vat_organization_identifier != '' ?
                                                    $form_data['contract']->member->vat_organization_identifier :
                                                    $form_data['contract']->member->birth_certificate_number ?></td>
                                        </tr>
                                        <tr>
                                            <td>Telefon</td>
                                            <td>571 110 963</td>
                                            <td>Telefon *</td>
                                            <td>
                                                <?= $form_data['phones'] ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>E-mail</td>
                                            <td>info@unartel.cz</td>
                                            <td>E-mail *</td>
                                            <td class='small-text'>
                                                <?= $form_data['emails'] ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>Web</td>
                                            <td>www.unartel.cz</td>
                                            <td>Poznámka</td>
                                            <td class='small-text'>
												<?= $form_data['contract']->comment ?>
											</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <br/>
                            <div class="content-text">
                                Obě smluvní strany se dohodly na doplnění Smlouvy o poskytování telekomunikačních služeb č. <b><?= $form_data['contract']->number ?></b> uzavřené mezi
                                <b>Unartel s.r.o.</b> a <b><?= $form_data['counterparty'] ?></b> ze dne <b><?= date('d.m.Y', strtotime($form_data['create_date'])) ?></b> následovně:
                                <br/><br/>
                                <h3 style="text-align: center;">Článek I.</h3>
                                Cena za uvedené služby se upravuje na <b><?= $form_data['total'] ?> Kč</b> bez DPH měsíčně. Tato změna je platná od <b><?= date("d.m.Y", strtotime($form_data["valid_from"])) ?></b>.
                                <br/><br/>
                                <h3 style="text-align: center;">Článek II.</h3>
                                
                                <ol type="1">
                                    <li style="padding-left:10px;">
                                        Tento dodatek nabývá účinnosti dnem podpisu oprávněných smluvních stran a uzavírá se na dobu neurčitou.
                                    </li>
                                    <li style="padding-left:10px;">
                                        Tímto dodatkem se nahrazují všechny případné předchozí dodatky.
                                    </li>
                                </ol>
                            </div>
                            
                            <div style='padding-top: 50px;'>
                                Ve Slavičíně dne: ..........................................
                            </div>
                            <div class='signature_container'>
                                <div class="signature space-between">
                                    <div>
                                        Podpis účastníka <br/> (oprávněného zástupce + razítko)
                                    </div>
                                    <div>
                                        Podpis poskytovatele <br/> (oprávněného zástupce + razítko)
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div></div>
                </div>
                <div class="btn-download">
                    <button type="button" onclick="download()">Stáhnout smlouvu</button>
                </div>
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
            canvas.toDataURL('image/png')
            var doc = new jsPDF();
            doc.addImage(canvas, 0, 0, 211, 298);
            doc.save("Dodatek ke smlouve c.<?= $form_data['contract']->number ?>.pdf");
        });
    }   

</script>
