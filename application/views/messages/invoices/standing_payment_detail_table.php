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
            <th><?= __("Account number") ?></th>
            <th><?= __("Variable symbol") ?></th>
            <th><?= __("Amount") ?></th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><span style="white-space: nowrap;"><?= isset($account_nr) ? $account_nr : "" ?></span></td>
            <td><?= isset($variable_symbol) ? $variable_symbol : "" ?></td>
            <td><?= isset($invoiced_price) ? $invoiced_price . "&nbsp;" . __("CZK") : "" ?></td>
        </tr>
    </tbody>
</table>