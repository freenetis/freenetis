<h2><?php echo $headline ?></h2>

<br/>
<?php echo $form ?>
<br/>

<?php echo $filter_form ?><br/>

<p>
	<?php echo __('Total count of invoices') ?>:
	<b><?php echo number_format($total_count, 0, ',', ' ') ?></b>
</p>

<p>
	<?php echo __('Total amount') ?>:
	<b>
		<?php echo number_format($total_amount, 2, ',', ' ') ?>
		<?php echo Settings::get('currency') ?>
	</b>
</p>

<br/>

<?php echo $table ?>
