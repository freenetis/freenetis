<?php if (count($links)): ?>
    <div class="row links">
    <?php echo implode("<label> | </label>", $links) ?>
    </div>
<?php endif ?>

<br />

<div class="row">
    <div class="col" style="margin-right: 30px;">
        <div class="section-title"><?= __("Invoice detail") ?></div>
        <div class="customer-tab">
            <table class="extended">
                <tr>
                    <th><?php echo __('Invoice number') ?></th>
                    <td><?php echo $invoice->invoice_nr ?></td>
                </tr>
                <tr>
                    <th><?php echo __('Status') ?></th>
                    <td><?php echo callback::invoice_state_price($invoice, 'debt') ?></td>
                </tr>
                <tr>
                    <th><?php echo __('Not paid notifications') ?></th>
                    <td><?php echo $invoice->notification_count ?></td>
                </tr>
                <?php if ($invoice->order_id): ?>
                <tr>
                    <th><?php echo __('Order2') ?></th>
                    <td><?php echo html::anchor(url_lang::base().'orders/show/'.$invoice->order_id, $invoice->order->name) ?></td>
                </tr>
                <?php endif ?>
                <tr>
                    <th><?php echo __('Date of issue') ?></th>
                    <td><?php echo $invoice->date_inv ? date("d. m. Y", strtotime($invoice->date_inv)) : '' ?></td>
                </tr>
                <tr>
                    <th><?php echo __('Due date') ?></th>
                    <td><?php echo $invoice->date_due ? date("d. m. Y", strtotime($invoice->date_due)) : '' ?></td>
                </tr>
                <tr>
                    <th><?php echo __('Total payment') ?></th>
                    <td><?php echo money::format($rounded_price) . '&nbsp;' .
						__($invoice->currency) ?></td>
                </tr>
                <?php if($invoice->debt !== NULL) : ?>
                <tr>
                    <th><?php echo __('Remains to pay') ?></th>
                    <td><?php if($invoice->debt && $invoice->debt > 0) : ?>
                        <label style="color: red; font-weight: bold;"> <?php echo money::format($invoice->debt) . '&nbsp;' .
                        __($invoice->currency) ?>
                        <!-- <a style="margin-left: 5px;" href="<?= url::base() ?>/customers/pay_invoice/<?= $invoice->id ?>" title="Zaplatit online" class="action_field_icon" script="">
                            <?= html::image(array('src' => '/media/images/icons/grid_action/payment.png', 'width' => 14, 'height' => 14, 'alt' => __('Pay online'))) ?>
                        </a> -->
                        <?php else : ?>
                        </label>
                            <label style="color: green"><?= "0,00&nbsp;" . __($invoice->currency) ?></label>
                        <?php endif ?>
                    </td>
                </tr>
                <?php endif ?>
            </table>
        </div>
    </div>
    <?php if($invoice->payment_method == Invoice_Model::PM_TRANSFER ||
            $invoice->payment_method == Invoice_Model::PM_POSTAL_ORDER) { ?>
    <div class="col">
        <div class="section-title"><?= __("Payment info") ?></div>
        <div class="customer-tab">
            <table class="extended">   
                
                <tr class="invoice_payment_info">
                    <th><?php echo __('Account number') ?></th>
                    <td><?php echo $invoice->account_nr ?></td>
                </tr>
                <tr class="invoice_payment_info">
                    <th><?php echo __('Variable symbol') ?></th>
                    <td><?php echo !empty($invoice->var_sym) ? $invoice->var_sym : '' ?></td>
                </tr>
                <tr class="invoice_payment_info">
                    <th><?php echo __('Specific symbol') ?></th>
                    <td><?php echo !empty($invoice->spec_sym) ? $invoice->spec_sym : '' ?></td>
                </tr>
                <tr class="invoice_payment_info">
                    <th><?php echo __('Constant symbol') ?></th>
                    <td><?php echo !empty($invoice->con_sym) ? str_pad($invoice->con_sym, 4, '0', STR_PAD_LEFT) : '' ?></td>
                </tr>
                <tr class="invoice_payment_info">
                    <th><?php echo __('SWIFT') ?></th>
                    <td><?php echo $invoice->swift ?></td>
                </tr>
                <tr class="invoice_payment_info">
                    <th><?php echo __('IBAN') ?></th>
                    <td><?php echo $invoice->iban ?></td>
                </tr>
                <?php if($invoice->debt === NULL || $invoice->debt > 0) : ?>
                <tr class="invoice_payment_info">
                    <th><?php echo __('QR payment') ?></th>
                    <td><div id="qrcode"></div></td>
                </tr>
                <?php endif ?>
            </table>
        </div>
    </div>
    <?php } ?>
</div>
<br/></br>

<div class="section-title"><?= __("Invoice items") ?></div>
<div class="customer-tab">
    <?php echo $grid ?>
</div>

<script type="text/javascript">
makeQRPaymentCode(
    "qrcode", 
    '<?= $invoice->iban ?>', 
    '<?= $invoice->swift ?>', 
    '<?= $invoice->debt === NULL ? $rounded_price : $invoice->debt ?>', 
    '<?= $invoice->currency ?>',
    '<?= $invoice->var_sym ?>',
    '<?= !empty($invoice->con_sym) ? str_pad($invoice->con_sym, 4, '0', STR_PAD_LEFT) : '' ?>',
    '<?= $invoice->spec_sym ?>');
</script>


