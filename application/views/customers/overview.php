<?php if(isset($def_password) && $def_password) : ?>
    <div class="customer-tab banner">
            Zdá se, že stále používáte automaticky generované heslo z našeho systému. Pro jeho změnu navštivte <a href="settings">nastavení</a>.
    </div>
<?php endif ?>

<div class="section-title">Poslední vyúčtování</div>
<div class="customer-tab">
    <?= $invoices ?>
</div>
<br/>
<br/>
<div class="section-title">Aktivní služby</div>
<div class="customer-tab">
    <?= $fees ?>
</div>