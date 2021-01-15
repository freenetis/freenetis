<?php if (isset($links) && count($links)): ?>
    <div class="row links">
    <?php echo implode("<label> | </label>", $links) ?>
    </div>
<?php endif ?>

<br />
<div class="section-title"><?= __("Documents for you to download") ?></div>
<div class="customer-tab">
    <?= $grid ?>
</div>