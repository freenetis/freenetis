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
    <div id="printable">
        <div id="contract" class='space-between' style="position:relative; flex-direction: column; padding: 0.5cm 1cm 0.5cm 1cm; min-width: <?php echo $page_width ?>; width: <?php echo $page_width ?>; height: <?php echo $page_height ?>; min-height: <?php echo $page_height ?>">
            <!-- <form method="post" id="main_form"> -->
            <div>
                <?= Contract_Model::get_contract_shard(Contract_Model::TEMPLATE_SHARD_LOGO, [], Contract_Model::TYPE_CONTRACT) ?>
                <div class="head_under">
                        <div> Ukončení smlouvy o poskytování služeb elektronických komunikací </div><div> Č.  <?= isset($form_data['contract']) ?  ( $form_data['contract']->contract_id ? $form_data['contract']->contract->number : $form_data['contract']->number) : '<input class="large" style="text-align:right; border: none; width: 120px;" type="text">'?> 
                        <input hidden id="member_id" value="<?= isset($form_data['contract']) ?  $form_data['contract']->member_id : '' ?>"></div>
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
                        Ke dni <strong><?= isset($form_data['contract']) ? date("d.m.Y", strtotime($form_data['contract']->end_date)) : '<input style="border: none; width: 1.8cm;" type="text">' ?> se ukončuje dohodou</strong> tato Smlouva o poskytování služeb elektronických komunikací (dále jen "<strong>Smlouva</strong>") 
                        se společností UnArtel s.r.o., Dlouhá 300, 763 21, Slavičín, IČ: 29284074, DIČ: CZ29284074, tel: 571 110 963,
                        e-mail: info@unartel.cz, zapsaná u KS v Brně pod sp. zn. C&nbsp;70903 (dále jen "<strong>Poskytovatel</strong>"). 
                    </div>
                </div>
            </div>
            <div>
                <div style="width:100%; padding-bottom: 140px; display: flex; flex-direction: row;">
                    <div style="width: 15%;">Podepsáno ve/v:</div>
                    <div style="border-bottom: 1px dashed black; width: 55%;"></div>
                    <div style="width: 5%; padding: 0 5px; text-align: center;">dne</div>
                    <div style="border-bottom: 1px dashed black; width: 25%;"></div>
                </div>
                <div class="space-between" style="padding-bottom: 50px;">
                    <div>
                        <div style="border-bottom: 1px dashed black; width: 7cm; margin-bottom: 10px;"></div>
                        <div style="text-align: center;">Podpis Zákazníka <br/> (oprávněného zástupce + razítko)</div>
                    </div>
                    <div>
                    <div style="border-bottom: 1px dashed black; width: 7cm; margin-bottom: 10px;"></div>
                        <div style="text-align: center;">Podpis Poskytovatele <br/> (oprávněného zástupce + razítko)</div>
                    </div>
                </div>
                <?= Contract_Model::get_contract_shard(Contract_Model::TEMPLATE_SHARD_FOOTER, ['page' => 1]) ?>
            </div>
        </div>
        <div style="margin-top: 2.5cm">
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
            doc.save("Ukonceni smlouvy uzivatele c." + member_id + ".pdf");
        });
    }   

</script>
