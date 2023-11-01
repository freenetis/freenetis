<!doctype html>
<html>
	<head>
		<title><?php echo __('Contract') ?></title>
                
                <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/1.5.3/jspdf.debug.js" integrity="sha384-NaWTHo/8YCBYJ59830LTz/P4aQZK1sS0SneOgAvhsIl3zBu8r9RevNg5lHCHAuQ/" crossorigin="anonymous"></script>
                <script src="/media/js/html2canvas.js"></script>
                <meta name=”viewport” content=”width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no” />
                
		<STYLE type="text/css">
                    *{font-family:"Calibri", sans-serif; font-size: 15px;}
                    .head{ width: 100%;}
                    .space-between{display:flex; justify-content: space-between;}
                    .logo img{width: 5cm; height: auto;} .logo{margin-left: -10px;}
                    .info, .info ul{list-style: none; text-align: right; font-size: 15px;  padding-right: 10px;}
                    .content{padding: 0 20px; font-size: 15px; margin-top: -25px;} .content>div{margin: 7px 0;}
                    .head_under{margin: -10px 20px 0 20px; display: flex; justify-content: space-between;}
                    .head_under div {text-align: left; font-weight: bold; font-size: 16px !important; text-transform: uppercase;}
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
                    input[type="text"], textarea{
                        border: none;
                        outline: none;
                        padding: 0;
                        border-bottom: 1px dashed black; /* You can adjust the color and thickness of the outline */
                    }
		</STYLE>
	</head>
	<body>
		<div id="contract" class='space-between' style="position:relative; flex-direction: column; padding: 1cm; min-width: <?php echo $page_width ?>; width: <?php echo $page_width ?>; height: <?php echo $page_height ?>; min-height: <?php echo $page_height ?>">
                    <div class="orderNumber">
                        <i><b><?= isset($form_data['contract']) ? $form_data['contract']->member->order_number : "" ?></b></i>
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
                            <div> Dodatek ke smlouvě o poskytování služeb elektronických komunikací </div><div> Č.  <?= isset($form_data['contract']) ? $form_data['contract']->number : '<input style="text-align:right; border: none; width: 120px;" type="text">'?></div> 
                        </div>
                            <div>
                                <h3 style="font-weight: normal;">Předmět dodatku: <strong>Změna údajů na smlouvě o poskytování služeb</strong></h3>
                            </div>
                            <div class="main_table">
                                <table>
                                    <thead>
                                        <tr>
                                            <td colspan="2">Původní údaje</td>
                                            <td colspan="2">Nové údaje</td>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td>Obchodní jméno / jméno a příjmení</td>
                                            <td><?=isset($form_data['changes']) ? $form_data['changes']['name']->previous_state : ""?></td>
                                            <td>Obchodní jméno / jméno a příjmení</td>
                                            <td><?= isset($form_data['changes']) ? $form_data['changes']['name']->current_state : ""?></td>
                                        </tr>
                                        <tr>
                                            <td>Sídlo / bydliště</td>
                                            <td class='small-text'><?= isset($form_data['changes']) ? $form_data['changes']['address_point_domicile_id']->previous_state : ""?></td>
                                            <td>Sídlo / bydliště</td>
                                            <td class='small-text'><?= isset($form_data['changes']) ? $form_data['changes']['address_point_domicile_id']->current_state : ""?></td>
                                        </tr>
                                        <tr>
                                            <td>Místo připojení</td>
                                            <td class='small-text'><?= isset($form_data['changes']) ? $form_data['changes']['address_point_id']->previous_state : ""?></td>
                                            <td>Místo připojení</td>
                                            <td class='small-text'><?= isset($form_data['changes']) ? $form_data['changes']['address_point_id']->current_state : ""?></td>
                                        </tr>
                                        <?php if(!isset($form_data['changes']) || $form_data['changes']['organization_identifier']->previous_state || $form_data['changes']['organization_identifier']->current_state) : ?>
                                            <tr>
                                                <td>IČO</td>
                                                <td><?=isset($form_data['changes']) ? $form_data['changes']['organization_identifier']->previous_state : ""?></td>
                                                <td>IČO</td>
                                                <td><?=isset($form_data['changes']) ? $form_data['changes']['organization_identifier']->current_state : ""?></td>
                                            </tr>
                                        <?php endif ?>
                                        <?php if(!isset($form_data['changes']) || $form_data['changes']['vat_organization_identifier']->previous_state || $form_data['changes']['vat_organization_identifier']->current_state) : ?>
                                            <tr>
                                                <td>DIČ</td>
                                                <td><?=isset($form_data['changes']) ? $form_data['changes']['vat_organization_identifier']->previous_state : ""?></td>
                                                <td>DIČ</td>
                                                <td><?=isset($form_data['changes']) ? $form_data['changes']['vat_organization_identifier']->current_state : ""?></td>
                                            </tr>
                                        <?php endif ?>
                                        <?php if(!isset($form_data['changes']) || $form_data['changes']['birth_certificate_number']->previous_state || $form_data['changes']['birth_certificate_number']->current_state) : ?>
                                            <tr>
                                                <td>Rodné číslo</td>
                                                <td><?=isset($form_data['changes']) ? $form_data['changes']['birth_certificate_number']->previous_state : ""?></td>
                                                <td>Rodné číslo</td>
                                                <td><?=isset($form_data['changes']) ? $form_data['changes']['birth_certificate_number']->current_state : ""?></td>
                                            </tr>
                                        <?php endif ?>
                                        <tr>
                                            <td>Telefon</td>
                                            <td><?=isset($form_data['changes']) ? $form_data['changes']['phone']->previous_state : ""?></td>
                                            <td>Telefon</td>
                                            <td>
                                            <?=isset($form_data['changes']) ? $form_data['changes']['phone']->current_state : ""?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>E-mail</td>
                                            <td><?=isset($form_data['changes']) ? $form_data['changes']['email']->previous_state : ""?></td>
                                            <td>E-mail</td>
                                            <td class='small-text'>
                                            <?=isset($form_data['changes']) ? $form_data['changes']['email']->current_state : ""?>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="content-text">
                                Předmětem tohoto dodatku je změna osobních údajů na smlouvě o poskytování telekomunikačních služeb. Ostatní náležitosti uvedené ve smlouvě zůstavají beze změny.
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
        window.scrollTo(0, 0);
        var scale = 'scale(1)';
        document.body.style.webkitTransform =  scale;    // Chrome, Opera, Safari
        document.body.style.msTransform =   scale;       // IE 9
        document.body.style.transform = scale; 
        
        html2canvas(document.querySelector("#contract"), {scale: 4}).then(canvas => {
            canvas.toDataURL('image/png')
            var doc = new jsPDF();
            doc.addImage(canvas, 0, 0, 211, 298);
            doc.save("Dodatek ke smlouve c.<?=isset($form_data['contract']) ?  $form_data['contract']->number : "" ?>.pdf");
        });
    }   

</script>
