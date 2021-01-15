<div class="section-title"><?= __('Active services') ?></div>
<div class="customer-tab">
    <?= $fees ?>
</div>
<br/>
<br/>
<?php if(isset($offers) && count($offers)) : ?>
<div class="section-title"><?= __('Offer of services for you') ?></div>
<div class="service-grid">
    <?php foreach($offers as $o) :?>
        <div class='customer-tab' style="margin: 0 30px 30px 0; height:auto;">
		    <?= callback::service_grid_item($o, null) ?>
	    </div>
    <?php endforeach ?>
</div>
<?php endif?>

