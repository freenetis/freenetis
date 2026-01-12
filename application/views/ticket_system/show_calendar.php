<head>
    <style>
        * {
	        box-sizing: border-box;
        }
        html {
            height: 100%;
            background-color: var(--dhx-sample-background-secondary);
        }
        body {
            margin: 0;
            padding: 0;
            font-family: var(--dhx-sample-font-family);
            height: 100%;
        }
        h1,h2,h3,h4,h5 {
            color: var(--dhx-sample-font-color);
            font-weight: 500;
        }
    </style>
</head>

<!-- TICKET DETAIL WINDOW -->
<div class="dhx_cal_light dhx_cal_light_wide no-padding" id="c-event-detail-popup">
    <!-- HEADING -->
    <div class="dhx_cal_ltitle no-margin" role="heading">
        <span class="dhx_mark">&nbsp;</span>
        <span class="dhx_time" id="clbd-head-time">ID</span>
        <span class="dhx_title" id="clbd-head-text">TITLE</span>
    </div>
    <!-- MAIN CONTENT -->
    <div class="clbd-main-content"> 
        <!-- BASIC INFO -->
        <div class="clbd-main-content-1">
            <div style="display:flex;flex-direction:column;justify-content:space-between; height:500px;">
                <div>
                    <div class="clbd-mc2-title"><?= __("Detail") ?></div>
                    <div class="clbd-mc1-content">
                        <table class="clbd-main-content-1-table">
                            <tr>
                                <th>ID</th>
                                <td id="clbd-tab-id"></td>
                            </tr>
                            <tr>
                                <th><?= __("Name") ?></th>
                                <td id="clbd-tab-name"></td>
                            </tr>
                            <tr>
                                <th><?= __("Address") ?></th>
                                <td id="clbd-tab-address"></td>
                            </tr>
                            <tr>
                                <th><?= __("Subject") ?></th>
                                <td id="clbd-tab-subject"></td>
                            </tr>
                            <tr>
                                <th><?= __("Type") ?></th>
                                <td id="clbd-tab-type"></td>
                            </tr>
                            <tr>
                                <th><?= __("State") ?></th>
                                <td id="clbd-tab-state"></td>
                            </tr>
                            <tr>
                                <th><?= __("Comment") ?></th>
                                <td id="clbd-tab-comment"></td>
                            </tr>
                            <tr>
                                <th><?= __("Added by") ?></th>
                                <td id="clbd-tab-author"></td>
                            </tr>
                            <tr>
                                <th><?= __("Created") ?></th>
                                <td id="clbd-tab-create"></td>
                            </tr>
                            <tr>
                                <th><?= __("Planned") ?></th>
                                <td style="display: flex; flex-direction:row;justify-content: flex-start;">
                                    <div id="clbd-tab-planned-from"></div>&nbsp;&nbsp;-&nbsp;&nbsp;
                                    <div id="clbd-tab-planned-to"></div>
                                </td>
                            </tr>
                            <tr>
                                <th><?= __("Agreed") ?></th>
                                <td id="clbd-tab-agreed"></td>
                            </tr>
                            <tr>
                                <th><?= __("Done") ?>
                                </th>
                                <td id="clbd-tab-done"></td>
                            </tr>
                        </table>
                    </div>
                </div>
                <div class="clbd-mc1-buttons">
                    <div role="button" aria-label="<?=__('Open ticket') ?>" id="c-detail-go" tabindex="0" data-action="dhx_save_btn" class="dhx_btn_set dhx_right_btn_set dhx_save_btn_set" style="float:right;">
                        <div class="dhx_save_btn"></div>
                        <div class="btn-text"><?= __('Open ticket') ?></div>
                    </div>
                    <div role="button" aria-label="<?=__('Edit') ?>" id="c-detail-edit" tabindex="0" data-action="dhx_edit_btn" class="dhx_btn_set dhx_right_btn_set dhx_save_btn_set" style="float:right;">
                        <div class="dhx_save_btn"></div>
                        <div  class="btn-text"><?= __('Edit') ?></div>
                    </div>
                    <div role="button" aria-label="<?= __('Close') ?>" id="c-detail-close" tabindex="0" data-action="dhx_cancel_btn" class="dhx_btn_set dhx_right_btn_set dhx_cancel_btn_set no-margin" style="float:right;">
                        <div class="dhx_cancel_btn"></div>
                        <div class="btn-text"><?= __('Close') ?></div>
                    </div>
                </div>
            </div>
        </div>
        <!-- COMMENTS/CHANGES -->
        <div class="clbd-main-content-2">
            <div class="clbd-mc2-title"><?= __("Activity") ?></div>
            <div class="clbd-mc2-content">
                <div class="clbd-mc2-item">
                    <!-- <div class="clbd-mc2-item-title">
                        <div><b>Jakub Juračka:</b> Komentář</div>
                        <div>14. 1. 2024 13:51</div>
                    </div>
                    <div class="clbd-mc2-item-comment">
                        Toto je komentář k tomu, co se naposledy dělalo a nebo co se teprve bude dělat.
                    </div>
                </div>
                <div class="clbd-mc2-item">
                    <div class="clbd-mc2-item-title">
                        <div><b>Jakub Juračka:</b> Změna stavu</div>
                        <div>14. 1. 2024 13:51</div>
                    </div>
                    <div class="clbd-mc2-item-comment">
                        <p><b>Stav</b>: Čeká se =&gt; Domluveno</p><p><b>Domluveno na</b>: [Prázdný] =&gt; 2024-01-14 10:30</p><p><b>Datum dokončení</b>: 2023-11-12 00:00:00 =&gt; [Prázdný]</p>
                    </div> -->
                    Momentálně nedostupné...
                </div>
            </div>
            <!-- <div class="clbd-mc2-form">
                <input type="text" name="comment" placeholder="<?= __("Add comment") ?>..."/>
                <button id="clbd-mc2-add-comment" class="chat__conversation-panel__button panel-item btn-icon send-message-button">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-reactid="1036">
                    <line x1="22" y1="2" x2="11" y2="13"></line>
                    <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                    </svg>
                </button>
            </div> -->
        </div>
    </div>
