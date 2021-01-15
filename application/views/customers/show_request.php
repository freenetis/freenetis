<?= isset($links) ? implode(' | ', $links) : '' ?>

<div class="col" style="margin-right: 30px;">
    <div class="section-title"><?= __('Request detail')?></div>
    <div class="customer-tab">
        <table class="extended" style="float:left; width:360px;">
            <tr>
                <th colspan="2"><?php echo  __('Basic information') ?></th>
            </tr>
            <tr>
                <th><?php echo __('Request number')?></th>
                <td><?php echo $request->id ?></td>
            </tr>
            <tr>
                <th><?php echo __('Customer name')?></th>
                <td><?php echo $request->customer->name ?></td>
            </tr>
            <tr>
                <th><?php echo __('Request type')?></th>
                <td><?php echo $request->enum_type->value ?></td>
            </tr>
            <tr>
                <th><?php echo __('Text')?></th>
                <td><?php echo $request->text ?></td>
            </tr>
            <tr>
                <th><?php echo __('State')?></th>
                <td><?php echo callback::customer_request_state($request, 'state') ?></td>
            </tr>
            <tr>
                <th><?php echo __('Created at')?></th>
                <td><?php echo date('H:i d. m. Y', strtotime($request->create_date)) ?></td>
            </tr>
        </table>
    </div>
</div>
<br class="clear" /><br />
<div>
    <div class="section-title"><?= __('History of comunication')?></div>
    <div class="customer-tab">
        <?= $chat ?>
    </div>
</div>

</br>