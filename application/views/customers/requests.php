<div class="section-title"><?=__("Your requests")?></div>
<?php if (isset($links)): ?>
    <span class="customer-links"><?php echo implode(' | ', $links) ?></span>
<?php endif ?>
<div class="customer-tab">
    <?= $requests ?>
</div>