</div>

<!-- TICKET EDIT WINDOW -->
<div class="dhx_cal_light dhx_cal_light_wide" id="c-event-edit-popup">
    <!-- HEADING -->
    <div class="dhx_cal_ltitle" role="heading">
        <span class="dhx_mark">&nbsp;</span>
        <span class="dhx_time" id="clb-head-time">TIME</span>
        <span class="dhx_title" id="clb-head-text">TITLE</span>
    </div>
    <div class="dhx_cal_larea">
        <div class="dhx_wrap_section row" id="clb-state-parent">
            <div id="clb-state-n" class="dhx_cal_lsection row-r">
                <label for="clb-state-name"><?= __("State") ?></label>
            </div>
            <div style="font-size:12px; padding: 0 0 0 10px !important;" class=" dhx_section_time">
                <select class="dhx_lightbox_month_select no-margin" aria-label="State" id="clb_state_select">
                    <?php foreach(Ticket_Model::get_all_ticket_states() as $key => $state) : ?>
                        <option value="<?=$key?>"><?= __($state) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
        </div>
        <!-- PLANNED DATE  -->
        <div class="dhx_wrap_section row" id="clb-planned-to-parent">
            <div id="area_1705229466079" class="dhx_cal_lsection row-r">
                <label for="input_1705229466081"><?= __('Planned') ?></label>
            </div>
            <div style="padding: 0 0 0 10px !important; font-size:12px;" class="dhx_section_time row">
                <input placeholder="dd. mm. yyyy - dd. mm. yyyy" type="text" class="date-input" id="clb-planned" style="width: 200px;" readonly/>
            </div>
        </div>
        <!-- AGREED DATE  -->
        <div class="dhx_wrap_section row" id="clb-agreed-parent">
            <div id="area_1705229466079" class="dhx_cal_lsection row-r">
                <label for="input_1705229466081"><?= __('Agreed on') ?></label>
            </div>
            <div style="padding: 0 0 0 10px !important; font-size:12px;" class="dhx_section_time row">
                <input placeholder="dd. mm. yyyy HH:MM" type="text" class="date-input" id="clb-agreed" style="width: 200px;" readonly/>
            </div>
        </div>
        <!-- WAITING  -->
        <div class="dhx_wrap_section row" id="clb-auto-close-parent">
            <div id="area_1705229466079" class="dhx_cal_lsection row-r">
                <label for="input_1705229466081"><?= __('auto-close') ?></label>
            </div>
            <div style="padding: 0 0 0 10px !important; font-size:12px;" class="dhx_section_time row">
                <input placeholder="dd. mm. yyyy" type="text" class="date-input" id="clb-auto-close" style="width: 200px;" readonly/>
            </div>
        </div>
        <!-- DONE -->
        <div class="dhx_wrap_section row" id="clb-done-parent">
            <div id="area_1705229466079" class="dhx_cal_lsection row-r">
                <label for="input_1705229466081"><?= __('Done') ?></label>
            </div>
            <div style="padding: 0 0 0 10px !important; font-size:12px;" class="dhx_section_time row">
                <input placeholder="dd. mm. yyyy HH:MM" type="text" class="date-input" id="clb-done" style="width: 200px;" readonly/>
            </div>
        </div>
        <!-- DURATION -->
        <div class="dhx_wrap_section row" id="clb-duration-parent">
            <div id="area_1705229466079" class="dhx_cal_lsection row-r">
                <label for="input_1705229466081"><?= __('Duration') ?></label>
            </div>
            <div style="font-size:12px; padding: 0 0 0 10px !important;" class="dhx_section_time ">
                <select class="dhx_lightbox_time_select no-margin" aria-label="Hour minute" id="clb-duration-time">
                    <?php foreach(range(0,8) as $h): ?>
                        <?php foreach(range(0,45,15) as $m): ?>
                            <?php $m = $m < 10 ? '0'.$m : $m; ?>
                            <option value="<?= $h . ":" . $m ?>" <?= $h == 2 && $m == 0 ? 'selected' : '' ?>><?= $h . ':' . $m ?></option>
                        <?php endforeach ?>
                    <?php endforeach ?>
                </select>
            </div>
        </div>
        <!-- PRIORITY -->
        <div class="dhx_wrap_section row">
            <div id="area_1705229466079" class="dhx_cal_lsection row-r">
                <label for="input_1705229466081"><?= __('Priority') ?></label>
            </div>
            <div style="font-size:12px; padding: 0 0 0 10px !important;" class="dhx_section_time">
                <select class="dhx_lightbox_month_select no-margin" aria-label="State" id="clb-priority">
                    <?php foreach(Ticket_Model::get_all_ticket_priorities() as $key => $pr) : ?>
                        <option value="<?=$key?>"><?= __($pr) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
        </div>
        <!-- EDIT COMMENT -->
        <div class="dhx_wrap_section row">
            <div id="area_1705229466078" class="dhx_cal_lsection">
                <label for="clb-comment"><?= __('Comment') ?></label>
            </div>
            <div class="dhx_cal_ltext no-margin" style="height:64px; width: 75%; padding: 0 0 0 10px !important;">
                <textarea id="clb-comment" spellcheck="true"></textarea>
            </div>
        </div>

        <div role="button" aria-label="<?=__('Save') ?>" id="c-edit-save" tabindex="0" data-action="dhx_save_btn" class="dhx_btn_set dhx_right_btn_set dhx_save_btn_set" style="float:right;">
            <div class="dhx_save_btn"></div>
            <div  class="btn-text"><?= __('Save') ?></div>
        </div>
        <div role="button" aria-label="<?= __('Back') ?>" id="c-edit-cancel" tabindex="0" data-action="dhx_cancel_btn" class="dhx_btn_set dhx_right_btn_set dhx_cancel_btn_set" style="float:right;">
            <div class="dhx_cancel_btn"></div>
            <div  class="btn-text"><?= __('Back') ?></div>
        </div>
    </div>
