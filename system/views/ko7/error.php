<?php
// Unique error identifier
$error_id = uniqid('error', false);

?>
<style type="text/css">
    #koseven_error { background: #ddd; font-size: 1em; font-family:sans-serif; text-align: left; color: #111; }
    #koseven_error h1,
    #koseven_error h2 { margin: 0; padding: 1em; font-size: 1em; font-weight: normal; background: #911; color: #fff; }
    #koseven_error h1 a,
    #koseven_error h2 a { color: #fff; }
    #koseven_error h2 { background: #222; }
    #koseven_error h3 { margin: 0; padding: 0.4em 0 0; font-size: 1em; font-weight: normal; }
    #koseven_error p { margin: 0; padding: 0.2em 0; }
    #koseven_error a { color: #1b323b; }
    #koseven_error pre { overflow: auto; white-space: pre-wrap; }
    #koseven_error table { width: 100%; display: block; margin: 0 0 0.4em; padding: 0; border-collapse: collapse; background: #fff; }
    #koseven_error table td { border: solid 1px #ddd; text-align: left; vertical-align: top; padding: 0.4em; }
    #koseven_error div.content { padding: 0.4em 1em 1em; overflow: hidden; }
    #koseven_error pre.source { margin: 0 0 1em; padding: 0.4em; background: #fff; border: dotted 1px #b7c680; line-height: 1.2em; }
    #koseven_error pre.source span.line { display: block; }
    #koseven_error pre.source span.highlight { background: #f0eb96; }
    #koseven_error pre.source span.line span.number { color: #666; }
    #koseven_error ol.trace { display: block; margin: 0 0 0 2em; padding: 0; list-style: decimal; }
    #koseven_error ol.trace li { margin: 0; padding: 0; }
    .js .collapsed { display: none; }
    #wrap {width:600px;margin:2em auto;padding:0.5em 1em;background:#fff;border:solid 1px #ddd;border-bottom:solid 2px #aaa;}
</style>
<script type="text/javascript">
    document.documentElement.className = document.documentElement.className + ' js';
    function toggle(elem)
    {
	    let display;
	    elem = document.getElementById(elem);

	    if (elem.style && elem.style['display'])
	    // Only works with the "style" attr
	    display = elem.style['display'];
	    else if (elem.currentStyle)
	    // For MSIE, naturally
            display = elem.currentStyle['display'];
	    else if (window.getComputedStyle)
	    // For most other browsers
            display = document.defaultView.getComputedStyle(elem, null).getPropertyValue('display');

	    // Toggle the state of the "display" style
	    elem.style.display = display === 'block' ? 'none' : 'block';
	    return false;
    }
