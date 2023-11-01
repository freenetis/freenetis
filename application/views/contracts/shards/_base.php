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

<body>
<div id="printable">
    <div id="ctnt" class='space-between' style="position:relative; flex-direction: column; padding: 0.5cm 1cm 0.5cm 1cm; min-width: <?php echo $page_width ?>; width: <?php echo $page_width ?>; height: <?php echo $page_height ?>; min-height: <?php echo $page_height ?>">
        <div>
            <?= Contract_Model::get_contract_shard(Contract_Model::TEMPLATE_SHARD_LOGO,[], Contract_Model::TYPE_CONTRACT) ?>
            <?= $content ?>
        </div>
        <?= Contract_Model::get_contract_shard(Contract_Model::TEMPLATE_SHARD_FOOTER) ?>
    </div>
</div>
<div class="btn-download">
    <button type="submit" class="download" onclick="download()">Stáhnout smlouvu</button>
</div>
</body>

<script>    
    
    function download()
    {
        window.scrollTo(0, 0);
        var scale = 'scale(1)';
        document.body.style.webkitTransform =  scale;    // Chrome, Opera, Safari
        document.body.style.msTransform =   scale;       // IE 9
        document.body.style.transform = scale; 
        
        html2canvas(document.querySelector("#ctnt"), {scale: 4}).then(async canvas => {
            canvas.toDataURL('image/png')
            var doc = new jsPDF();
            doc.addImage(canvas, 0, 0, 211, 298);
            doc.save("<?= $name ?>.pdf");
        });
    }   

</script>