</div>

<h2><?php echo $headline ?></h2>
<!-- <?= $filter_form ?> -->
<br class="clear">
<?php echo html::anchor('ticket_system/add/', __('Add new ticket')) . " | " ?>
<?php echo html::anchor('ticket_system/show_all/', __('Show table')) ?>
<br class="clear">
<br />

<div id="scheduler_here" class="dhx_cal_container" style='width:100%; height:800px;'> 
    <div class="dhx_cal_navline"> 
        <div class="dhx_cal_prev_button">&nbsp;</div> 
        <div class="dhx_cal_next_button">&nbsp;</div> 
        <div class="dhx_cal_today_button"></div> 
        <div class="dhx_cal_date"></div> 
        <!-- <div class="dhx_cal_tab" name="agenda_tab" style="right:280px;"></div> -->
        <div class="dhx_cal_tab" name="day_tab"></div> 
        <div class="dhx_cal_tab" name="week_tab"></div> 
        <div class="dhx_cal_tab" name="month_tab"></div> 
        <!-- <div class="dhx_cal_tab" name="plan_tab"></div>  -->
    </div> 
    <div class="dhx_cal_header"></div> 
    <div class="dhx_cal_data"></div> 
</div> 

<div class="calendar-legend">
    <?php foreach(Ticket_Model::$ticket_colors as $state => $color) : ?>
    <div class="c-leg-item">
        <div class="c-leg-item-color" style="border-color: <?= $color ?>;"></div>
        <div class="c-leg-item-text">
            <?= Ticket_Model::get_ticket_state($state) ?>
        </div>
    </div>
    <?php endforeach ?>
</div>

