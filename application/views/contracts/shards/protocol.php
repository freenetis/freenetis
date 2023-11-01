

<style>
    .protocol-title{
        font-size: 35px;
        text-transform: uppercase;
        text-align: center;
        font-weight: bold;
        padding: 20px 0;
    }

    .protocol-subtitle{
        text-transform: uppercase;
        font-weight: bold;
    }

    .protocol-row{
        padding: 20px 0 0 0;
        display: flex;
        flex-direction: row;
        align-items: center;
    }

    input.pcb{width: 20px; height: 20px; margin-left: 20px; margin-right: 5px;}

    .protocol-table{
        border-collapse: collapse;
        margin-top: 20px;
        width: 49%;
    }
    .protocol-table td, .protocol-table th{
        border: 1px solid black;
        padding: 8px 5px;
    }
    .protocol-table tr td:not(:first-of-type)
    {
        text-align: right;
    }
</style>

<div>
    <div class="protocol">
        <div class="protocol-subtitle">
            <?php if(isset($amendment_nr) || (!isset($amendment_nr) && !isset($contract_nr))) : ?>
                PŘÍLOHA Č. 1 DODATKU Č. <?= isset($amendment_nr) ? $amendment_nr : '<input class="large" type="text" style="width: 1cm;">' ?> KE SMLOUVĚ O POSKYTOVÁNÍ SLUŽEB ELEKTRONICKÝCH KOMUNIKACÍ Č. <?= isset($contract_nr) ? $contract_nr : '<input class="large" type="text" style="width: 3cm;">' ?>
                <?php else : ?>
                PŘÍLOHA Č. 1 SMLOUVY O POSKYTOVÁNÍ SLUŽEB ELEKTRONICKÝCH KOMUNIKACÍ Č. <?= isset($contract_nr) ? $contract_nr : '<input class="large" type="text" style="width: 3cm;">' ?>
            <?php endif ?>
        </div>
        <div class="protocol-title">
            Předávací protokol
        </div>
        <strong>Předávající:</strong> UnArtel s.r.o. (viz. <strong>Poskytovatel</strong>)
        <br/><strong>Přebírající:</strong> viz. <strong>Zákazník</strong> 
        <br/>Dnešního dne Poskytovatel předal a Přebírající převzal v tomto množství a požadované kvalitě:
        <div class="protocol-row">
            <strong>Konzole:</strong> 
            <input type="checkbox" class="pcb" name="cons"> <label>ANO</label> 
            <input type="checkbox" class="pcb" name="cons"> <label>NE</label>
            <div style="margin-left: 3.1cm;">
                Typ: <input style="width: 12cm;" type="text"/>
            </div>
        </div>
        <div class="protocol-row">
            <strong>Koncové zařízení:</strong><br/>
        </div>
        <div class="protocol-row" style="justify-content: space-between;">
            <div style="display:flex;align-items:center;"><input type="checkbox" class="pcb" name="cons"> <label>NanoBeam AC</label></div> 
            <div style="display:flex;align-items:center;"><input type="checkbox" class="pcb" name="cons"> <label>PowerBeam AC</label></div> 
            <div style="display:flex;align-items:center;"><input type="checkbox" class="pcb" name="cons"> <label>LiteBeam AC</label></div> 
            <div style="display:flex;align-items:center;"><input type="checkbox" class="pcb" name="cons"> <label>GPON - ONT modem</label></div> 
        </div>
        <div class="protocol-row" style="justify-content: space-between;">
            <div style="display:flex;align-items:center;">
                <input type="checkbox" class="pcb" name="cons"> 
                <label>Jiné:</label>
                <input type="text" style="width: 6cm; padding-left: 5px;"></div> 
            
            <div style="display:flex;align-items:center;">
                <label>Sériové číslo:</label>
                <input type="text" style=" width: 6cm; padding-left: 5px;">
            </div>
        </div> 
        <div style="display:flex; justify-content:space-between;">
            <table class="protocol-table">
                <thead>
                    <th></th>
                    <th>Skutečnost</th>
                    <th>V ceně</th>
                    <th>K fakturaci</th>
                </thead>
                <tbody>
                    <tr>
                        <td>FTP stíněný-venk.</td>
                        <td><input type="text" style="text-align:right; width: 1cm;"> m</td>
                        <td>do 20 m</td>
                        <td><input type="text" style="text-align:right; width: 1cm;"> m</td>
                    </tr>
                    <tr>
                        <td>UTP kabel</td>
                        <td><input type="text" style="text-align:right; width: 1cm;"> m</td>
                        <td>0 m</td>
                        <td><input type="text" style="text-align:right; width: 1cm;"> m</td>
                    </tr>
                    <tr>
                        <td>Závěsná kotva</td>
                        <td><input type="text" style="text-align:right; width: 1cm;"> ks</td>
                        <td>do 2 ks</td>
                        <td><input type="text" style="text-align:right; width: 1cm;"> ks</td>
                    </tr>
                    <tr>
                        <td>Opt. kab. závěsný</td>
                        <td><input type="text" style="text-align:right; width: 0.5cm;"> vl. <input type="text" style="text-align:right; width: 0.6cm;"> m</td>
                        <td>4 vl. 10 m</td>
                        <td><input type="text" style="text-align:right; width: 0.5cm;"> vl. <input type="text" style="text-align:right; width: 0.6cm;"> m</td>
                    </tr>
                    <tr>
                        <td>Mikrotrub. 10/6</td>
                        <td><input type="text" style="text-align:right; width: 1cm;"> m</td>
                        <td>do 10 m</td>
                        <td><input type="text" style="text-align:right; width: 1cm;"> m</td>
                    </tr>
                </tbody>
            </table>
            <table class="protocol-table">
                <thead>
                    <th></th>
                    <th>Skutečnost</th>
                    <th>V ceně</th>
                    <th>K fakturaci</th>
                </thead>
                <tbody>
                    <tr>
                        <td>RJ-45 stíněný</td>
                        <td><input type="text" style="text-align:right; width: 1cm;"> ks</td>
                        <td>do 4 ks</td>
                        <td><input type="text" style="text-align:right; width: 1cm;"> ks</td>
                    </tr>
                    <tr>
                        <td>RJ-45</td>
                        <td><input type="text" style="text-align:right; width: 1cm;"> ks</td>
                        <td>do 4 ks</td>
                        <td><input type="text" style="text-align:right; width: 1cm;"> ks</td>
                    </tr>
                    <tr>
                        <td>Zásuvka</td>
                        <td><input type="text" style="text-align:right; width: 1cm;"> ks</td>
                        <td>do 1 ks</td>
                        <td><input type="text" style="text-align:right; width: 1cm;"> ks</td>
                    </tr>
                    <tr>
                        <td>Opt. kabel zafuk.</td>
                        <td><input type="text" style="text-align:right; width: 0.5cm;"> vl. <input type="text" style="text-align:right; width: 0.6cm;"> m</td>
                        <td>4 vl. 10 m</td>
                        <td><input type="text" style="text-align:right; width: 0.5cm;"> vl. <input type="text" style="text-align:right; width: 0.6cm;"> m</td>
                    </tr>
                    <tr>
                        <td>Spojka 10/6</td>
                        <td><input type="text" style="text-align:right; width: 1cm;"> ks</td>
                        <td>do 4 ks</td>
                        <td><input type="text" style="text-align:right; width: 1cm;"> ks</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="protocol-row">
            <div>Pigtail SC, Koncovka SC, Patch cord SC-SC, optická zásuvka:</div>
            <div style="display:flex;align-items:center; margin-left: 30px;">
                <input type="text" style=" width: 2cm; padding-right: 5px; text-align:right;">
                <label>ks</label>
            </div>
        </div>
        <div class="protocol-row">
            <strong>Celková doba instalace:</strong>
            <div style="display:flex;align-items:center; margin-left: 5px;">
                <input type="text" style=" width: 2cm; padding-right: 5px; text-align:right;">
                <label>hod.</label>
            </div>
            <div style="display:flex;align-items:center; margin-left: 5px;">
                <input type="text" style=" width: 2cm; padding-right: 5px; text-align:right;">
                <label>min.,</label>
            </div>
            <div style="display:flex;align-items:center; margin-left: 5px;">
                <label>počet techniků:</label>
                <input type="text" style=" width: 1cm; padding-left: 5px;">
            </div>
        </div>
        <div class="protocol-row">
            <div>Výdejka č.</div>
            <div style="display:flex;align-items:center;">
                <input type="text" style=" width: 5cm; padding-left: 5px;">
            </div>
        </div>
        <div class="protocol-row">
            <strong>Poznámky:</strong>
        </div>
        <div>
            <input type="text" style=" width: 100%; padding-left: 5px; line-height: 2em;"> <br/>   
            <input type="text" style=" width: 100%; padding-left: 5px; line-height: 2em;">
        </div>
        <div style="display:flex; margin-top:30px;">
            V/Ve:<div style="border-bottom: 1px dashed black; width: 12cm; margin-right:5px;"></div> dne <div style="border-bottom: 1px dashed black; width: 7.5cm;"></div>
        </div>
    </div>
    <div style="margin-top: 2.5cm">
        <div class="space-between">
            <div>
                <div style="border-bottom: 1px dashed black; width: 7cm; margin-bottom: 10px;"></div>
                <div>Podpis Zákazníka (oprávněného zástupce)</div>
            </div>
            <div>
             <div style="border-bottom: 1px dashed black; width: 5cm; margin-bottom: 10px;"></div>
                <div>Podpis zástupce UnArtel s.r.o.</div>
            </div>
        </div>
    </div>
</div>