</script>
<html lang="en-US">
    <body>
        <div id="koseven_error">
        <div id="wrap">
            <h1><?php echo KO7::lang('core.Server error'); ?></h1>
            <p><?php echo KO7::lang('core.Please report this error as bug using form below') ?>:</p>
            <form action="<?php echo url_lang::base(); ?>email/send_email_to_developers" class="form" method="post" style="margin-bottom: 20px">
                <table cellspacing="4" class="form" style="background: #F1F1F1">
                    <tr>
                        <td><label for="uname"><?php  echo url_lang::lang('texts.Your name') ?>:</label></td>
                        <td><input type="text" name="uname" class="required" /></td>
                    </tr>
                    <tr>
                        <td><label for="uemail"><?php echo url_lang::lang('texts.Your email') ?>:</label></td>
                        <td><input type="text" name="uemail" class="required email" /></td>
                    </tr>
                    <tr>
                        <td><label for="ename"><?php echo url_lang::lang('texts.Name of error') ?>:</label></td>
                        <td><input type="text" name="ename" class="required" /></td>
                    </tr>
                    <tr>
                        <td><label for="udescription"><?php echo url_lang::lang('texts.Description') ?>:</label></td>
                        <td><textarea cols="80" rows="20"name="udescription"  class="required" style="width: 380px; height: 100px;"><?php echo url_lang::lang('texts.Describe what you have been doing, when the error came out') ?>...</textarea></td>
                    </tr>
                    <tr>
                        <td></td>
                        <td><input type="submit" value="<?php echo KO7::lang('core.Send error report') ?>" /></td>
                    </tr>
                    <input type="hidden" name="line" value="<?php echo ($line ? $line : -1); ?>" />
                    <input type="hidden" name="file" value="<?php echo ($file ? $file : -1); ?>" />
                    <input type="hidden" name="url" value="<?php echo url_lang::current() ?>" />
                    <input type="hidden" name="error" value="<?php echo htmlspecialchars($message) ?>" />
                    <input type="hidden" name="detail" value="<?php echo htmlspecialchars(KO7::lang('core.error_message', $line, $file)) ?>" />
                    <input type="hidden" name="trace" value="<?php echo htmlspecialchars(Debug::source($file, $line)); ?>" />
                    <input type="hidden" name="message" value="<?php echo (isset($message)) ? $message : '' ?>" />
                </table>
            </form>
        </div>

            <h1>
                <span class="type">
                    <?php echo $class ?> [ <?php echo $code ?> ]:
                </span>
                <span class="message">
                    <?php echo htmlspecialchars( (string) $message, ENT_QUOTES | ENT_IGNORE, KO7::$charset, TRUE); ?>
                </span>
            </h1>
            <div id="<?php echo $error_id ?>" class="content">
                <p>
                    <span class="file">
                        <?php echo Debug::path($file) ?> [ <?php echo $line ?> ]
                    </span>
                </p>
                <?php echo Debug::source($file, $line) ?>
                <ol class="trace">
                <?php foreach (Debug::trace($trace) as $i => $step): ?>
                    <li>
                        <p>
                            <span class="file">
                                <?php if ($step['file']): $source_id = $error_id.'source'.$i; ?>
                                    <a href="#<?php echo $source_id ?>" onclick="return toggle('<?php echo $source_id ?>')">
                                        <?php echo Debug::path($step['file']) ?> [ <?php echo $step['line'] ?> ]
                                    </a>
                                <?php else: ?>
                                    {<?php echo I18n::get('PHP internal call') ?>}
                                <?php endif ?>
                            </span>
                            &raquo;
                            <?php echo $step['function'] ?>(
                                <?php if ($step['args']): $args_id = $error_id.'args'.$i; ?>
                                    <a href="#<?php echo $args_id ?>" onclick="return toggle('<?php echo $args_id ?>')">
                                        <?php echo I18n::get('arguments') ?>
                                    </a>
                                <?php endif ?>
                            )
                        </p>
                        <?php if (isset($args_id)): ?>
                            <div id="<?php echo $args_id ?>" class="collapsed">
                                <table cellspacing="0">
                                <?php foreach ($step['args'] as $name => $arg): ?>
                                    <tr>
                                        <td><code><?php echo $name ?></code></td>
                                        <td><pre><?php echo Debug::dump($arg) ?></pre></td>
                                    </tr>
                                <?php endforeach ?>
                                </table>
                            </div>
                        <?php endif ?>
                        <?php if (isset($source_id)): ?>
                            <pre id="<?php echo $source_id ?>" class="source collapsed">
                                <code><?php echo $step['source'] ?></code>
                            </pre>
                        <?php endif ?>
                    </li>
                    <?php unset($args_id, $source_id); ?>
                <?php endforeach ?>
                </ol>
            </div>
            <h2>
                <a href="#<?php echo $env_id = $error_id.'environment' ?>" onclick="return toggle('<?php echo $env_id ?>')">
                    <?php echo I18n::get('Environment') ?>
                </a>
            </h2>
            <div id="<?php echo $env_id ?>" class="content collapsed">
                <?php $included = get_included_files() ?>
                <h3>
                    <a href="#<?php echo $env_id = $error_id.'environment_included' ?>" onclick="return toggle('<?php echo $env_id ?>')"><?php echo I18n::get('Included files') ?></a>
                    (<?php echo count($included) ?>)
                </h3>
                <div id="<?php echo $env_id ?>" class="collapsed">
                    <table cellspacing="0">
                        <?php foreach ($included as $file): ?>
                        <tr>
                            <td><code><?php echo Debug::path($file) ?></code></td>
                        </tr>
                        <?php endforeach ?>
                    </table>
                </div>
                <?php $included = get_loaded_extensions() ?>
                <h3>
                    <a href="#<?php echo $env_id = $error_id.'environment_loaded' ?>" onclick="return toggle('<?php echo $env_id ?>')"><?php echo I18n::get('Loaded extensions') ?></a>
                    (<?php echo count($included) ?>)
                </h3>
                <div id="<?php echo $env_id ?>" class="collapsed">
                    <table cellspacing="0">
                        <?php foreach ($included as $file): ?>
                        <tr>
                            <td><code><?php echo Debug::path($file) ?></code></td>
                        </tr>
                        <?php endforeach ?>
                    </table>
                </div>
                <?php foreach (['_SESSION', '_GET', '_POST', '_FILES', '_COOKIE', '_SERVER'] as $var): ?>
                    <?php if (empty($GLOBALS[$var]) OR ! is_array($GLOBALS[$var])) continue ?>
                    <h3>
                        <a href="#<?php echo $env_id = $error_id.'environment'.strtolower($var) ?>" onclick="return toggle('<?php echo $env_id ?>')">$<?php echo $var ?></a>
                    </h3>
                    <div id="<?php echo $env_id ?>" class="collapsed">
                        <table cellspacing="0">
                            <?php foreach ($GLOBALS[$var] as $key => $value): ?>
                            <tr>
                                <td><code><?php echo htmlspecialchars( (string) $key, ENT_QUOTES, KO7::$charset, TRUE); ?></code></td>
                                <td><pre><?php echo Debug::dump($value) ?></pre></td>
                            </tr>
                            <?php endforeach ?>
                        </table>
                    </div>
                <?php endforeach ?>
            </div>
        </div>
    </body>
</html>
