<head>
<style>.sh_payment_detail {border-collapse: collapse !important;width: 100% !important;font-size: 0.9rem !important;}
    .sh_payment_detail th, .sh_payment_detail td {padding: 3px 5px 1px !important;font-weight: 400 !important;text-align: left !important;border: 1px solid #a19191 !important;cursor: default !important;}
    .sh_payment_detail td {text-align: right !important;}
    .sh_payment_detail th {background-color: #d7dde5 !important;font-weight: bold !important;}
</style>
</head>
<table class="sh_payment_detail">
    <thead>
        <tr>
            <th><?= __("Variable symbol") ?></th>
            <th><?=__("Due date")?></th>
            <th><?= __("Invoiced price") ?></th>
            <?php if($debt !== NULL) : ?>
            <th><?=__("Remains to pay")?></th>
            <?php endif ?>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><?= isset($variable_symbol) ? $variable_symbol : "" ?></td>
            <td style="<?= isset($due_date) && $due_date && strtotime($due_date) < time() ? "color: red !important;" : "" ?>">
                <?= isset($due_date) && $due_date ? date("d.m.Y", strtotime($due_date)) : "" ?>
            </td>
            <td><?= isset($invoiced_price) ? $invoiced_price . "&nbsp;" . __("CZK") : "" ?></td>
            <?php if($debt !== NULL) : ?>
            <td style="font-weight: bold !important;"><?= isset($debt) ? $debt . "&nbsp;" . __("CZK") : "" ?></td>
            <?php endif ?>
        </tr>
    </tbody>
</table>