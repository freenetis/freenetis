<style>
    
</style>

<div class="bullet-point">
    <strong>Instalační poplatek</strong> (uvedená cena je bez DPH):
</div>
<div class="level-2">
    <table>
        <tr>
            <td><span><input name="install_price" type="checkbox" checked/> <label>0 Kč</label> </span> <span style="margin-right: 10px;"></span> </td>
            <td><span><input name="install_price" type="checkbox"/> <label>5.000 Kč</label> </span> <span style="margin-right: 10px;"></span> </td>
            <td><span><input name="install_price" type="checkbox"/> <label>7.000 Kč</label> </span> <span style="margin-right: 10px;"></span> </td>
            <td><span><input name="install_price" type="checkbox"/> <label>12.000 Kč</label> </span> <span style="margin-right: 10px;"></span> </td>
            <td><div style="display: flex; justify-content: flex-start; align-items: center;"><input name="install_price" id="install_price_custom" required type="checkbox"/><input disabled id="install_price_custom_value" style=" text-align:right; width: 50px; height: 1em;" type="text"> <label>&nbsp;Kč</label> <span style="margin-right: 10px;"></span> </div> </td>
            <td><span><input type="checkbox" checked /> <label>100% sleva na poplatek</label> </span> </td>
        </tr>
    </table>
</div>
<script>
    $('input[name="install_price"]').on('change', function()
    {
        $('input[name="install_price"]').not(this).prop('checked', false);
        $('#install_price_custom_value').val('');
        $('#install_price_custom_value').prop('disabled', true);
    });

    $('#install_price_custom').on('change', function()
    {
        if($(this).prop('checked'))
        {
            $('#install_price_custom_value').prop('disabled', false);
        }
        else
        {
            $('#install_price_custom_value').prop('disabled', true);
        }
    });
</script>
<div class="bullet-point">
    <div><strong>Poskytoval pro provoz služby</strong> poskytuje zákazníkovi koncové zařízení formou:  <span style="margin-right:10px;"><input type="checkbox"/> <label>nájmu</label> </span> <span><input type="checkbox"/> <label>bezúplatné zápůjčky</label> </span></div>
    <div style="display: flex; flex-direction: row; justify-content: flex-start; margin-top: 5px; align-items: center;">
        Měsíční platba za nájem zařízení &nbsp;
        <input style="width:50px; text-align: right;" type="text" value="" >&nbsp;Kč bez DPH, &nbsp;
        <input style="width:50px; text-align: right;" type="text" value="" >&nbsp;Kč včetně DPH. 
    </div>
</div>