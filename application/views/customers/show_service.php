<!-- <div class="section-title">Aktivní služby</div> -->


<form method='post' action='<?= url::base() ?>/cs/customers/order_service/<?= $service->id ?>' id="">
<div class='customer-tab'>
    <table class='customer-table' style='width: 750px;'>
        <tbody>
            <tr>
                <th colspan="2"><?= __('Basic info') ?></th>
            </tr>
            <tr>
                <td><?= __('Service name') ?></td>
                <td><?= $service->name ?></td>
            </tr>
            <tr>
                <td><?= __('Description') ?></td>
                <td><?= $service->description ?></td>
            </tr>
                <th colspan="2"><?= __('Price') ?></th>
            </tr>
            <?php if($service->benefit_duration && $service->benefit_amount) : ?>
            <tr>
                <td><?= __('Common price')?></td>
                <td><?=  callback::price($service, 'amount') ?>*</td>
            </tr>
            <tr>
                <td><?= __('Benefit price') . " " . help::hint('customer_service_benefit_amount') ?></td>
                <td><?= callback::price($service, 'benefit_amount') ?>*</td>
            </tr>
            <tr>
                <td><?= __('Benefit duration')?></td>
                <td><?= callback::month_count($service, 'benefit_duration') ?></td>
            </tr>
            <?php else : ?>
            <tr>
                <td><?= __('Price') ?></td>
                <td><?= callback::price($service, 'amount') ?></td>
            </tr>
            <?php endif ?>
            <tr>
                <td><?= __('Activation date') ?></td>
                <td><?= $service->get_enum_invoicing_start_type($service->invoicing_start) ?></td>
            </tr>
            <tr>
                <td><?= __('Invoicing period') ?></td>
                <td>
                    <select name="invoicing_period" required>
                        <?php foreach($invoicing_periods as $val => $period): ?>
                            <option value="<?= $val?>"><?= ucfirst($period) ?></option>
                        <?php endforeach ?>
                    </select> 
                </td>
            </tr>
        </tbody>
    </table>
    <ul class="service-detail">
        <?php if($service->benefit_amount && $service->benefit_duration): ?>
            <li><?= $service->benefit_duration == 1 ? 'První měsíc' : ($service->benefit_duration < 5 ? "První $service->benefit_duration měsíce" : "Prvních $service->benefit_duration měsíců") ?> 
            bude účtována částka <strong><?= $service->benefit_amount ?> Kč</strong>, poté bude účtována běžná částka ve výši <strong><?= $service->amount ?> Kč</strong> za kalendářní měsíc.</li>
        <?php endif ?>
        <?php if($service->free_storno) : ?>
            <li>Během první<?= $service->free_storno == 1 ? 'ho měsíce' : "ch $service->free_storno měsíců" ?> lze službu vyzkoušet a případně <strong>bezplatně</strong> zrušit.</li>
        <?php endif ?>
        <?php if($service->active_until) : ?>
            <li>Službu je možné aktivovat kdykoliv do <strong><?= date("d. m. Y", strtotime($service->active_until)) ?></strong>.</li>
        <?php endif ?>
        <?php if($service->minimum_duration) : ?>
            <?php if($service->maximum_duration && $service->minimum_duration < $service->maximum_duration) : ?>
                <?php if($service->maximum_duration == $service->minimum_duration) : ?>
                    <li>Služba bude aktivní po dobu <?= $service->maximum_duration == 1 ? 'jednoho měsíce': "$service->maximum_duration měsíců"?> od aktivace.</li>
                <?php elseif($service->maximum_duration > $service->minimum_duration) : ?>
                    <li>Službu je možné využívat maximálně po dobu <strong><?= $service->maximum_duration == 1 ? 'jednoho měsíce': "$service->maximum_duration měsíců"?></strong> od aktivace.</li>
                <?php endif ?>
            <?php else: ?>
                <li>Službu je nutné mít aktivní <strong>alespoň</strong> <?= $service->minimum_duration == 1 ? 'jeden měsíc': "$service->minimum_duration měsíců"?> od data aktivace. 
                    Po uplynutí této doby je možné balíček kdykoliv <strong>bezplatně</strong> zrušit.</li>
            <?php endif ?>
        <?php else: ?>
            <li>Balíček je možné kdykoliv <strong>bezplatně</strong> zrušit.</li>
        <?php endif ?>
    </ul>

    * Veškeré ceny jsou uvedeny bez DPH.

    <button type="submit">Závazně objednat</button>
</div>
</form>