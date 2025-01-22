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
                Formulář k doplnění údajů na smlouvu o poskytovaní telekomunikačních služeb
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
                        <div>Informace k formuláři</div>
                    </div>
                    <div class="info">
                        <p>Vážený člene spolku UnArt Slavičín, p.s.,</p>
                        <p>velmi si vážíme doby, kterou jste s námi strávil/a a věříme, že s námi zůstanete i nadále. </p>
                        <p>Z důvodu legislativních změn se s platností od <b>1.1.2020</b> mění <a href="http://web.unart.cz/dokumenty/stanovy-sdruzeni-spolku/" target="_blank">Stanovy našeho spolku</a>, následkem čehož dojde k přerušení Vašeho členství ve spolku.  
                            Proto Vám nyní zasíláme nabídku nového smluvního vztahu, který může lépe odpovídat Vašim potřebám.
                        </p>
                        <p>V naší servisní společnosti UnArtel s.r.o. jsme pro Vás připravili dva speciální tarify za zvýhodněnou cenu - <i>viz. formulář níže</i>.
                        </p>
                        <p>
                            Tento formulář <b>není</b> závazný. Slouží ke kontrole a případnému doplnění osobních údajů, které potřebujeme k vygenerování nové smlouvy o poskytování telekomunikačních služeb.
                            Po odeslaní formuláře bude smlouva dostupná ke stažení na této internetové adrese.
                        </p>
                        <p>
                            Pro nabytí platnosti smlouvy je <b>nutné</b> vyplnit formulář a co nejdříve se dostavit k podpisu smlouvy osobně do naší kanceláře.
                        </p>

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
                        <h3>
                            <b style="color: red;">Upozornění:</b>
                        </h3>
                        <ul>
                            <li>Zvýhodněné tarify budou dostupné pouze <b>30 dní</b> od obdržení emailu, ve kterém jste nalezli odkaz na tento formulář. Poté bude možné podepsat smlouvu pouze se <b>standardní cenou</b> dle <a href="https://unartel.cz/sites/default/files/unartel_-_tarify_2020_0.pdf" target="_blank">platného ceníku</a> společnosti
                            Unartel s.r.o..</li>
                            <li>Z důvodu velkého počtu zakazníků důrazně doporučujeme nenechávat podpis smlouvy na poslední chvíli!</li>
                            <li>Dnem nabytí platnosti smlouvy dojde k přerušení Vašeho členství - k tomuto datu, prosíme, už <b>nezasílejte</b> členské příspěvky a případné trvalé příkazy si zrušte.</li>
			    <li>Po vyplnění formuláře Vám doporučujeme <b>kontaktovat naši pobočku</b> (na výše uvedeném telefonním čísle), abychom vaši smlouvu připravili k podopisu u nás v kanceláři. 
				Snažíme se touto cestou předejít tvoření front a celkově Vám zkrátit dobu strávenou v naší kanceláři.</li>
                        </ul>
                    </div>
                </div>
                <?php if(!$already_filled) : ?>
                <form method="post">
                <div class="form-section">
                    <div class="section-name">
                        <div>Osobní informace</div>
                        <div>* povinný udaj</div>
                    </div>
                    <div class="form-radio">
                        <input hidden id="person_checked" value="<?= $form_data['member']->organization_identifier == '' ? 1 : 0 ?>">
                        <input type="radio" id="person_radio" name="info_type" value="person" checked>Soukromá osoba
                        <input type="radio" id="comp_radio" name="info_type" value="company" >Firma
                    </div>
                    <div class="form-table">
                        <table class="table-data">  
                            <tr class="comp_row" hidden>
                                <td>IČO*</td>
                                <td><input id="ico" class="text" name="organization_identifier" value="<?= $form_data['member']->organization_identifier ?>" placeholder="xxxxxxxx" maxlength="8"></td>
                            </tr>
                            <tr class="comp_row" hidden>
                                <td>DIČ</td>
                                <td><input class="text" name="vat_organization_identifier" value="<?= $form_data['member']->vat_organization_identifier ?>" placeholder="CZxxxxxxxxxx"></td>
                            </tr> 
                            <tr class="comp_row" hidden>
                                <td>Obchodní jméno*</td>
                                <td><input class="text" name="comp_name" value="<?= $form_data['member']->comp_name ?>"></td>
                            </tr>
                            <tr>
                                <td>Jméno*</td>
                                <td><input class="text" name="name" value="<?= $form_data['member']->name ?>" required></td>
                            </tr>
                            <tr>
                                <td>Příjmení*</td>
                                <td><input class="text" name="surname" value="<?= $form_data['member']->surname ?>" required></td>
                            </tr>
                            <tr class="per_row">
                                <td>Rodné číslo*</td>
                                <td><input class="text" name="birth_certificate_number" value="<?= isset($form_data['member']->birth_certificate_number) && $form_data['member']->birth_certificate_number != '' ? 
                                        $form_data['member']->birth_certificate_number : '' ?>" placeholder="xxxxxx/xxxx"></td>
                            </tr>
                            <tr  class="phones labeled">
                                <td rowspan="2">Telefon*</td>
                                <td><input class="text" name="phones[]" value="<?= isset($form_data['phones'][0]) ? '+' . $form_data['phones'][0]->value : '' ?>" required placeholder="+420xxxxxxxxx" autocomplete="false">
                                    <label>Telefonní číslo bude využíváno společností Unartel s.r.o. k zasílání upozornění spojených s fakturací.</label>
                                </td>
                            </tr>
                            <tr  class="phones labeled">
                                <td hidden></td>
                                <td><input class="text" name="phones[]" value="<?= isset($form_data['phones'][1]) ? '+' . $form_data['phones'][1]->value : '' ?>" placeholder="+420xxxxxxxxx (volitelné)" autocomplete="false">
                                    <label>Telefonní číslo bude využíváno společností Unartel s.r.o. k zasílání upozornění spojených s fakturací.</label>
                                </td>
                            </tr>
                            
                            <tr  class="emails labeled">
                                <td rowspan='2'>E-mail*</td>
                                <td><input required class="text" name="emails[]" value="<?= isset($form_data['emails'][0]) ? $form_data['emails'][0]->value : NULL ?>" placeholder="priklad@email.cz" autocomplete="false">
                                    <label>Emailová adresa bude využívána společností Unartel s.r.o. k zasílání nových faktur a upozornění spojených s fakturací.</label>
                                </td>
                            </tr>
                            <tr class="emails labeled">
                                <td hidden></td>
                                <td ><input class="text" name="emails[]" value="<?= isset($form_data['emails'][1]) ? $form_data['emails'][1]->value : NULL ?>" placeholder="priklad@email.cz (volitelné)" autocomplete="false">
                                <label>Emailová adresa bude využívána společností Unartel s.r.o. k zasílání nových faktur a upozornění spojených s fakturací.</label>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
                <div class="form-section">
                    <div class="section-name">
                        <div>Adresa přípojného místa</div>
                        <div>* povinný udaj</div>
                    </div>
                    <div class="form-table">
                        <table class="table-data">
                            <tr>
                                <td>Země*</td>
                                <td>
                                    <select type="dropdown" id="country_id" name="country_id">
                                        <?php foreach($form_data['countries'] as $value => $t) : ?>
                                        <option <?= $form_data['member']->country_id == $value ? 'selected' : '' ?> value="<?= $value ?>"><?=$t?></option>
                                        <?php endforeach ?>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <td>Město*</td>
                                <td class="select">
                                    <select type="dropdown" id="town_id" name="town_id">
                                        <?php foreach($form_data['towns'] as $value => $t) : ?>
                                        <option <?= $form_data['member']->town_id == $value ? 'selected' : '' ?> value="<?= $value ?>"><?=$t?></option>
                                        <?php endforeach ?>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <td>Ulice*</td>
                                <td class="select">
                                    <select type="dropdown" id="street_id" name="street_id">
                                        <?php foreach($form_data['streets'] as $value => $t) : ?>
                                        <option <?= $form_data['member']->street_id == $value ? 'selected' : '' ?> value="<?= $value ?>"><?=$t?></option>
                                        <?php endforeach ?>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <td>Č.P.*</td>
                                <td>
                                    <input class="text" value="<?= $form_data['member']->street_number ?>" type="text" name="street_number"> 
                                </td>
                            </tr>
                        </table>
                        
                    </div>
                </div>
                <div class="form-section">
                    <div id="domicile_address" class="section-name">
                        <div>Adresa trvalého bydliště</div>
                        <div>* povinný udaj</div>
                    </div>
                    <div class="form-radio">
                        <input type="checkbox" name="dom_con" value="1" checked><label>Stejná jako adresa přípojného místa</label>
                    </div>
                    <div class="form-table" id="conn_place" style="display:none;">
                        <table class="table-data"> 
                            <tr>
                                <td>Země*</td>
                                <td>
                                    <select type="dropdown" id="country_id_dom" name="country_id_dom">
                                        <?php foreach($form_data['countries'] as $value => $t) : ?>
                                        <option value="<?= $value ?>"><?=$t?></option>
                                        <?php endforeach ?>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <td>Město*</td>
                                <td><input class="text" name="town_dom" value="<?= $form_data['member']->town_dom ?>"></td>
                            </tr>
                            <tr>
                                <td>Část obce</td>
                                <td><input class="text" name="quarter_dom" value="<?= $form_data['member']->quarter_dom ?>"></td>
                            </tr>
                            <tr>
                                <td>Ulice*</td>
                                <td><input class="text" name="street_dom" value="<?= $form_data['member']->street_dom ?>"></td>
                            </tr>
                            <tr>
                                <td>Č.P.*</td>
                                <td><input class="text" name="street_number_dom" value="<?= $form_data['member']->street_number_dom ?>"></td>
                            </tr>
                            <tr>
                                <td>PSČ*</td>
                                <td><input class="text" type="number" name="zip_code_dom" value="<?= $form_data['member']->zip_code_dom ?>" placeholder="xxxxx" maxlength="5"></td>
                            </tr>
                        </table>
                    </div>
                </div>
                <div class="form-section">
                    <div class="section-name">
                        Tarify
                    </div>
                    <?php if(in_array($form_data['member']->tarif, $form_data['tarif_groups']['wifi'])): ?>
                    <div class="tarif-table" id="wifi">
                        <table class="tarif" id="tarif_table">
                            <tr class="info">
                                <td></td>
                                <td class="tarif-title"><?=$form_data['tarifs']['miniwifi']['name']?></td>
                                <td class="tarif-title"><?=$form_data['tarifs']['wifi16']['name']?></td>
                            </tr>
                            <tr class="info price">
                                <td></td>
                                <td class="tarif-price"><?=$form_data['tarifs']['miniwifi']['amount']?>kč bez DPH</td>
                                <td class="tarif-price"><?=$form_data['tarifs']['wifi16']['amount']?>kč bez DPH</td>
                            </tr>
                            <tr class="info small">
                                <td></td>
                                <td class="tarif-price-3"><?=$form_data['tarifs']['miniwifi']['amount_vat']?>kč s DPH</td>
                                <td class="tarif-price-3"><?=$form_data['tarifs']['wifi16']['amount_vat']?>kč s DPH</td>
                            </tr>
                            <tr>
                                <td>Maximální rychlost připojení</td>
                                <td><?=$form_data['tarifs']['miniwifi']['max_speed_down']?>bps / <?=$form_data['tarifs']['miniwifi']['max_speed_up']?>bps</td>
                                <td><b><?=$form_data['tarifs']['wifi16']['max_speed_down']?>bps / <?=$form_data['tarifs']['wifi16']['max_speed_up']?>bps</b></td>
                            </tr>
                            <tr>
                                <td>Běžná rychlost připojení</td>
                                <td><?=$form_data['tarifs']['miniwifi']['normal_speed_down']?>bps / <?=$form_data['tarifs']['miniwifi']['normal_speed_up']?>bps</td>
                                <td><b><?=$form_data['tarifs']['wifi16']['normal_speed_down']?>bps / <?=$form_data['tarifs']['wifi16']['normal_speed_up']?>bps</b></td>
                            </tr>
                            <tr>
                                <td>Minimální rychlost připojení</td>
                                <td><?=$form_data['tarifs']['miniwifi']['min_speed_down']?>bps / <?=$form_data['tarifs']['miniwifi']['min_speed_up']?>bps</td>
                                <td><b><?=$form_data['tarifs']['wifi16']['min_speed_down']?>bps / <?=$form_data['tarifs']['wifi16']['min_speed_up']?>bps</b></td>
                            </tr>
                            <tr>
                                <td>Dostupnost služby SledovaniTV <sup>(1)</sup></td>
                                <td><label class="cross"></label></td>
                                <td><label class="checked"></label></td>
                            </tr>
                            <tr>
                                <td>Bezplatná výměna poškozené antény</td>
                                <td><label class="cross"></label></td>
                                <td><label class="checked"></label></td>
                            </tr>
                            <tr>
                                <td>Oprava po nahlášení závady</td>
                                <td>Do 5 prac. dnu</td>
                                <td><b>Do 2 prac. dnu</b></td>
                            </tr>
                            <tr>
                                <td>Cena servisního zásahu technika</td>
                                <td><label>400Kč bez DPH<br/>/hod</label></td>
                                <td><b>Zdarma <sup>(2)</sup></b></td>
                            </tr>
                            <tr>
                                <td style="text-align: right; font-style: italic;"><b>Zvolte variantu:</b></td>
                                <td><div class="container"><input <?= isset($form_data['fee']->fee_id) && $form_data['fee']->fee_id == $form_data['tarifs']['miniwifi']['id'] ? 'checked' : '' ?> 
                                                                type="radio" name="tarif_type" value="<?= $form_data['tarifs']['miniwifi']['id'] ?>"><span class="checkmark"></span></div></td>
                                <td><div class="container"><input <?= (isset($form_data['fee']->fee_id) && $form_data['fee']->fee_id == $form_data['tarifs']['wifi16']['id']) || !isset($form_data['fee']->fee_id) ? 'checked' : '' ?>
                                                                  type="radio" name="tarif_type" value="<?= $form_data['tarifs']['wifi16']['id'] ?>"><span class="checkmark"></span></div></td>
                            </tr>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="tarif-table" id="opt">
                        <table class="tarif" id="tarif_table">
                            <tr class="info">
                                <td></td>
                                <td class="tarif-title"><?=$form_data['tarifs']['miniopt']['name']?></td>
                                <td class="tarif-title"><?=$form_data['tarifs']['opt30']['name']?></td>
                            </tr>
                            <tr class="info price">
                                <td></td>
                                <td class="tarif-price"><?=$form_data['tarifs']['miniopt']['amount']?>kč bez DPH</td>
                                <td class="tarif-price"><?=$form_data['tarifs']['opt30']['amount']?>kč bez DPH</td>
                            </tr>
                            <tr class="info small">
                                <td></td>
                                <td class="tarif-price-3"><?=$form_data['tarifs']['miniopt']['amount_vat']?>kč s DPH</td>
                                <td class="tarif-price-3"><?=$form_data['tarifs']['opt30']['amount_vat']?>kč s DPH</td>
                            </tr>
                            <tr>
                                <td>Maximální rychlost připojení</td>
                                <td><?=$form_data['tarifs']['miniopt']['max_speed_down']?>bps / <?=$form_data['tarifs']['miniopt']['max_speed_up']?>bps</td>
                                <td><b><?=$form_data['tarifs']['opt30']['max_speed_down']?>bps / <?=$form_data['tarifs']['opt30']['max_speed_up']?>bps</b></td>
                            </tr>
                            <tr>
                                <td>Běžná rychlost připojení</td>
                                <td><?=$form_data['tarifs']['miniopt']['normal_speed_down']?>bps / <?=$form_data['tarifs']['miniopt']['normal_speed_up']?>bps</td>
                                <td><b><?=$form_data['tarifs']['opt30']['normal_speed_down']?>bps / <?=$form_data['tarifs']['opt30']['normal_speed_up']?>bps</b></td>
                            </tr>
                            <tr>
                                <td>Minimální rychlost připojení</td>
                                <td><?=$form_data['tarifs']['miniopt']['min_speed_down']?>bps / <?=$form_data['tarifs']['miniopt']['min_speed_up']?>bps</td>
                                <td><b><?=$form_data['tarifs']['opt30']['min_speed_down']?>bps / <?=$form_data['tarifs']['opt30']['min_speed_up']?>bps</b></td>
                            </tr>
                            <tr>
                                <td>Dostupnost služby SledovaniTV <sup>(1)</sup></td>
                                <td><label class="cross"></label></td>
                                <td><label class="checked"></label></td>
                            </tr>
                            <tr>
                                <td>Oprava po nahlášení závady</td>
                                <td>Do 5 prac. dnu</td>
                                <td><b>Do 2 prac. dnu</b></td>
                            </tr>
                            <tr>
                                <td>Cena servisního zásahu technika</td>
                                <td><label>400Kč bez DPH<br/>/hod</label></td>
                                <td><b>Zdarma <sup>(2)</sup></b></td>
                            </tr>
                            <tr>
                                <td style="text-align: right; font-style: italic;"><b>Zvolte variantu:</b></td>
                                <td><div class="container"><input <?= isset($form_data['fee']->fee_id) && $form_data['fee']->fee_id == $form_data['tarifs']['miniopt']['id'] ? 'checked' : '' ?>
                                            type="radio" name="tarif_type" value="<?= $form_data['tarifs']['miniopt']['id'] ?>"><span class="checkmark"></span></div></td>
                                <td><div class="container"><input <?= (isset($form_data['fee']->fee_id) && $form_data['fee']->fee_id == $form_data['tarifs']['opt30']['id']) || !isset($form_data['fee']->fee_id) ? 'checked' : '' ?>
                                                                  type="radio" name="tarif_type" value="<?= $form_data['tarifs']['opt30']['id'] ?>"><span class="checkmark"></span></div></td>
                            </tr>
                        </table>
                    </div>
                    <?php endif ?>
                    <div class="tarif-additional">
                        <ul>
                            <li>1) Služba <b>SledovaniTV</b> nabízí bezplatné sledování více než 50 televizních programů na bežných zařízeních jako jsou telefony, počitače a chytré TV.</li>
                            <li>2) Rozumi se servis k předávacímu bodu (datová zásuvka, PoE adaptér, GPONový modem, ...). Za servisní úkony ve vnitřním rozvodu domu se platí vždy!</li>
                        </ul>
                    </div>
                </div>
                
                <div class="form-section">
                    <div class="section-name">
                        <div>Fakturační období</div>
                        <div>* povinný udaj</div>
                    </div>
                    
                    <div class="form-table">
                        <table class="table-data">  
                            <tr>
                                <td style="width: 40%;">Budu chtít zasílat faktury*</td>
                                <td class="select" style="width: 60%;">
                                    <select name="invoicing_period">
                                        <option value="1" <?= isset($form_data['fee']->invoicing_period) && $form_data['fee']->invoicing_period == 1 ? 'selected' : '' ?>>Jednou za kalendářní měsíc</option>
                                        <option value="3" <?= isset($form_data['fee']->invoicing_period) && $form_data['fee']->invoicing_period == 3 ? 'selected' : '' ?>>Jednou za kalendářní čtvrtletí</option>
                                        <option value="6" <?= isset($form_data['fee']->invoicing_period) && $form_data['fee']->invoicing_period == 6 ? 'selected' : '' ?>>Jednou za kalendářní pololetí</option>
                                        <option value="12"<?= isset($form_data['fee']->invoicing_period) && $form_data['fee']->invoicing_period == 12 ? 'selected' : '' ?>>Jednou za kalendářní rok</option>
                                    </select>
                                    <label>Faktury budou zasílány na výše uvedené emailové adresy.</label>
                                </td>
                            </tr>
                            <tr>
                                <td style="width: 40%;">Počátek platnosti smlouvy* </td>
                                <?php if($is_logged_in) : ?>
                                <td style="width: 60%"><input style="width: 75%; font-size: 15px" type="date" value="<?=$form_data['contract_start_date'] ?>" name="contract_start_date"></td>
                                <?php else : ?>
                                <td style="width: 60%"><input disabled style="width: 75%; font-size: 15px" type="date" value="<?=$form_data['contract_start_date'] ?>" name="contract_start_date"></td>
                                <?php endif ?>
                            </tr>
                        </table>
                    </div>
                    <div class="submit">
                        <button type="submit" >Potvrdit a vygenerovat smlouvu</button>
                    </div>
                </div>
                </form>
                <?php else: ?>
                <div class="form-section">
                    <div class="section-name">
                        <div>Shrnutí údajů na smlouvu č. <?=$form_data['contract']->number ?></div>
                    </div>
                    <div class="form-table" style="flex-direction: column;">
                        <div class="form-table">
                            <table class="summary-table">
                                <?php if($form_data['member']->organization_identifier != '') : ?>
                                <tr>
                                    <td>Obchodní jméno</td>
                                    <td><?= $form_data['member']->comp_name ?></td>
                                </tr>
                                <?php endif ?>
                                <tr>
                                    <td>Jméno a přijmení</td>
                                    <td><?= $form_data['member']->name . " " . $form_data['member']->surname ?></td>
                                </tr>
                                <?php if($form_data['member']->organization_identifier == '') : ?>
                                <tr>
                                    <td>Datum narození /<br/> rodné číslo</td>
                                    <td><?= $form_data['member']->birth_certificate_number == '' ? $form_data['member']->birthday : $form_data['member']->birth_certificate_number ?></td>
                                </tr>
                                <?php endif ?>
                                <?php if($form_data['member']->organization_identifier != '') : ?>
                                <tr>
                                    <td>IČO</td>
                                    <td><?= $form_data['member']->organization_identifier ?>
                                </tr>
                                <tr>
                                    <td>DIČ</td>
                                    <td><?= $form_data['member']->vat_organization_identifier ?></td>
                                </tr>
                                <?php endif ?>
                                <tr>
                                    <td>Telefon</td>
                                    <td>
                                        <?php foreach($form_data['phones'] as $phone) : ?>
                                        <?= "+" . $phone->value . ',' ?>
                                        <?php endforeach ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td>E-mail</td>
                                    <td>
                                        <?php foreach($form_data['emails'] as $email) : ?>
                                        <?= $email->value . ',' ?>
                                        <?php endforeach ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Adresa přípojného místa</td>
                                    <td><?=($form_data['member']->street != '' ?
                                                        $form_data['member']->street :
                                                        $form_data['member']->quarter) . ' ' .
                                                        $form_data['member']->street_number . ', ' .
                                                        $form_data['member']->post_office . ', ' . 
                                                        $form_data['member']->zip_code?>
                                    </td>
                                </tr>
                                <tr>
                                    <td><?= $form_data['member']->organization_identifier == '' ? 'Adresa trvalého bydliště' : "Adresa sídla firmy" ?></td>
                                    <td><?php if($form_data['member']->town_dom != '') : ?>
                                        <?=($form_data['member']->street_dom != '' ?
                                                        $form_data['member']->street_dom :
                                                        $form_data['member']->quarter_dom) . ' ' .
                                                        $form_data['member']->street_number_dom . ', ' .
                                                        $form_data['member']->post_office_dom . ', ' . 
                                                        $form_data['member']->zip_code_dom?>
                                        <?php else : ?>
                                        <?=($form_data['member']->street != '' ?
                                                        $form_data['member']->street :
                                                        $form_data['member']->quarter) . ' ' .
                                                        $form_data['member']->street_number . ', ' .
                                                        $form_data['member']->post_office . ', ' . 
                                                        $form_data['member']->zip_code?>
                                        <?php endif ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Název tarifu</td>
                                    <td><?= rtrim($form_data['fee']->fee->name, '- přechod') ?></td>
                                </tr>
                                <tr>
                                    <td>Cena za měsíc<br/> (bez DPH)</td>
                                    <td><?= $form_data['fee']->amount?>,- Kč</td>
                                </tr>
                                <tr>
                                    <td>Cena za měsíc<br/> (včetně 21% DPH)</td>
                                    <td><?= Invoice_Model::get_rounded_price($form_data['fee']->amount * 1.21, Settings::get('default_rounding'))?>,- Kč</td>
                                </tr>
                                <tr>
                                    <td>Fakturace</td>
                                    <td>
                                        <?php switch($form_data['fee']->invoicing_period){
                                            case 1:
                                                echo('Jednou za měsíc');
                                                break;

                                            case 3:
                                                echo('Jednou za čtvrtletí');
                                                break;

                                            case 6:
                                                echo('Jednou za pololetí');
                                                break;

                                            default:
                                                echo('Jednou za rok');
                                                break;
                                        } ?>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="submit">
                            <form method="post">
                                <input hidden name="type" value="change_data">  
                                <button type="submit">Změnit údaje</button>
                            </form>
                        </div>
                        <div style="margin-top: 20px;">
                            <h4 style="color: red;">Pro nabytí platnosti smlouvy je nutné se co nejdříve dostavit k podpisu smlouvy osobně do naší kanceláře. 
							Vezměte si s sebou občanský průkaz a případně i číslo bankovního účtu.
							</h4>
                            <h4 style="color: #009fe3">Níže naleznete smluvní dokumenty ke kontrole. Veškeré dokumenty vytiskneme a připravíme k podpisu za Vás u nás v kanceláři.</h4>                            
                        </div>
                        <h3>Dokumenty ke stažení: </h3>
                        <div class="submit" style="margin-top: 20px;">
                            <a href="/media/documents/vseobecne_obchodni_podminky_unartel.pdf" target="_blank">
                                <button type="submit">Všeobecné podmínky</button>
                            </a>
                            <form method="get" action="/export/contract_html/<?=$form_data['tarif_templates'][strval($form_data['member']->tarif)]?>/<?= $form_data['member']->remote_access_hash ?>" target="_blank">
                                <button type="submit">Smlouva</button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endif ?>
            </div>
        <?php file_get_contents('application/views/js/__pieces/address_point_database.php'); ?>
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
