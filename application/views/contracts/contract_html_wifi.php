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
                    .signature_container {display:flex; flex-direction: column; justify-content: flex-end; font-size: 15px; padding: 0 20px;}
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
                                Smlouva o poskytování telekomunikačních služeb <b>č. <?=$form_data['contract']->number?></b>
                                <input hidden id="member_id" value="<?= $form_data['contract']->member_id ?>">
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
                            <div class="content-text">
                                Předmětem této smlouvy je závazek poskytovatele poskytovat účastníkovi telekomunikační služby popsané v&nbsp;následující specifikaci za&nbsp;podmínek 
                                popsaných ve Všeobecných obchodních podmínkách společnosti UnArtel s.r.o. a závazek účastníka za&nbsp;tyto služby platit v&nbsp;této smlouvě uvedenou cenu.
                            </div>
                            <div class="table-tarif">
                                <table>
                                    <thead>
                                        <tr>
                                            <td>Tarif</td>
                                            <td>Min. rychlost down./upload</td>
                                            <td>Běžná rychlost down./upload</td>
                                            <td>Max. rychlost down./upload</td>
                                            <td>Měsíční paušál (bez DPH)</td>
                                            <td>Měsíční paušál (včetně 21% DPH)</td>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><?= rtrim($form_data['fee']->tarif, '- přechod') ?></td>
                                            <td><?php echo network::speed_int($form_data['fee_speeds']['min_down']) . "bps" . "/" . network::speed_int($form_data['fee_speeds']['min_up']) . "bps"; ?></td>
											<td><?php echo network::speed_int($form_data['fee_speeds']['normal_down']) . "bps" . "/" . network::speed_int($form_data['fee_speeds']['normal_up']) . "bps"; ?></td>
											<td><?php echo network::speed_int($form_data['fee_speeds']['max_down']) . "bps" . "/" . network::speed_int($form_data['fee_speeds']['max_up']) . "bps"; ?></td>
                                            <td><?= $form_data['fee']->amount ?>,- Kč</td>
                                            <td><?= ceil($form_data['fee']->amount * 1.21) ?>,- Kč</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="space-between" style="padding: 0 20px;">
                                <div style="margin-bottom: 5px;"><?= $form_data['fee']->duration ? 'Smlouva se uzavírá na dobu určitou - doba trvání smlouvy je <b>' . $form_data['fee']->duration . ' měsíců.</b>'
                                        : 'Smlouva se uzavírá na dobu neurčitou.' ?></div>
                                <div style="text-align: right;">Smlouva začíná běžet od <b><?= date('d.m.Y', strtotime($form_data['fee']->start_date)) ?></b></div>
                            </div>
                            <div class="invoicing_period">
                                <div>Fakturační období je nastaveno na: </div>
                                <div class="p_choices">
                                    <div class="<?= $form_data['fee']->invoicing_period == 1 ? 'chosen' : ''?>">a) kalendářní měsíc</div>
                                    <div class="<?= $form_data['fee']->invoicing_period == 3 ? 'chosen' : ''?>">b) kalendářní čtvrtletí</div>
                                    <div class="<?= $form_data['fee']->invoicing_period == 6 ? 'chosen' : ''?>">c) kalendářní pololetí</div>
                                    <div class="<?= $form_data['fee']->invoicing_period == 12 ? 'chosen' : ''?>">d) kalendářní rok</div>
                                </div>
                            </div>
                            <div class="contract_info">
                                <ul>
                                    <li>Faktura/daňový doklad bude vystaven se zdanitelným plněním během prvního měsíce fakturačního období.</li>
                                    <li>Účastník prohlašuje a svým podpisem uvedeným níže potvrzuje, že se&nbsp;před podpisem smlouvy seznámil se&nbsp;všeobecnými obchodními podmínkami UnArtel s.r.o. pro provoz v&nbsp;internetové síti a ceníkem služeb, a že s&nbsp;nimi v&nbsp;plném rozsahu souhlasí a tyto se&nbsp;zavazuje dodržovat a plnit.</li>
                                    <li>Účastník se zavazuje poskytnout svoje <b>telefonní číslo</b> a <b>emailovou adresu</b> pro&nbsp;komunikaci a zasílání platebních výzev a daňových dokladů.</li>
                                    <li>Oba účastníci této smlouvy po jejím přečtení shodně prohlašují, že souhlasí s jejím obsahem, že tato smlouva byla sepsána na základě pravdivých údajů, jejich pravé a svobodné vůle, za jejich plného vědomí a nebyla ujednána v tísni ani za jinak jednostranně nevýhodných podmínek.</li>
                                    <li>Zařízení pro bezdrátový příjem zůstává v majetku <b>účastníka</b>, ale v případě nutnosti bude <b>bezplatně</b> vyměněno za nové zařízení.
                                    Od této doby se dodatkem určí závázek na 24 měsíců.</li>
                                    <li>Od nahlášení závady (nefunkčnost internetu) má poskytovatel povinnost nápravy <b>max. do 2 pracovních dní</b>.</li>
                                    <li>Smlouva se vyhotovuje ve 2 výtiscích, z nichž po jednom obdrží každá ze smluvních stran.</li>
                                    <li>Záležitosti neupravené touto smlouvou se řídí všeobecnými podmínkami společnosti UnArtel s.r.o. pro provoz v&nbsp;internetové síti.</li>
                                </ul>
                            </div>
                            <div style='padding-top: 10px;'>
                                Ve Slavičíně dne: ..........................................
                            </div>
                        </div>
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
            var member_id = document.getElementById("member_id").value;
            canvas.toDataURL('image/png')
            var doc = new jsPDF();
            doc.addImage(canvas, 0, 0, 211, 298);
            doc.save("Smlouva c." + member_id + ".pdf");
        });
    }   

</script>
