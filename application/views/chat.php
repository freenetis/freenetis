<?php if($title) :?>
    <h3><?= $title ?></h3>
<?php endif ?>

<div class="chat-box">
    <div class="chat" id="chat">
        <?php foreach($items as $c) : ?>
            <?php if($right && $c->$right) : ?>
                <div class="chat-<?= $flip ? 'right' : 'left'?>">
                    <div class="chat-title"><?= $callbacks['title'] ? call_user_func($callbacks['title'], $c, $key_title) : $c->$key_title ?></div>
                        <p><?= $callbacks['text'] ? call_user_func($callbacks['text'], $c, $key_text) : $c->$key_text ?></p>
                    <div class="chat-date"><?=$callbacks['bottom'] ? call_user_func($callbacks['bottom'], $c, $key_bottom) : $c->$key_bottom ?></div>
                </div>
            <?php else : ?>
                <div class="chat-<?= $flip ? 'left' : 'right'?>">
                    <div class="chat-title"><?= $callbacks['title'] ? call_user_func($callbacks['title'], $c, $key_title) : $c->$key_title ?></div>
                        <p><?= $callbacks['text'] ? call_user_func($callbacks['text'], $c, $key_text) : $c->$key_text ?></p>
                    <div class="chat-date"><?=$callbacks['bottom'] ? call_user_func($callbacks['bottom'], $c, $key_bottom) : $c->$key_bottom ?></div>
                </div>  
            <?php endif ?>
        <?php endforeach ?>
    </div>
    <div class="chat-input">
        <div class="chat-input-row">
            <? if($active) : ?>
                <textarea rows="4" id="chat-input" type="text" placeholder="<?= __('Answer text') ?>..."></textarea>
                <div class="chat-btn">
                    <button id="chat-submit" title="<?= __("Send") ?>" type="submit"><?= html::image(['src' => url::base() . "media/images/icons/send_arrow.png"]) ?></button>
                </div>
            <? else: ?>
                <div style="width: 100%; padding: 0 5px">
                    <p style="text-align:right"><b>Nelze odpovídat na vyřešené požadavky</b></p>
                </div>
            <? endif ?>
        </div>
    </div>
</div>

<script>
    
    // Auto scroll down in chat
    function scroll_down()
    {
        var chat = $('#chat');

        var h = 0;
        $(chat).children().each(function(k,l)
        {
            h += $(l).height() + 20;
        });
        
        $(chat).animate({scrollTop: h}, 1000);
    }

    function sleep(ms) {
        return new Promise(resolve => setTimeout(resolve, ms));
    }

    // Submit chat form
    $('#chat-submit').on('click', async function()
    {
        if($(this).hasClass('inactive'))
        {
            return;
        }

        // Toggle button as inactive
        $(this).addClass('inactive');

        // Get input value
        var text = $('#chat-input').val();

        if(!text || text == '')
        {
            alert("<?= __('Message text cannot be empty.') ?>");
            $(this).removeClass('inactive');
            return;
        }

        // Create new message
        var msg = document.createElement('div');
        var msg_title = document.createElement('div');
        var msg_text = document.createElement('p');
        var msg_date = document.createElement('div');

        msg.classList.toggle('chat-right');
        msg_title.classList.toggle('chat-title');
        msg_date.classList.toggle('chat-date');

        msg_text.innerHTML = text;
        msg_date.innerHTML = "<?= __('Saving') . '...' ?>"

        msg.appendChild(msg_title);
        msg.appendChild(msg_text);
        msg.appendChild(msg_date);

        $(chat).append(msg);

        scroll_down();

        await sleep(1000);

        // Send to the server
        $.ajax({
            async: false,
            type: "POST",
            url: "<?= $json_target ?>",
            data: {
                text: text,
                as_customer: "<?= !$flip ? 1 : 0 ?>"
            },
            success: function(data) {
                data = JSON.parse(data);

                if(data.state)
                {
                    msg_title.innerHTML = data.username;
                    msg_date.innerHTML = data.datetime;

                    $('#chat-input').val('');
                }
                else
                {
                    msg_title.innerHTML = "<?= __("Not sent") ?>";
                    msg_date.innerHTML = "<?= __("Cannot send message") ?>";
                }
            },
            error: function(data){
                console.log(data);
                msg_title.innerHTML = "<?= __("Not sent") ?>";
                msg_date.innerHTML = "<?= __("Cannot send message") ?>";
            }
        })

        $(this).removeClass('inactive');
    });

    scroll_down();

</script>