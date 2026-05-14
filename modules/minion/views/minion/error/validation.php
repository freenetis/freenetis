Parameter Errors:
<?php foreach ($errors as $parameter => $error): ?>
    <?php echo $parameter; ?> - <?php echo $error; ?> 
<?php endforeach; ?>

Run

    <?php echo $_SERVER['argv'][0]; ?> --task=<?php echo $task?> --help

for more help
