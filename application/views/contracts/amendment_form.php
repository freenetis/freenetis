<html lang="cs-CZ">
    <head>
        <meta charset="utf-8"/>
        <title>Unartel s.r.o</title>
        <link rel="stylesheet" href="/media/css/applicant_form.css" type="text/css">
        
        <script src="/media/js/jquery.min.js"></script>
    </head>
    
    <body>
        <div class="header">
            <div class="logo">
                <img src="/media/images/unartel_logo.jpg">
            </div>
            <div class="title">
                Dodatek ke smlouvě
            </div>
        </div>

        
        <div class="main">  
            <div class="form">
                <?php if(isset($form_data['error'])): ?>
                <div class="info_baner danger">
                    <?=$form_data['error']?>
                </div>
                <?php elseif(isset($form_data['success'])) : ?>
                <div class="info_baner success">
                    <?=$form_data['success']?>
                </div>
                <?php endif ?>
                <div class="form-section">
                    <div class="section-name">
                        <div>Informace k dodatku ke smlouvě</div>
                    </div>
                    <div class="info">
                        <!-- text -->

                        <ul class="address">
                            <li>UnArtel s.r.o.</li>
                            <li>Dlouhá 300</li>
                            <li>763 21 Slavičín</li>
                            <li></li>
                            <li>Tel: +420 774 720 196</li>
                            <li>Tel: +420 571 110 963</li>
                            <li>E-mail: info@unartel.cz</li>
                        </ul>
                        <br/>
                    </div>
                </div>
                <div class="form-section">
                    <h3>Informace o Vaší smlouvě</h3>
                    <table>
                        <tr>
                            <th>Jméno a příjmení (Obchodní jméno)</th>
                            <td>Jakub Juračka</td>
                        </tr>
                        <tr>
                            <th>Bydliště (Sídlo)</th>
                            <td>Lipina 29, Valašské Klobouky, 76601</td>
                        </tr>
                        <tr>
                            <th>Místo připojení</th>
                            <td>Lipina 29, Valašské Klobouky, 76601</td>
                        </tr>
                        <tr>
                            <th>Email</th>
                            <td>marajuracka@gmail.com</td>
                        </tr>
                    </table>
                </div>
                <div class="form-section" id="answer-section">  
                    <h3>Prosíme, zvolte jednu z následujících možností: </h3>
                    S výše uvedeným návrhem a nárůstem celkové ceny vyúčtování o 150 kč bez DPH za kalendářní měsíc
                    <div class="submit" style="margin-top: 40px;">
                        <button class="red" type="button" onclick="confirm_form('0')">Nesouhlasím</button>
                        <button class="green" type="button" onclick="confirm_form('1')">Souhlasím</button>
                    </div>
                </div>
                <div id='confirm-section'>
                    <h3>Potvrzení Vaší odpovědi - SOUHLASÍM</h3>
                    Ověřte vaši totožnost potvrzením SMS kódu.<br/>
                    <h4>Zvolte telefonní číslo pro zaslání kódu:</h4>
                    <input type="radio" id="1" name="phone" value="739433971" checked>
                    <label for="1">739 *** 971</label><br/>
                    <input type="radio" id="2" name="phone" value="605824473">
                    <label for="2">605 *** 473</label><br/>
                    <input type="radio" id="3" name="phone" value="605362210">
                    <label for="3">605 *** 210</label><br/><br/>
                    Vaše číslo není v seznamu? Prosíme, kontaktujte naši zákaznickou podporu.<br/>
                    <div class="submit">
                        <button type="button">Odeslat zprávu s kódem</button>
                    </div>
                </div>
            </div>
        </div>
    </body>
    <footer>
        <div class="footer-info-1">
            <div class="footer-title">Otevírací doba</div>
            <div footer-content>
                <ul class="footer-ul">
                    <li>Po: 8:00 - 17:00</li>
                    <li>Ut: 8:00 - 16:00</li>
                    <li>St: 8:00 - 17:00</li>
                    <li>Ct: 8:00 - 16:00</li>
                    <li>Pa: 8:00 - 14:30</li>
                </ul>

            </div>
        </div>

        <div class="footer-info-2">
            <div class="footer-title">Kontaktní informace</div>
            <div footer-content>
                <ul class="footer-ul">
                    <li>UnArtel s.r.o.</li>
                    <li>Dlouhá 300</li>
                    <li>763 21 Slavičín</li>
                    <li></li>
                    <li>Tel: +420 774 720 196</li>
                    <li>Tel: +420 571 110 963</li>
                    <li>E-mail: info@unartel.cz</li>
                </ul>
            </div>
        </div>
    </footer>
</html>

