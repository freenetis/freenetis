<h2><?php echo $cloud->name ?></h2>
<?php
	implode(' | ', $links);
?>

<br /><br />

<h3><?php echo __('Subnets') ?></h3>
<?php echo $subnets ?>

<br />

<h3><?php echo __('Admins') ?></h3>
<?php echo $admins ?>