<script>
    // Locale for calendar - datetime picker
    const cs = {
        // short names of months
        monthsShort: ["<?= __("Jan") ?>", "<?= __("Feb") ?>", "<?= __("Mar") ?>", "<?= __("Apr") ?>", "<?= __("May_") ?>", "<?= __("Jun") ?>", 
                "<?= __("Jul") ?>", "<?= __("Aug") ?>", "<?= __("Sep") ?>", "<?= __("Oct") ?>", "<?= __("Nov") ?>", "<?= __("Dec") ?>"],
        // full names of months
        months: ["<?= __("January") ?>", "<?= __("February") ?>", "<?= __("March") ?>", "<?= __("April") ?>", "<?= __("May") ?>", "<?= __("June") ?>", 
                "<?= __("July") ?>", "<?= __("August") ?>", "<?= __("September") ?>", "<?= __("October") ?>", "<?= __("November") ?>", "<?= __("December") ?>"],
        // short names of days
        daysShort: ['<?= __("Sun")?>', '<?= __("Mon")?>', '<?= __("Tue")?>', '<?= __("Wed")?>', '<?= __("Thu")?>', '<?= __("Fri")?>', '<?= __("Sat")?>'],
        // full names of days
        days: ["<?= __("Sunday") ?>", "<?= __("Monday") ?>", "<?= __("Tuesday") ?>", "<?= __("Wednesday") ?>", "<?= __("Thursday") ?>", 
                    "<?= __("Friday") ?>", "<?= __("Saturday") ?>"]
    };

    dhx.i18n.setLocale("calendar", cs);

    scheduler.i18n.setLocale("cs");
    // scheduler.locale.labels.plan_tab="Plánovač";

    let today = new Date();

    // Basic settings
    var settings = {
        long_time_width: 105,
        short_time_width: 45,
        customer_name_width: 120, 
        calendar: {
            active: "",
            datetime_picker_setting: 
            {
                dateFormat: "%d.%m.%Y %H:%i",
                weekStart: "monday",
                timePicker: true,
                timeFormat: 24,
                mark: function(date) {
                    if (date.toDateString() == today.toDateString()) {
                        return "highlight-date";
                    }
                },
            },
            date_picker_setting: 
            {
                dateFormat: "%d.%m.%Y",
                weekStart: "monday",
                mark: function(date) {
                    if (date.toDateString() == today.toDateString()) {
                        return "highlight-date";
                    }
                },
            },
            daterange_picker_setting: 
            {
                dateFormat: "%d.%m.%Y",
                weekStart: "monday",
                range: true,
                mark: function(date) {
                    if (date.toDateString() == today.toDateString()) {
                        return "highlight-date";
                    }
                },
            },
            popups: {},
            pickers: {},
            date_picker_ids: ["clb-auto-close"],
            datetime_picker_ids: ["clb-done", "clb-agreed"],
            daterange_picker_ids: ["clb-planned"],
        }
    };
        
    // Disable adding events by mouse draging
    scheduler.config.drag_create = false;

    // Do not show more then 5 events for month
    scheduler.config.max_month_events = 4;

    // After click on day, show day detail
    scheduler.config.active_link_view = "day";

    // Plugins
    scheduler.plugins({
        // agenda_view: true
        active_links: true // Clink on day shows day detail
    });

    //the scheduler will display the current day scrolled to the current time initially
    scheduler.config.scroll_hour = 6;
    scheduler.config.time_step = 15;
    scheduler.config.dblclick_create = false;

    scheduler.init('scheduler_here', new Date(), "day");

    // Dynamic loading of events
    scheduler.setLoadMode("day"); 

    scheduler.date.plan_start = function(date) {
        return scheduler.date.week_start(date);//
    }

    scheduler.date.get_plan_end=function(start_date){ 
        return scheduler.date.add(start_date,5,"day"); 
    }

    scheduler.date.add_plan=function(date,inc){ 
        return scheduler.date.add(date,inc*7,"day");
    }

    scheduler.templates.event_bar_text = function(start,end,event){
        return event.subject ? event.subject : (event.text ? event.text : event.type);
    };

    scheduler.templates.plan_date = scheduler.templates.week_date;
    scheduler.templates.plan_scale_date = scheduler.templates.week_scale_date;

    // Add params for filtering out some events
    scheduler.load("<?= url_lang::base() ?>json/calendar_tickets");

    // Change "SHOW MORE" HTML
    scheduler.templates.month_events_link = function(date, count){
        return "<div class='c-event-show-more'>...<?= __('Show more') ?> (" + (count-4) + ")</div>";
    }

    // Custom event UI
    scheduler.templates.event_class = function(start, end, event) {
        return "calendar-event";
    };

    // Change edit icons
    scheduler.config.icons_select = [
        "icon_details",
        "icon_schedule",
    ];

    scheduler.locale.labels.icon_schedule = "Změna stavu";
    scheduler.locale.labels.icon_edit = "Upravit tiket";

    scheduler._click.buttons.schedule = function(id){
        scheduler.showLightbox(id, TYPE_EDIT);
    };


    // Change double-click event (content edit)
    scheduler.attachEvent("onDblClick", function (id, e){
        // Show edit window 
        scheduler.showLightbox(id);
        return false;
    })

    // Disable clicking out of events
    scheduler.attachEvent("onEmptyClick", function (date, e){
        return false;
    })

    // Add logic for drag and drop
    scheduler.attachEvent("onBeforeEventChanged", async function(ev, e, is_new, original)
    {
        // Save new datetime
        data = ev;

        // If not agreed state, do not allow
        if(ev.state_id != "<?= Ticket_Model::STATE_AGREED ?>")
        {
            ev.start_date = original.start_date;
            ev.end_date = original.end_date;
            scheduler.message("<?= __('Error - cannot update time of a non-agreed tickets.') ?>", type="error");
            return false;
        }

        // Change date style
        let start = ev.start_date;
        let end = ev.end_date;

        let diff = Math.abs(end - start);
        let hours = parseInt(diff/(1000*60*60));
        let minutes = parseInt(diff/(1000*60)) % 60;
        let duration = hours < 24 ? hours + ":" + minutes : "02:00";

        data.agreed_date = start.getFullYear() + "-" + (start.getMonth()+1) + "-" + start.getDate() + " " +
                start.getHours() + ":" + start.getMinutes();
        data.duration = duration;

        // Send to the remote server
        let success = true;
        await $.ajax({
            url: "<?= url_lang::base() ?>json/change_ticket_state",
            type: "POST",
            data: data,
            success: function(response, textStatus, xhr) {
            },
            complete: function(xhr, textStatus) {
                success = xhr.status == 200;
            } 
        });

        if(success)
        {
            scheduler.message("<?= __('Saved') ?>", type="info");
            return true;
        }

        ev.start_date = original.start_date;
        ev.end_date = original.end_date;
        scheduler.message("<?= __('Error - cannot update ticket time') ?>", type="error");
        return false;
    });

    
    // Init popups for date/datetime pickers
    settings.calendar.date_picker_ids.forEach(function(id, index){
        let el = document.getElementById(id);
        // Create popup
        settings.calendar.popups[id] = new dhx.Popup();
        // Create picker
        settings.calendar.pickers[id] = new dhx.Calendar(null, settings.calendar.date_picker_setting);
        settings.calendar.popups[id].attach(settings.calendar.pickers[id]);
        el.addEventListener("click", function() {
            settings.calendar.popups[id].show(el);
            settings.calendar.active = id;
        });
    });

    settings.calendar.daterange_picker_ids.forEach(function(id, index){
        let el = document.getElementById(id);
        // Create popup
        settings.calendar.popups[id] = new dhx.Popup();
        // Create picker
        settings.calendar.pickers[id] = new dhx.Calendar(null, settings.calendar.daterange_picker_setting);
        settings.calendar.popups[id].attach(settings.calendar.pickers[id]);
        el.addEventListener("click", function() {
            settings.calendar.popups[id].show(el);
            settings.calendar.active = id;
        });
    });

    settings.calendar.datetime_picker_ids.forEach(function(id, index){
        let el = document.getElementById(id);
        // Create popup
        settings.calendar.popups[id] = new dhx.Popup();
        // Create picker
        settings.calendar.pickers[id] = new dhx.Calendar(null, settings.calendar.datetime_picker_setting);
        settings.calendar.popups[id].attach(settings.calendar.pickers[id]);
        el.addEventListener("click", function() {
            settings.calendar.popups[id].show(el);
            settings.calendar.active = id;
        });
    });

    // Hide picker after date select
    Object.keys(settings.calendar.pickers).forEach(key => {
        let id = key;
        let picker = settings.calendar.pickers[id];

        picker.events.on("change", function()
        {
            // Is datetime?
            if(settings.calendar.datetime_picker_ids.includes(id))
            {
                $('#' + settings.calendar.active).val(picker.getValue());
                return; // Do not hide
            }
            // Is date picker?
            else if(settings.calendar.date_picker_ids.includes(id))
            {
                $('#' + settings.calendar.active).val(picker.getValue());
            }
            // IS range picker?
            else
            {
                let val = picker.getValue();
                if(val.length < 2)
                    return;
                $('#' + settings.calendar.active).val(val[0] + " - " + val[1]);
                return;
            }
            Object.values(settings.calendar.popups).forEach(val => {
                val.hide();
            });
        });

        
    });

    scheduler.renderEvent = function(container, ev) {
        var container_width = container.style.width; // e.g. "105px"

        var is_done = (ev.state_id == '<?= Ticket_Model::STATE_DONE ?>' || ev.state_id == '<?= Ticket_Model::STATE_FOR_INVOICING ?>' || 
                        ev.state_id == '<?= Ticket_Model::STATE_MAKE_CONTRACT ?>' || ev.state_id == '<?= Ticket_Model::STATE_IN_PROGRESS ?>');
    
        // move section
        var html = "<div class='" + (is_done ? '' : "dhx_event_move c-event-move") + "' style='width: " + 
        container_width + "'></div>";

        var mode = scheduler.getState().mode;
        var isDay = mode == 'day';
        var isWeek = mode == "week";
        var subject = String(ev.subject);
        var type = String(ev.type);

        var title = ev.subject ? ev.subject : ev.type;
        
        var shortTime = "<div class='c-event-date' style='width: " + settings.short_time_width + "px'>" +
            scheduler.templates.event_date(ev.start_date) + "</div>";

        var longTime = "<div class='c-event-date' style='width: " + settings.long_time_width + "px'>" +
                scheduler.templates.event_header(ev.start_date, ev.end_date, ev) +
                "</div>";

        // Very small event detail - show just basic info
        if(parseInt(container_width) < 100)
        {
            // container for event's content
            html += "<div class='c-event-header-short' >";
            html += "<span class='c-event-date' style='background-color:" + ev.color + ";'>";
            html += scheduler.templates.event_date(ev.start_date) + "</span>";

            // displaying event's title
            html += "<span class='c-event-title'>" + title + "</span></div>";

            html += "<div class='c-event-body'></div>";
        }
        // Bigger details
        else if(parseInt(container_width) >= 100)
        {
            html+= "<div class='c-event-header' style='background-color:" + ev.color + ";'>";

            // HEADER - FIRST ROW
            // Can time + name fit to the window?
            if(parseInt(container_width) >= settings.customer_name_width + settings.short_time_width)
            {
                if(parseInt(container_width) >= settings.customer_name_width + settings.long_time_width && 
                    !is_done)
                {
                    html += longTime
                }
                else
                {
                    html += shortTime
                }
                // Add contact name
                if(ev.contact && ev.contact.name)
                    html += "<div class='c-event-name'>" + ev.contact.name + "</div>";
            }
            // If not, show just time
            else
            {
                html += longTime;
            }

            html += "</div>";

            html += "<div class='c-event-header' >";
            // Add ticket title
            html += "<div class='c-event-title'>" + title + "</div>";
            // Add address
            // Do not add address to the small boxes
            if(parseInt(container_width) > 180)
                html += '<div class="c-event-address">' + (ev.contact && ev.contact.short_address ? ev.contact.short_address : "") + '</div>'
            html += '</div>'

            // displaying event's text
            html += "<div class='c-event-body' >" + scheduler.templates.event_text(ev.start_date,ev.end_date,ev)+
                "</div>";
        }
    
        // resize section
        html += "<div class='" + (is_done ? '' : "dhx_event_resize c-event-resize") + "' style='width: " +
            container_width + "'><div></div></div>";
    
        container.innerHTML = html;
        return true; //required, true - to display a custom form, false - the default form
    };

    var edit_form = document.getElementById("c-event-edit-popup");
    var detail_form = document.getElementById("c-event-detail-popup");

    // Lightbox used as a ticket detail 
    var opened_ticket_id = null;
    TYPE_EDIT = 1
    TYPE_DETAIL = 2;
    scheduler.showLightbox = function(id, type=TYPE_DETAIL){
        opened_ticket_id = null;
        scheduler.hideLightbox();

        var ev = scheduler.getEvent(id);

        if(type == TYPE_EDIT)
        {
            fill_edit_window(ev);
            scheduler.startLightbox(id, edit_form);
        }
        else
        {
            fill_detail_window(ev);
            scheduler.startLightbox(id, detail_form);
        }
        
        opened_ticket_id = id;
        return false;
    }

    // Fill-in ticket details
    function fill_detail_window(ev)
    {
        var title = ev.subject ? ev.subject : ev.type;

        $('#clbd-head-time').html(ev.id +':');
        $('#clbd-head-text').html(title);
        $('#clbd-tab-id').html(ev.id);
        $('#clbd-tab-name').html(ev.contact ? ev.contact.name : "...");
        $('#clbd-tab-address').html(ev.contact ? ev.contact.short_address : "...");
        $('#clbd-tab-subject').html(ev.subject);
        $('#clbd-tab-state').html(ev.state);
        $('#clbd-tab-type').html(ev.type);
        var short_text = ev.text.toString().length > 150 ? ev.text.toString().substring(0, 150) + "..." : ev.text;
        if (short_text == ev.text)
            $('#clbd-tab-comment').html("<div>" + ev.text + "</div>");
        else
            $('#clbd-tab-comment').html("<div class='tooltip' ><div style='overflow: hidden; max-height:70px;'>" + short_text + "</div><span class='big'>" + ev.text + "</span></div>");
        $('#clbd-tab-author').html(ev.author);

        // Create date 
        $('#clbd-tab-create').html(ev.create_date);
        $('#clbd-tab-planned-from').html(ev.planned_from);
        $('#clbd-tab-planned-to').html(ev.planned_to);
        $('#clbd-tab-agreed').html(ev.agreed_date);
        $('#clbd-tab-done').html(ev.done_date);

        // Get info about changes/comments

        $('#c-detail-go').live('click', function()
        {
            window.open("<?= url_lang::base() . "ticket_system/show/" ?>" + opened_ticket_id);
        });

        $('#c-detail-edit').live('click', function()
        {
            scheduler.showLightbox(opened_ticket_id, TYPE_EDIT);
        });
    }

    // Fill-in edit details
    function fill_edit_window(ev)
    {
        var title = ev.subject ? ev.subject : ev.type;
        var time = scheduler.templates.event_header(ev.start_date, ev.end_date, ev);

        if(ev.state_id == '<?= Ticket_Model::STATE_DONE ?>' || ev.state_id == '<?= Ticket_Model::STATE_FOR_INVOICING ?>' || 
            ev.state_id == '<?= Ticket_Model::STATE_MAKE_CONTRACT ?>')
        {
            time = scheduler.templates.event_date(ev.start_date);
        }

        // Hide red boxes, clear form values
        ['clb-planned', 'clb-agreed', 'clb-auto-close', 'clb-done', 'clb-head-time', 'clb-head-text', 'clb-duration-time'].forEach(function(val, key){
            $('#' + val).removeClass('dhx_input_error');
            $('#' + val).val("");
        });

        // Remove old comment
        $('#clb-comment').val('');
                
        ///// Change lightbox content
        // Set header
        $('#clb-head-time').html(time);
        $('#clb-head-text').html(title);

        // Set state
        $('#clb_state_select').val(ev.state_id)

        // Set planned date
        var planned_from = new Date(Date.parse(ev.planned_from));
        var planned_to = new Date(Date.parse(ev.planned_to));
        if(planned_from != "Invalid Date" && planned_to != "Invalid Date")
        {
            settings.calendar.pickers['clb-planned'].setValue([planned_from, planned_to]);
            $('#clb-planned').val(get_datetime(planned_from,false) + " - " + get_datetime(planned_to,false))
        }

        // Set agreed date
        var agreed_date = new Date(Date.parse(ev.agreed_date));
        if(agreed_date != "Invalid Date")
        {
            settings.calendar.pickers['clb-agreed'].setValue(agreed_date);
            $('#clb-agreed').val(get_datetime(agreed_date,true))
        }

        // Set autoclose date
        var autoclose = new Date(Date.parse(ev.auto_close_date));
        if(autoclose != "Invalid Date")
        {
            settings.calendar.pickers['clb-auto-close'].setValue(autoclose);
            $('#clb-auto-close').val(get_datetime(autoclose,false))
        }

        // Set done date
        var done = new Date(Date.parse(ev.done_date));
        if(done != "Invalid Date")
        {
            settings.calendar.pickers['clb-done'].setValue(done);
            $('#clb-done').val(get_datetime(done,true))
        }

        // Set duration date
        var duration = ev.duration;
        if(duration)
        {
            var time = duration.toString().split(":");
            var min = time[1];
            min = 15*parseInt(parseInt(min)/15);
            time = parseInt(time[0]).toString() + ":" + (min < 10 ? "0"+min : min);

            $('#clb-duration-time').val(time)
        }
        $('#clb_state_select').trigger('change');
    }

    function get_datetime(date, include_time=false)
    {
        let day = date.getDate();
        day = day < 10 ? '0'+day : day;
        let month = date.getMonth() +1;
        month = month < 10 ? "0"+month : month;
        let year = date.getFullYear();
        let h = date.getHours();
        h = h < 10 ? "0"+h : h;
        let m = date.getMinutes();
        m = m < 10 ? "0"+m : m;

        if(include_time)
            return day + "." + month + "." + year + " " + h +":"+m;

        return day + "." + month + "." + year
    }

    // Callbacks for ticket edit form
    $('#clb_state_select').live('change', function()
    {
        var id = $(this).val();
        var STATUS_NEW = <?= Ticket_Model::STATE_NEW?>;
        var STATUS_PLANNED = <?= Ticket_Model::STATE_PLANNED?>;
        var STATUS_AGREED = <?= Ticket_Model::STATE_AGREED?>;
        var STATUS_IN_PROGRESS = <?= Ticket_Model::STATE_IN_PROGRESS?>;
        var STATUS_WAITING = <?= Ticket_Model::STATE_WAITING?>;
        var STATUS_DONE = <?= Ticket_Model::STATE_DONE?>;
        var STATUS_FOR_INVOICING = <?= Ticket_Model::STATE_FOR_INVOICING?>;
        var STATUS_MAKE_CONTRACT = <?= Ticket_Model::STATE_MAKE_CONTRACT?>;

        // Get planned time
        var d = new Date();
        var min = d.getMinutes() > 30;
        var planned_date = min ? (d.getHours()+1) + ":00" : d.getHours() + ":30";

        if(id == STATUS_NEW || id == STATUS_IN_PROGRESS)
        {
            $('#clb-planned-from-parent').hide();
            $('#clb-planned-to-parent').hide();
            $('#clb-agreed-parent').hide();
            $('#clb-auto-close-parent').hide();
            $('#clb-done-parent').hide();
        }
        else if(id == STATUS_PLANNED)
        {
            $('#clb-planned-from-parent').show();
            $('#clb-planned-to-parent').show();
            $('#clb-agreed-parent').hide();
            $('#clb-auto-close-parent').hide();
            $('#clb-done-parent').hide();
        }
        else if(id == STATUS_AGREED)
        {
            $('#clb-planned-from-parent').hide();
            $('#clb-planned-to-parent').hide();
            $('#clb-agreed-parent').show();
            $('#clb-auto-close-parent').hide();
            $('#clb-done-parent').hide();
        }
        else if(id == STATUS_DONE || id == STATUS_FOR_INVOICING 
            || id == STATUS_MAKE_CONTRACT)
        {
            $('#clb-planned-from-parent').hide();
            $('#clb-planned-to-parent').hide();
            $('#clb-agreed-parent').hide();
            $('#clb-auto-close-parent').hide();
            $('#clb-done-parent').show();
        }
        else if(id == STATUS_WAITING)
        {
            $('#clb-planned-from-parent').hide();
            $('#clb-planned-to-parent').hide();
            $('#clb-agreed-parent').hide();
            $('#clb-auto-close-parent').show();
            $('#clb-done-parent').hide();
        }
    });

    $('#c-edit-save').live('click', async function()
    {
        var event = scheduler.getEvent(opened_ticket_id);
        if(!event)
        {
            scheduler.message("<?= __('Invalid ID.') ?>", type="error");
            return;
        }

        var status = $('#clb_state_select').val();
        var STATUS_NEW = <?= Ticket_Model::STATE_NEW?>;
        var STATUS_PLANNED = <?= Ticket_Model::STATE_PLANNED?>;
        var STATUS_AGREED = <?= Ticket_Model::STATE_AGREED?>;
        var STATUS_IN_PROGRESS = <?= Ticket_Model::STATE_IN_PROGRESS?>;
        var STATUS_WAITING = <?= Ticket_Model::STATE_WAITING?>;
        var STATUS_DONE = <?= Ticket_Model::STATE_DONE?>;
        var STATUS_FOR_INVOICING = <?= Ticket_Model::STATE_FOR_INVOICING?>;
        var STATUS_MAKE_CONTRACT = <?= Ticket_Model::STATE_MAKE_CONTRACT?>;

        if(status == STATUS_PLANNED)
        {
            if(!settings.calendar.pickers['clb-planned'].getValue(true))
            {
                scheduler.message("<?= __('Planned date cannot be empty') ?>", type="warning");
                $('#clb-planned').addClass('dhx_input_error');
                return;
            }
        }

        if(status == STATUS_AGREED)
        {
            if(!settings.calendar.pickers['clb-agreed'].getValue(true))
            {
                scheduler.message("<?= __('Agreed date cannot be empty') ?>", type="warning");
                $('#clb-agreed').addClass('dhx_input_error');
                return;
            }
        }

        if(status == STATUS_WAITING)
        {
            if(!settings.calendar.pickers['clb-auto-close'].getValue(true))
            {
                scheduler.message("<?= __('Auto-close date cannot be empty') ?>", type="warning");
                $('#clb-auto-close').addClass('dhx_input_error');
                return;
            }
        }

        if(status == STATUS_DONE || status == STATUS_FOR_INVOICING || status == STATUS_MAKE_CONTRACT)
        {
            if(!settings.calendar.pickers['clb-done'].getValue(true))
            {
                scheduler.message("<?= __('Done date cannot be empty') ?>", type="warning");
                $('#clb-done').addClass('dhx_input_error');
                return;
            }
        }

        ['clb-planned', 'clb-agreed', 'clb-auto-close', 'clb-done'].forEach(function(val, key){
            $('#' + val).removeClass('dhx_input_error');
        });

        // Load variables and save
        let agreed = new Date(Date.parse(settings.calendar.pickers['clb-agreed'].getValue(true)));
        let done = new Date(Date.parse(settings.calendar.pickers['clb-done'].getValue(true)));
        let planned = settings.calendar.pickers['clb-planned'].getValue(true);
        let planned_from = planned && planned.length ? new Date(Date.parse(planned[0])) : null;
        let planned_to = planned && planned.length > 1 ? new Date(Date.parse(planned[1])) : null;
        let auto_close = new Date(Date.parse(settings.calendar.pickers['clb-auto-close'].getValue(true)));

        var data = {
            id: event.id,
            state_id: $('#clb_state_select').val(),
            agreed_date: agreed != "Invalid Date" ? get_datetime(agreed, true) : event.agreed_date,
            done_date: done != "Invalid Date" ? get_datetime(done, true) : event.done_date,
            planned_from: planned_from && planned_from != "Invalid Date" ? get_datetime(planned_from, false) : event.planned_from,
            planned_to: planned_to && planned_to != "Invalid Date" ? get_datetime(planned_to, false) : event.planned_to,
            auto_close_date: auto_close != "Invalid Date" ? get_datetime(auto_close, false) : event.auto_close_date,
            priority_id: $('#clb-priority').val(),
            comment: $('#clb-comment').val(),
            duration: $('#clb-duration-time').val()
        };

        var remote_data = null;

        // Send to the remote server
        await $.ajax({
            url: "<?= url_lang::base() ?>json/change_ticket_state",
            type: "POST",
            data: data,
            success: function(response, textStatus, xhr) {
                remote_data = JSON.parse(response)[0];
            },
            complete: function(xhr, textStatus) {
                console.log("Error", xhr.status, textStatus);
                remote_data == false;
            } 
        });

        if (remote_data == false)
        {
            scheduler.message("<?= __('Error - Remote server did not return any data.') ?>", type="error");
            return;
        }

        if(remote_data == null)
        {
            // Just hide ticket
            scheduler.deleteEvent(event.id);
            scheduler.hideLightbox();
            scheduler.message("<?= __('Saved') ?>", type="info");
            return;
        }

        event.start_date = new Date(Date.parse(remote_data.start_date));
        event.end_date = new Date(Date.parse(remote_data.end_date));
        event.state_id = remote_data.state_id;
        event.state = remote_data.state;
        event.priority_id = remote_data.priority_id;
        event.priority = remote_data.priority;
        event.duration = remote_data.duration;
        event.planned_from = remote_data.planned_from;
        event.planned_to = remote_data.planned_to;
        event.agreed_date = remote_data.agreed_date;
        event.auto_close_date = remote_data.auto_close_date;
        event.done_date = remote_data.done_date;
        event.color = remote_data.color;

        scheduler.updateEvent(event.id);

        // Finaly, hide
        scheduler.message("<?= __('Saved') ?>", type="info");
        scheduler.hideLightbox();
    });

    $('#c-edit-cancel, #c-detail-close').live('click', function()
    {
        // Just hide lightbox
        scheduler.hideLightbox();
    });

    Date.prototype.addHours = function(h) {
        this.setTime(this.getTime() + (h*60*60*1000));
        return this;
    }

    Date.prototype.addMinutes = function(m) {
        this.setTime(this.getTime() + (m*60*1000));
        return this;
    }
</script>
