<h2><?php echo $headline ?></h2>

<br/>
<?= isset($links) ? implode(' | ', $links) . "<br/><br/>" : '' ?>
<h3><?php echo __('Requests')?></h3>
<br />
<?= $grid ?>