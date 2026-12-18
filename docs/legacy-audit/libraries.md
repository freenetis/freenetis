# libraries

124 souborů, 31925 řádků. Verdikty a jejich význam popisuje [README](README.md).

| soubor | řádků | verdikt | proč | zdroj |
| --- | ---: | --- | --- | --- |
| `Filter_form.php` | 1030 | **přepsat** | do app/Ui/, ale novou implementací — uložené dotazy nahrazuje grid_views | 8.5, 5.2.4 |
| `Menu_builder.php` | 133 | **přepsat** | zaniká třída, ne odpovědnost — menu dál chodí jako metadata, nově z app/Ui/ | 8.5, 5.2 |
| `Parser_Phone_Invoice_Vodafone2.php` | 970 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `Parser_Phone_Invoice_Vodafone.php` | 914 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `Vodafone_Onenet_Xml.php` | 660 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `WSClient.php` | 510 | **zahodit** | vtiger se ruší | 8.2 |
| `Vodafone_Onenet_Csv_Ge_8_2012.php` | 493 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `Vodafone_Onenet_Csv_Le_7_2012.php` | 477 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `Decoder.php` | 457 | **zahodit** | vtiger se ruší | 8.2 |
| `Device_autobackup.php` | 443 | **zahodit** | ruší se | 8.2 |
| `Encoder.php` | 414 | **zahodit** | vtiger se ruší | 8.2 |
| `Eon.php` | 391 | **zahodit** | ruší se | 8.2 |
| `Dbase_Table.php` | 380 | **zahodit** | import dBase se ruší | 8.2 |
| `Sms_Klikniavolej.php` | 297 | **zahodit** | driver se neportuje | 12 |
| `Sms_Soudvinv100.php` | 255 | **zahodit** | driver se neportuje | 12 |
| `Ssh.php` | 231 | **zahodit** | nepoužívá se a v kontejneru nefunguje | 8.2, 5.13 |
| `Parser_Pohoda_Invoice.php` | 229 | **zahodit** | import faktur se ruší | 8.2 |
| `Parser_Phone_Invoice.php` | 223 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `Bill_Data.php` | 187 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `Dbase_Column.php` | 176 | **zahodit** | import dBase se ruší | 8.2 |
| `Services.php` | 152 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `Parser_ED_Invoice.php` | 149 | **zahodit** | import faktur se ruší | 8.2 |
| `Phone_notifications.php` | 141 | **zahodit** | mobilní aplikace skončila | 8.2 |
| `Ssh_ubiquiti.php` | 101 | **zahodit** | nepoužívá se a v kontejneru nefunguje | 8.2, 5.13 |
| `Json.php` | 91 | **zahodit** | vtiger se ruší | 8.2 |
| `Vodafone_Invoice_Object.php` | 75 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `Internet_Service.php` | 65 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `Call_Service.php` | 62 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `Sms_Service.php` | 58 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `Service.php` | 56 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `HTTP_Client.php` | 49 | **zahodit** | vtiger se ruší | 8.2 |
| `Pay_Service.php` | 40 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `Vpn_Call_Service.php` | 37 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `Fixed_Call_Service.php` | 36 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `Exception.php` | 36 | **zahodit** | vtiger se ruší | 8.2 |
| `RoamingSms_Service.php` | 32 | **zahodit** | telefonní faktury se ruší | 8.2 |
| `Exception.php` | 30 | **zahodit** | vtiger se ruší | 8.2 |
| `WSVersion.php` | 3 | **zahodit** | vtiger se ruší | 8.2 |
| `MY_Controller.php` | 1780 | **zaniká** | nahrazují controllery Laravelu | 8.4 |
| `Form_Input.php` | 1262 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `ExcelWriterXML_Style.php` | 805 | **zaniká** | nahrazuje knihovna frameworku | 8.4 |
| `Grid.php` | 733 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `ExcelWriterXML.php` | 527 | **zaniká** | nahrazuje knihovna frameworku | 8.4 |
| `Curl_HTTP_Client.php` | 520 | **zaniká** | nahrazuje HTTP klient frameworku | 8.4 |
| `Forge.php` | 510 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `Settings.php` | 456 | **zaniká** | nahrazuje typovaná settings třída | 8.4, 5.5 |
| `ExcelWriterXML_Sheet.php` | 451 | **zaniká** | nahrazuje knihovna frameworku | 8.4 |
| `Image.php` | 433 | **zaniká** | nahrazuje knihovna frameworku | 8.4 |
| `Form_Date.php` | 368 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `Form_Datetime.php` | 345 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `Form_Upload.php` | 342 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `TextEditor.php` | 232 | **zaniká** | editor je věc frontendu | 8.4 |
| `Form_Dropdown.php` | 210 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `Form_Time.php` | 201 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `Version.php` | 189 | **zaniká** | nahrazuje /version | 8.4, 5.3 |
| `Action_field.php` | 171 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `Form_Dateselect.php` | 165 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `Field.php` | 151 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `Form_Group.php` | 143 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `Order_field.php` | 142 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `API_request.php` | 139 | **zaniká** | nahrazuje HTTP klient frameworku | 8.4 |
| `SqlScriptParser.php` | 139 | **zaniká** | nahrazují migrace | 8.4 |
| `Path.php` | 134 | **zaniká** | nahrazuje routing Laravelu; volá ho 45 souborů, takže je to práce rozprostřená do portu | 8.5 |
| `Filter.php` | 124 | **zaniká** | deklarace filtrovaného sloupce → app/Ui/ vedle Forge a Grid | 8.5, 5.2 |
| `Link_field.php` | 121 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `Form_Radio.php` | 120 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `Form_Field_Value.php` | 116 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `Selector.php` | 107 | **zaniká** | volba počtu řádků je metadata gridu → app/Ui/ | 8.5, 5.2 |
| `Order_link_field.php` | 104 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `Form_Checklist.php` | 98 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `Grouped_action_field.php` | 95 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `Form_Textarea.php` | 83 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `Form_Html_textarea.php` | 82 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `Form_Checkbox.php` | 69 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `Form_field.php` | 67 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `Form_Hidden.php` | 60 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `Form_Password.php` | 53 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `Headline.php` | 45 | **zaniká** | nadpis stránky je metadata odpovědi → app/Ui/ | 8.5, 5.2 |
| `Form_Submit.php` | 44 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `Action_conditional_field.php` | 31 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `Callback_field.php` | 27 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `Order_callback_field.php` | 27 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `Order_form_field.php` | 27 | **zaniká** | přechází do app/Ui/ | 8.4, 5.2 |
| `MY_ORM.php` | 22 | **zaniká** | nahrazuje Eloquent | 3.4, 8.4 |
| `Bank_Statement_File_Importer.php` | 813 | **port** | bankovní importy zůstávají | 8.1 |
| `Ruian.php` | 695 | **port** | RÚIAN/ČÚZK zůstává | 8.1 |
| `Time_Activity_Rule.php` | 483 | **port** | doménová logika prací a výkazů | 8.1 |
| `Fio_Bank_Statement_File_Importer.php` | 439 | **port** | bankovní importy zůstávají | 8.1 |
| `Mikrotik_Snmp.php` | 377 | **port** | modul snmp zůstává | 8.1 |
| `FioCsvParser.php` | 333 | **port** | bankovní importy zůstávají | 8.1 |
| `UBNT_Snmp.php` | 329 | **port** | modul snmp zůstává | 8.1 |
| `Tatra_Banka_Statement_File_Importer.php` | 328 | **port** | bankovní importy zůstávají | 8.1 |
| `Sms.php` | 326 | **port** | zjednodušit na jednu službu (Sms_operator) | 12, 5.7 |
| `HP_Snmp.php` | 323 | **port** | modul snmp zůstává | 8.1 |
| `Linux_Snmp.php` | 318 | **port** | modul snmp zůstává | 8.1 |
| `Txt_Tatra_Banka_Statement_File_Importer.php` | 309 | **port** | bankovní importy zůstávají | 8.1 |
| `Parser_RB.php` | 307 | **port** | bankovní importy zůstávají | 8.1 |
| `Juniper_Snmp.php` | 297 | **port** | modul snmp zůstává | 8.1 |
| `Abstract_Snmp.php` | 287 | **port** | modul snmp zůstává | 8.1 |
| `NewFioCsvParser.php` | 278 | **port** | bankovní importy zůstávají | 8.1 |
| `Bank_Account_Settings.php` | 277 | **port** | doménová logika financí | 8.1 |
| `UnicreditSaver.php` | 265 | **port** | bankovní importy zůstávají | 8.1 |
| `Edgecore_Snmp.php` | 263 | **port** | modul snmp zůstává | 8.1 |
| `SignamaxOld_Snmp.php` | 263 | **port** | modul snmp zůstává | 8.1 |
| `RB_Saver.php` | 262 | **port** | bankovní importy zůstávají | 8.1 |
| `UnicreditParser.php` | 256 | **port** | bankovní importy zůstávají | 8.1 |
| `Signamax_Snmp.php` | 252 | **port** | modul snmp zůstává | 8.1 |
| `Variable_Key_Generator.php` | 234 | **port** | variabilní symboly zůstávají | 8.1 |
| `Checksum_Variable_Key_Generator.php` | 194 | **port** | variabilní symboly zůstávají | 8.1 |
| `Json_Fio_Bank_Statement_File_Importer.php` | 181 | **port** | bankovní importy zůstávají | 8.1 |
| `Csv_Fio_Bank_Statement_File_Importer.php` | 156 | **port** | bankovní importy zůstávají | 8.1 |
| `Tatrabanka_Bank_Account_Settings.php` | 155 | **port** | doménová logika financí | 8.1 |
| `Snmp_Factory.php` | 125 | **port** | modul snmp zůstává | 8.1 |
| `FioCsvStatement.php` | 106 | **port** | bankovní importy zůstávají | 8.1 |
| `UnicreditImport.php` | 104 | **port** | bankovní importy zůstávají | 8.1 |
| `Fio_Bank_Account_Settings.php` | 94 | **port** | doménová logika financí | 8.1 |
| `FioCsvParserUtil.php` | 93 | **port** | bankovní importy zůstávají | 8.1 |
| `Pvfree_Variable_Key_Generator.php` | 61 | **port** | variabilní symboly zůstávají | 8.1 |
| `Member_Id_Variable_Key_Generator.php` | 49 | **port** | variabilní symboly zůstávají | 8.1 |
| `Raiffeisenbank_Bank_Account_Settings.php` | 42 | **port** | doménová logika financí | 8.1 |
| `Unicredit_Bank_Account_Settings.php` | 42 | **port** | doménová logika financí | 8.1 |
| `Duplicity_Exception.php` | 20 | **port** | bankovní importy zůstávají | 8.1 |
| `RB_Exception.php` | 18 | **port** | bankovní importy zůstávají | 8.1 |
| `UnicreditException.php` | 18 | **port** | bankovní importy zůstávají | 8.1 |