<script>
    function confirm_form(type)
    {
        var answer_section = $('#answer-section')
        var target_section = $('#confirm-section');

        // Hide answer section and show confirm section
        $(answer_section).hide();
        $(target_section).show();
    }



    var street_add_url = $('#street_id').next().attr('href');

	$('#town_id, #domicile_town_id').live("change", function ()
	{
		var options;
		var $street;
		var prev_val;
			
		if ($(this).attr('id') == 'town_id')
		{
			$street = $('#street_id');
		}
		else
		{
			$street = $('#domicile_street_id');
		}
		
		prev_val = $street.val();
		
		$street.html('');
		
		if ((options = town_dropdown_change($(this))) !== false)
		{	
			$street.append($('<option></option>')
					.attr('value', '')
					.text('--- <?php echo __('Without street') ?> ---'));
			
			// hack key is swaped with value because of sorting asociative array
			// by street name
			$.each(options, function(k, v)
			{
				var o = $('<option></option>').attr('value', v).text(k)
				
				if (prev_val == v)
				{
					o.attr('selected', true);
				}
				
				$street.append(o);
			});
			
			$street.show();
			
			if (street_add_url)
			{
				$street.next().show();

				var url_pieces = explode('?', street_add_url);

				url_pieces[0] += '/' + $(this).val();

				$street.next().attr('href', implode("?", url_pieces));
			}
		}
		else
		{
			$street.hide();
			
			if (street_add_url)
			{
				$street.next().hide();
			}
		}
	});
	
	$('#town_id, #domicile_town_id').trigger('change');
	
	$('#street_id').live('change', function()
	{
		$('#town_id').trigger('change');
	});
	
	$('#domicile_street_id').live('change', function()
	{
		$('#domicile_town_id').trigger('change');
	});
	
	$('#user_id').live('change', function()
	{
		$.ajax({
			url: '<?php echo url_lang::base() ?>json/get_user_address',
			async: false,
			data: {user_id: $(this).val()},
			dataType: 'json',
			success: function(data)
			{
				$('#town_id').val(data['town_id']).change();
				$('#street_id').val(data['street_id']);
				$('#country_id').val(data['country_id']);
				$('#street_number').val(data['street_number']).change();
			}
		});
	});
	
	function town_dropdown_change(el)
	{
		var val = parseInt(el.val(), 10);
		var ajax_data = false;
		
		if (isNaN(val) || val <= 0)
		{
			return false;
		}
		
		$.ajax({
			url: '<?php echo url_lang::base() ?>json/get_streets_by_town',
			async: false,
			data: {town_id: val},
			dataType: 'json',
			success: function(data)
			{
				ajax_data = data
			}
		});
		
		return ajax_data;
	}
    
</script>

<script>
   
    $('input[type=radio][name=tarif_type]').change(function()
    {
        var rows = $('#tarif_table > tbody > tr');
        
        switch(this.value)
        {
            case "miniwifi":
                $(rows).find('> td:nth-of-type(1), > td:nth-of-type(2)').css("border-right", "2px solid #00c600");
                $(rows).find('> td:nth-of-type(3)').css("border-right", "2px solid #CCC");
                break;
                
            case "wifi16":
                $(rows).find('> td:nth-of-type(2), > td:nth-of-type(3)').css("border-right", "2px solid #00c600");
                $(rows).find('> td:nth-of-type(1)').css("border-right", "2px solid #CCC");
                break;
                
            default:
                return;
        }
    });
    
    $('input[type=radio][name=info_type]').change(function()
    {
       switch(this.value)
       {
            case 'person':
               var text = 'Adresa trvalého bydliště';
               $('.comp_row').attr('hidden', true);
               $('.per_row').removeAttr('hidden');
               $('#domicile_address').html(text);
               break;
               
            case 'company':
               var text = 'Adresa sídla firmy';
               $('.comp_row').removeAttr('hidden');
               $('.per_row').attr('hidden', true);
               $('#domicile_address').html(text);
               break;
               
            default:
                return;
       }
    });
    
    $('input[type=checkbox][name=dom_con]').change(function()
    {
        if(this.checked == true)
        {
            $('#conn_place').css('display', 'none');
        }
        
        else
        {
            $('#conn_place').css('display', 'flex');
        }
            
    });
    
    if(!Number($('#person_checked').attr("value")))
    {
        $('#comp_radio').click();
    }
    
    
    $('#ico').change(function(){
        var ico = this.value;
        if(ico.length != 8)
            return;
        
        
        $.ajax({
           typee: "GET",
           crossDomain: true,
           dataType: 'jsonp',
           url: 'http://wwwinfo.mfcr.cz/cgi-bin/ares/darv_std.cgi?ico=' + ico,
           async: false,
           success: function(data){
               alert(data);
           }
        });
    });
</script>