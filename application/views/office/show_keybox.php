<h2><?php echo $headline ?></h2>
<br class="clear">
<?= $filter_form ?>
<br class="clear">
<?php echo html::anchor('office/add_key/', __('Add new key')) . " | " ?>
<?php echo html::anchor('office/show_all_keys/', __('Show table')) ?>
<br class="clear">
<br />

<div id="keybox">
    <? foreach($keys as $key_number => $k) :
        $class = $k->id ? ($k->borrowed ? 'inactive' : 'active') : 'disabled';
        ?>
        <div id="key-item" class='key-item'>
            <div id='key-img'><div class="<?= $class ?>"></div></div>
            <div id='key-number'><?= $key_number ?></div>
            <!-- <div id='key-whisper'>
                textsdsdsdsd
            </div> -->
        </div>
    <? endforeach ?>
</div>



<!-- JavaScript -->

<script type="text/javascript">

    $('#keybox').css('grid-template-columns', 'repeat(<?= $keybox_col_count ?>, 45px)');

    // $('.key-item').each(function(key, el){
    //     $(el).hover(
    //         function() { // Hover IN
    //             var whisper = $(this).children('#key-whisper');
    //             whisper.css('display', 'block');
    //         },
    //         function(){ // Hover out
    //             var whisper = $(this).children('#key-whisper');
    //             whisper.css('display', 'none');
    //         }
    //     )
    // });
    
</script>