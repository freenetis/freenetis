<h2><?php echo $title ?></h2>
<br />

<?= $filter_form ?>

<?= implode(" | ", $links) ?>

<br /><br />
<div id="google_map_street_view"></div>
<div id="google_map" data-init-coords='<?= json_encode($init_coordinates) ?>'></div>
