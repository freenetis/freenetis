<?php echo '<?xml'?> version="<?php echo $const['version']?>" encoding="<?php echo $const['encoding'] ?>"?>

<dat:dataPack
	id="<?php echo $const['id'] ?>"
	ico="<?php echo $const['org_id'] ?>"
	application="<?php echo $const['application'] ?>"
	version="<?php echo $const['addressbook_ver'] ?>"
	note="Imported from <?php echo $const['application'] ?>"
	xmlns:dat="<?php echo $const['data_ns'] ?>"
	xmlns:adb="<?php echo $const['addressbook_ns'] ?>"
	xmlns:ftr="<?php echo $const['filter_ns'] ?>"
	xmlns:typ="<?php echo $const['type_ns'] ?>">

<?php foreach ($members as $i => $member): ?>

	<dat:dataPackItem id="AD<?php echo ($i * 2 + 1) ?>" version="<?php echo $const['addressbook_ver'] ?>">
        <adb:addressbook version="<?php echo $const['addressbook_ver'] ?>">
            <adb:actionType>
                <adb:update>
                    <ftr:filter>
                        <ftr:extId>
    						<typ:ids><?php echo $member->id ?></typ:ids>
    						<typ:exSystemName><?php echo $const['application'] ?></typ:exSystemName>
    					</ftr:extId>
                    </ftr:filter>
                </adb:update>
            </adb:actionType>
            <adb:addressbookHeader>
                <adb:identity>
                    <typ:address>
						<typ:company><?php echo $member->member_name ?></typ:company>
                        <typ:city><?php echo $member->town ?></typ:city>
                        <typ:street><?php echo $member->street ?> <?php echo $member->street_number ?></typ:street>
                        <typ:zip><?php echo $member->zip_code ?></typ:zip>
						<typ:ico><?php echo $member->organization_identifier ?></typ:ico>
						<typ:dic><?php echo $member->vat_organization_identifier ?></typ:dic>
                    </typ:address>
                </adb:identity>
				<adb:phone><?php echo $member->phone ?></adb:phone>
				<adb:email><?php echo $member->email ?></adb:email>
<?php if ($member->variable_symbol != ''): ?>
                <adb:number>
                    <typ:numberRequested><?php echo $member->variable_symbol ?></typ:numberRequested>
                </adb:number>
<?php endif ?>
				<adb:note><?php echo $member->comment ?></adb:note>
            </adb:addressbookHeader>
        </adb:addressbook>
    </dat:dataPackItem>

	<dat:dataPackItem id="AD<?php echo (($i + 1) * 2) ?>" version="<?php echo $const['addressbook_ver'] ?>">
        <adb:addressbook version="<?php echo $const['addressbook_ver'] ?>">
            <adb:actionType>
                <adb:add>
                    <ftr:filter>
                        <ftr:extId>
    						<typ:ids><?php echo $member->id ?></typ:ids>
    						<typ:exSystemName><?php echo $const['application'] ?></typ:exSystemName>
    					</ftr:extId>
                    </ftr:filter>
                </adb:add>
            </adb:actionType>
            <adb:addressbookHeader>
                <adb:identity>
					<typ:extId>
						<typ:ids><?php echo $member->id ?></typ:ids>
						<typ:exSystemName><?php echo $const['application'] ?></typ:exSystemName>
					</typ:extId>
                    <typ:address>
						<typ:company><?php echo $member->member_name ?></typ:company>
                        <typ:city><?php echo $member->town ?></typ:city>
                        <typ:street><?php echo $member->street ?> <?php echo $member->street_number ?></typ:street>
                        <typ:zip><?php echo $member->zip_code ?></typ:zip>
						<typ:ico><?php echo $member->organization_identifier ?></typ:ico>
						<typ:dic><?php echo $member->vat_organization_identifier ?></typ:dic>
                    </typ:address>
                </adb:identity>
				<adb:phone><?php echo $member->phone ?></adb:phone>
				<adb:email><?php echo $member->email ?></adb:email>
<?php if ($member->variable_symbol != ''): ?>
                <adb:number>
                    <typ:numberRequested><?php echo $member->variable_symbol ?></typ:numberRequested>
                </adb:number>
<?php endif ?>
				<adb:note><?php echo $member->comment ?></adb:note>
            </adb:addressbookHeader>
        </adb:addressbook>
    </dat:dataPackItem>
<?php endforeach ?>

</dat:dataPack>
