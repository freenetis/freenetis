<?php if (isset($submenu)): ?>
	<?php echo is_array($submenu) ? implode(' | ', $submenu) : $submenu; ?><br /><br />
<?php endif ?>

<?php
echo "<h2>$headline</h2>";

if (isset($status_message_info))
	echo '<br/><div class="status_message_info">'.$status_message_info.'</div>';

if (isset($link_back))
	echo "<br/>$link_back<br/>";

if (isset($description))
	echo '<p>' . (is_array($description) ? implode('<br />', $description) : $description) . '</p>';

if (isset($create))
	echo $create;

if (isset($form))
	echo "<br />$form<br />";

?>
<br/>

<?php if (isset($this->sections)): ?>

<ul class="tabs">
    <?php foreach ($this->sections as $url => $name): ?>
		<li <?php echo ($current == $url) ? ' class="current"' : '' ?>><?php echo html::anchor($url, $name) ?></li>
    <?php endforeach; ?>
</ul>
<div class="clear"/>
<?php endif ?>

<?php echo $table ?>
