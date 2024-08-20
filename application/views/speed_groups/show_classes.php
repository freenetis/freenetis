<h2><?php echo $headline ?></h2>
<br />

<?php

$parents = array();

foreach ($classes as $class_id => $class)
{
	if (in_array($class->parent, $parents))
	{
		while ($class->parent != $parents[count($parents) - 1])
		{
			?>
				</li>
			</ul>
			<?php

			array_pop($parents);
		}
	}
	else
	{
		$parents[] = $class->parent;

		?>
		<ul class="tree">
		<?php
	}
	

	?>
	<li>
		<div class="class<?php echo count($class->children) ? ' parent' : '' ?>">
			<div class="name"><?php echo $class->name ?></div>
			<div class="ceil"><?php echo callback::speed_class_ceil_field($class, 'u_ceil') ?></div>
			<div class="rate"><?php echo callback::speed_class_rate_field($class, 'u_rate') ?></div>
		</div>
	<?php echo !count($class->children) ? '</li>' : '' ?>
	<?php
}
?>
</ul>