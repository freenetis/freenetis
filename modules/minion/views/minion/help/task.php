
Usage
=======
<?php echo $_SERVER['argv'][0]; ?> --task=<?php echo $task; ?> <?php foreach($options as $option) echo "[--{$option}=value] "; ?>

Details
=======
<?php foreach($tags as $tag_name => $tag_content): ?>
<?php echo ucfirst($tag_name) ?>: <?php echo $tag_content ?>

<?php endforeach; ?>

Description
===========
<?php echo $description; ?>
