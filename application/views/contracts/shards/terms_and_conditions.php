<style>
    .vop p, .vop strong, .vop div{
        font-size: 13px !important;
        text-align: justify;
    }

    .vop div.second{
        padding-left: 15px;
        margin: 0;
    }
</style>

<div>
    <div class="vop">
        <p><strong> 1. Zákazník prohlašuje, že: </strong><p>

        <p>
            a) se seznámil s obsahem Všeobecných podmínek pro poskytování služeb elektronických komunikací (dále také jako "VP") a s obsahem veškerých dalších obchodních podmínek a dokumentů, které jsou součástí <?= $contract_type == Contract_Model::TYPE_CONTRACT ? "této Smlouvy" : "tohoto Dodatku" ?>, a zavazuje se tyto smluvní podmínky dodržovat; Poskytovatel si vyhrazuje právo jednostranně měnit, doplňovat nebo rušit smluvní podmínky způsobem v souladu s čl. IV odst. 4 VP.,
            <br/>b) se seznámil s aktuálně platnými ceníky v oblastech, ve kterých dochází ke zřizování Služeb pro Zákazníka, které jsou nedílnou součástí <?= $contract_type == Contract_Model::TYPE_CONTRACT ? "této Smlouvy" : "tohoto Dodatku" ?> - na základě příslušného ceníku jsou účtovány ceny dle <?= $contract_type == Contract_Model::TYPE_CONTRACT ? "této Smlouvy" : "tohoto Dodatku" ?> za příslušné Služby, není-li v textu tohoto <?= $contract_type == Contract_Model::TYPE_CONTRACT ? "Smlouvy" : "Dodatku" ?> uvedeno jinak; Poskytovatel si vyhrazuje právo jednostranně měnit, doplňovat nebo rušit ceníky způsobem v souladu s čl. IV odst. 4 VP,
            <br/>c) v případě, že je Zákazník fyzickou osobou či subjekt naplňující znaky mikropodniku, malého podniku či neziskové organizace, obdržel před uzavřením <?= $contract_type == Contract_Model::TYPE_CONTRACT ? "Smlouvy" : "Dodatku" ?> dokument označený jako Shrnutí Smlouvy, který je součástí <?= $contract_type == Contract_Model::TYPE_CONTRACT ? "Smlouvy" : "Dodatku" ?>;
            <br/>d) že byl výslovně upozorněn na to, aby <strong>dokumenty dle odst. a) a b) <?= $contract_type == Contract_Model::TYPE_CONTRACT ? "Smlouvy" : "Dodatku" ?> stáhnul</strong>, jelikož je to důležité pro účely dokumentace, pozdějšího použití a reprodukce v nezměněné podobě,
            <br/>e) byl poučen o tom, že Poskytovatel je oprávněn měnit smluvní podmínky v souladu se zákonem, smlouvou o poskytování služeb elektronických komunikací (dále jen „Smlouva“) a VP,
            <br/>f) se podrobně seznámil <?= $contract_type == Contract_Model::TYPE_CONTRACT ? "se Smlouvou" : "s Dodatkem" ?>, ceníky a veškerými ostatními dokumenty tvořící součást <?= $contract_type == Contract_Model::TYPE_CONTRACT ? "Smlouvy" : "Dodatku" ?> ve znění platném ke dni uzavření <?= $contract_type == Contract_Model::TYPE_CONTRACT ? "Smlouvy" : "Dodatku" ?>, jakož i se specifikací Služeb, a že s nimi bez výhrad souhlasí,
            <br/>g) byl v případě, že je spotřebitelem, poučen o možnosti odstoupit od <?= $contract_type == Contract_Model::TYPE_CONTRACT ? "Smlouvy" : "Dodatku" ?> v případě, že došlo k jeho uzavření mimo prostory obvyklé k podnikání Poskytovatele (např. na ulici, v restauraci) nebo prostředkem komunikace na dálku (např. email, telefon),
            <br/>h) je plně oprávněn k platnému uzavření <?= $contract_type == Contract_Model::TYPE_CONTRACT ? "této Smlouvy" : "tohoto Dodatku" ?> za uvedených podmínek a zároveň je ke dni uzavření <?= $contract_type == Contract_Model::TYPE_CONTRACT ? "Smlouvy" : "Dodatku" ?> plně oprávněn ke zřízení Služby na adrese umístění Služeb (tj. disponuje platným právním titulem ke zřízení Služeb - např. vlastnictví nemovitostí),
            <br/>i) v případě neprojevení opačné vůle souhlasí s automatickým přechodem <?= $contract_type == Contract_Model::TYPE_CONTRACT ? "Smlouvy uzavřené" : "Dodatku uzavřeného" ?> na dobu určitou, a to na <?= $contract_type == Contract_Model::TYPE_CONTRACT ? "Smlouvu" : "Dodatek" ?> na dobu neurčitou,
            <br/>i) po ukončení Smlouvy bezodkladně vrátí Poskytovateli vše, co je majetkem Poskytovatele. Veškeré pohledávky a závazky plynoucí ze Smlouvy vyrovnají smluvní strany nejpozději do 7 dnů ode dne jejího ukončení.
        </p>

        <p><strong>2. Podmíněné slevy a podmínky jejich čerpání, náhrady, pokuty:</strong><p>

        <p style="margin-bottom: 0;">
            a) Poskytovatel je oprávněn se se Zákazníkem dohodnout na poskytnutí slevy za řádné plnění a dodržení všech smluvních podmínek, tj. zejména dodržení sjednané délky doby, na kterou je Smlouva <?= $contract_type == Contract_Model::TYPE_CONTRACT ? "" : "Dodatkem" ?> uzavřena, řádné užívání Služby a včasné placení za poskytnuté Služby. Sleva může být poskytnuta jako sleva z instalačního poplatku anebo i jiná sleva, jejíž forma je <?= $contract_type == Contract_Model::TYPE_CONTRACT ? "ve Smlouvě" : "v Dodatku" ?> dohodnuta.
            <br/>b) Nárok na slevu dle předchozího odstavce Zákazníkovi vznikne až poté, co uplyne doba, na kterou byla Smlouva uzavřena, a to za předpokladu, že byla dodržena níže uvedená podmínka slevy:
            </p>
            <div class="second">i. aby Zákazníkovi vzniknul nárok na slevu z instalačního poplatku nebo jinou slevu, je nutné, aby se Smluvní strany dohodly na slevě <?= $contract_type == Contract_Model::TYPE_CONTRACT ? "ve Smlouvě" : "v Dodatku" ?>, Zákazník řádně užíval Službu v souladu s čl. VII VP, dodržel sjednanou dobu trvání Smlouvy a neporušil Smlouvu způsoby, kvůli kterým je Poskytovatel oprávněn vypovědět <?= $contract_type == Contract_Model::TYPE_CONTRACT ? "Smlouvyu" : "Dodatek" ?> dle čl. V. odst. 2 písm. a) až f) VP a zároveň Zákazník neporušil Smlouvu způsoby, kvůli kterým je Poskytovatel oprávněn omezit Služby dle čl. X odst. 1 písm. a) až d) VP.</div>
            <p style="margin-top: 0;">
            c) V případě odstoupení od <?= $contract_type == Contract_Model::TYPE_CONTRACT ? "Smlouvy" : "Dodatku" ?> Zákazníkem ve 14 denní lhůtě po jeho uzavření za podmínek dle čl. V odst. 6 VP (tedy došlo k uzavření <?= $contract_type == Contract_Model::TYPE_CONTRACT ? "Smlouvy" : "Dodatku" ?> pomocí prostředků komunikace na dálku nebo mimo prostory obvyklé k podnikání Poskytovatele a Zákazník je spotřebitelem nebo podnikající fyzickou osobou), a pokud Zákazník výslovně požádal o zahájení poskytování Služeb ve lhůtě pro odstoupení od <?= $contract_type == Contract_Model::TYPE_CONTRACT ? "Smlouvy" : "Dodatku" ?>, je Zákazník povinen uhradit Poskytovateli veškeré skutečné náklady, které byly vynaloženy v souvislosti se zřízením Služby (především instalační poplatek), a poměrnou část ceny za Služby odpovídající počtu dnů, po které byl Zákazník oprávněn využívat Službu.
            <br/>d) V případě přerušení poskytování Služeb z důvodu dle čl. X odst. 1 písm. a) až d) VP může být obnovení poskytování Služeb zpoplatněno částkou dle platného ceníku.
            <br/>e) V případě hrubého porušení smluvních podmínek dle čl. V odst. 2 písm. a) až f) VP vzniká Poskytovateli nárok na úhradu všech nákladů spojených s telekomunikačním zařízením, jeho aktivací a instalací (zejména instalační poplatek), které bylo Zákazníkovi poskytnuto za zvýhodněných podmínek.
            <?php if($contract_type != Contract_Model::TYPE_CONTRACT) : ?>
            <br/><strong>Ostatní ustanovení Smlouvy nedotčená tímto Dodatkem zůstávají v platnosti v původním znění.</strong>
            <?php endif ?>
            <br/>
            <br/>Nedílnou součást <?= $contract_type == Contract_Model::TYPE_CONTRACT ? "Smlouvy" : "Dodatku" ?> tvoří Všeobecné podmínky pro poskytování služeb elektronických komunikací (VP), Ceník připojení k síti internet, Ceník služeb a Shrnutí Smlouvy v případě, že je Zákazníkovi poskytováno. Veškeré dokumenty, s výjimkou posledního uvedeného, naleznete rovněž na internetových stránkách www.unartel.cz v sekci www.unartel.cz/ke-stazeni.
        </p>
        <div style="display:flex; align-items: baseline; margin-top:30px;">
            <div style="padding-right: 10px;">Podepsáno&nbsp;v/ve:</div><input style="width: 100%; line-height: 1.5em;" type="text"> <div style="padding: 0 10px;">dne</div> <input style="width: 100%; line-height: 1.5em;" type="text">
        </div>
    </div>
    <div style="margin-top: 2.5cm">
        <div class="space-between">
            <div>
                <div style="border-bottom: 1px dashed black; width: 8cm; margin-bottom: 10px;"></div>
                <div style="text-align: center;">Podpis Zákazníka (oprávněného zástupce + razítko)</div>
            </div>
            <div>
             <div style="border-bottom: 1px dashed black; width: 5cm; margin-bottom: 10px;"></div>
                <div style="text-align: center;">Podpis zástupce UnArtel s.r.o.</div>
            </div>
        </div>
    </div>
</div>
