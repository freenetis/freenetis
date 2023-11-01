<style>
    .logo img{width: 5cm; height: auto;} .logo{margin-left: -25px; margin-bottom:5px;}
</style>

<?php if($contract_type == Contract_Model::TYPE_CONTRACT): ?>
    <div class="logo"><img src="/media/images/unartel_logo.jpg"/></div>
<?php else : ?>
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <div class="logo"><img src="/media/images/unartel_logo.jpg"/></div>
        <label style="font-size:30px; color: #888; font-weight: bold;">DODATEK</label>
    </div>
<?php endif ?>