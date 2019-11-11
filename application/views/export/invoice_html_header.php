<!doctype html>
<html>
        <head>
            <style>
                
            </style>
        </head>
        <body>
            <div style="padding-top: 4px;">
                    <table >
                        <tr style="border: 1px solid black;">
                            <td class="dname" style="width:20%; text-align:left; padding-bottom:5px; padding-left: 25px;"><?php echo __('Delivery name') ?></td>
                            <td class="quan" style="width:11%; padding-bottom:5px; padding-left: 17px;"><?php echo __('Quantity') ?></td>
                            <td class="unitp" style="width:10%; padding-bottom:5px; padding-left: 7px; "><?php echo __('Unit price') ?></td>
                            <td class="disc" style="width:7%; padding-bottom:5px"><?php echo __('Discount') ?></td>
                            <td class="price" style="padding-bottom:5px; padding-left: 55px;"><?php echo __('Price') ?></td>
                            <td class="vatp" style="padding-bottom:5px">%<?php echo __('VAT') ?></td>
                            <td class="vat" style="padding-bottom:5px; padding-left: 55px;" ><?php echo __('VAT') ?></td>
                            <td class="total" style="width:15%; padding-bottom:5px; padding-left: 35px;"><?php echo __($invoice->currency) ?> <?php echo __('Total') ?></td>
                        </tr>
                    </table>
                </div>
        </body>
</html>
