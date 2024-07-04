<style>
    .main_table table td, .table-tarif table td{border: 1px solid black;} .main_table table, .table-tarif table{border-collapse:collapse; width: 100%;}
    .main_table table thead td{font-weight: bold; padding: 1px 5px; font-size: 14px; width: 50%; max-width: 50%;}
    .main_table table tbody tr td:nth-child(odd){width: 15%; max-width: 15%; padding: 5px; font-size: 14px;} 
    .main_table table tbody tr td:nth-child(even){width: 28%; max-width: 28%; padding: 5px 3px; font-size: 14px;}
</style>

<?php 
    if(isset($form_data['contract']))
    {
        $has_same_domicile = $form_data['contract']->member->address_point_id == $form_data['domicile']->id;
        
        if($has_same_domicile)
        {
            $domicile = $form_data['contract']->member->address_point;
            $conn_place = $form_data['contract']->member->address_point;
        }
        else
        {
            $conn_place = $form_data['contract']->member->address_point;
            $domicile = $form_data['domicile'];
            $gps_result = ORM::factory('address_point')->get_gps_coordinates($conn_place->id);
            $gps = $gps_result ? gps::degrees($gps_result->gpsx, $gps_result->gpsy, true) : null;
        }
    }
?>

<div class="main_table">
    <div style="display: flex; flex-direction: row; justify-content:space-between;">
        <div><strong class="bullet-point">Zákazník</strong></div>
        <div><?= !empty($form_data['oku_code']) ? 'Ověřovací kód: ' . $form_data['oku_code'] : '' ?></div>
    </div>
    <table>
    <tbody>
            <tr>
                <td>Jméno a příjmení / Obchodní jméno</td>
                <td class="system-info" colspan="3">
                    <?php if(isset($form_data['contract'])) : ?>
                        <?= $form_data['contract']->member->name?>
                    <?php else: ?>
                        <input style="border: none; width: 100%;" type="text">
                    <?php endif ?>
                </td>
            </tr>
            <tr>
                <td>Jméno zástupce</td>
                <td class="system-info">
                    <?php if(isset($form_data['contract'])) : ?>
                        <?= $form_data['contract']->member->organization_identifier != '' ?
                        $form_data['user'] :
                            ''?>
                    <?php else: ?>
                        <input style="border: none; width: 100%;" type="text">
                    <?php endif ?>
                </td>
                <td>Způsob oprávnění zástupce</td>
                <td><input style="border: none; width: 100%;" type="text"></td>
            </tr>
            <tr>
                <td>Rodné číslo / Datum narození / IČO</td>
                <td class="system-info">
                    <?php if(isset($form_data['contract'])) : ?>
                        <?= $form_data['contract']->member->organization_identifier != '' ?
                        $form_data['contract']->member->organization_identifier :
                        ($form_data['contract']->member->birth_certificate_number != '' ? $form_data['contract']->member->birth_certificate_number : date("d.m.Y", strtotime($form_data['user']->birthday)))?>
                    <?php else: ?>
                        <input style="border: none; width: 100%;" type="text">
                    <?php endif ?>
                    
                </td>
                <td>DIČ</td>
                <td class="system-info"> 
                    <?php if(isset($form_data['contract'])) : ?>
                        <?=$form_data['contract']->member->vat_organization_identifier ?>
                    <?php else: ?>
                        <input style="border: none; width: 100%;" type="text">
                    <?php endif ?>
            </td>
            </tr>
            <tr>
                <td>Telefon</td>
                <td class="system-info">
                    <?php if(isset($form_data['phones'])) : ?>
                        <?=$form_data['phones'] ?>
                    <?php else: ?>
                        <input style="border: none; width: 100%;" type="text">
                    <?php endif ?>
                <td>Email</td>
                <td class='small-text system-info'>
                    <?php if(isset($form_data['emails'])) : ?>
                        <?=$form_data['emails'] ?>
                    <?php else: ?>
                        <input style="border: none; width: 100%;" type="text">
                    <?php endif ?>
                </td>
            </tr>
            <tr>
                <td colspan="4"><i>Adresa trvalého bydliště / sídlo</i></td>
            </tr>
            <tr>
                <td>Ulice a č.p.</td>
                <td colspan="3" class='small-text system-info'>
                    <?php if(isset($domicile)) : ?>
                        <?= ($domicile->street->street != '' ?
                        $domicile->street->street :
                        $domicile->town->quarter) . " " . $domicile->street_number ?>
                    <?php else: ?>
                        <input style="border: none; width: 100%;" type="text">
                    <?php endif ?>
                </td>
            </tr>
            <tr>
                <td>Obec / město</td>
                <td class="system-info">
                    <?php if(isset($domicile)) : ?>
                        <?= $domicile->town->town  ?>
                    <?php else: ?>
                        <input style="border: none; width: 100%;" type="text">
                    <?php endif ?>
                </td>
                <td>PSČ</td>
                <td class="system-info">
                    <?php if(isset($domicile)) : ?>
                        <?= chunk_split($domicile->town->zip_code, 3, ' ') ?>
                    <?php else: ?>
                        <input style="border: none; width: 100%;" type="text">
                    <?php endif ?>
                </td>
            </tr>
            <tr>
                <td colspan="4"><i>Korespondenční adresa</i> (vyplnit pouze, je-li odlišná od adresy trvalého bydliště / sídla)</td>
            </tr>
            <tr>
                <td>Ulice a č.p.</td>
                <td colspan="3" class='small-text system-info'>
                    <?php if(isset($conn_place)) : ?>
                        <?= ($conn_place->street->street != '' ?
                        $conn_place->street->street :
                        $conn_place->town->quarter) . " " . $conn_place->street_number ?>
                    <?php else: ?>
                        <input style="border: none; width: 100%;" type="text">
                    <?php endif ?>
                </td>
            </tr>
            <tr>
                <td>Obec / město</td>
                <td class="system-info">
                    <?php if(isset($conn_place)) : ?>
                        <?= $conn_place->town->town  ?>
                    <?php else: ?>
                        <input style="border: none; width: 100%;" type="text">
                    <?php endif ?>
                </td>
                <td>PSČ</td>
                <td class="system-info">
                    <?php if(isset($conn_place)) : ?>
                        <?= chunk_split($conn_place->town->zip_code, 3, ' ') ?>
                    <?php else: ?>
                        <input style="border: none; width: 100%;" type="text">
                    <?php endif ?>
                </td>
            </tr>
        </tbody>
    </table>
</div>