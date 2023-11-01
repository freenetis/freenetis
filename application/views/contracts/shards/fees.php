<table>
    <tr>
        <td rowspan="3" style="vertical-align:top;"> <div class="level-2 bullet-point-2">Tarif:  </div></td>
        <td>
            <span><input name="tariff" type="checkbox"/> <label>WIFI M</label> </span> 
        </td>
        <td>
            <span><input name="tariff" type="checkbox"/> <label>WIFI L</label> </span> 
        </td>
        <td>
            <span><input name="tariff" type="checkbox"/> <label>WIFI XL</label> </span> 
        </td>
        <td colspan="">
            <span><input name="tariff" type="checkbox"/> <label>WIFI XXL</label> </span>
        </td>
    </tr>
    <tr>
        <td>
            <span><input name="tariff" type="checkbox"/> <label>OPTIKA M</label> </span> 
        </td>   
        <td>
            <span><input name="tariff" type="checkbox"/> <label>OPTIKA L</label> </span> 
            </td>   
        <td>
            <span><input name="tariff" type="checkbox"/> <label>OPTIKA XL</label> </span> 
            </td>   
        <td>
            <span><input name="tariff" type="checkbox"/> <label>OPTIKA XXL</label> </span>
            &nbsp;
        </td>  
        <td style="border-left: 1px solid black; padding-left: 3px;">
            &nbsp;
            <label><b>Typ:</b></label>
            <span><input name="tariff_opt_type" type="checkbox"/> <label>FTTBuild</label> </span>
        </td>   
        <td colspan="">
            <span><input name="tariff_opt_type" type="checkbox"/> <label>FTTHome</label> </span> 
        </td>
    </tr>
    <tr>
        <td>
            <span><input name="tariff" type="checkbox"/> <label>INDIVIDUAL</label> </span>
            </td>   
        <td>
            <span><input id="public_ip" type="checkbox"/> <label>VEŘEJNÁ IP:</label> </span>
        </td>
        <td colspan="3">
            <input id="public_ip_text" disabled type="text">
        </td>
    </tr>
</table>
    
<script>
    $('#public_ip').on('change', function() {
        if($(this).prop('checked'))
        {
            $('#public_ip_text').prop('disabled', false);
        }
        else
        {
            $('#public_ip_text').prop('disabled', true);
        }
    });
</script>