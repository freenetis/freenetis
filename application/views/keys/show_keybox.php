<h2><?php echo $headline ?></h2>
<br class="clear">
<?= $filter_form ?>
<br class="clear">
<?php echo html::anchor('keys/add/', __('Add new key'), array('class' => 'popup_link')) ?>
<br class="clear">
<br />

<?php foreach ($keys as $sequence_id => $sequence) : ?>
<h3><?php echo $sequence->name ?></h3>
<div class="keybox" style="grid-template-columns: repeat(<?= $keybox_col_count ?>, 85px)">
    <? foreach($sequence->keys as $key_number => $k) :
        if ($k->id)
        {
            if ($k->borrowed)
            {
                $class = 'inactive';
                $title = __('Return key') . ' ' . $k->name;
                $url = url_lang::base().'keys/return/'.$k->id;
            }
            else
            {
                $class = 'active';
                $title = __('Borrow key') . ' ' . $k->name;
                $url = url_lang::base().'keys/borrow/'.$k->id;
            }
        }
        else
        {
            $class = 'disabled';
            $title = __('Add new key') . ' ' . $k->sequence_number;
            $url = url_lang::base().'keys/add/0/'.$sequence_id.'/'.$k->sequence_number;
        }
        ?>
        <a id="key-item-<?= $k->id ?>" class='key-item popup_link' title="<?= $title ?>" href="<?= $url ?>">
            <div id='key-img'><div class="<?= $class ?>"></div></div>
            <div id='key-number'><?= $k->sequence_number ?></div>
        </a>
    <? endforeach ?>
</div>
<? endforeach ?>