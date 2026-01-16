<h2><?php echo $headline ?></h2>

<br/>
<?php echo form::open(url::base(TRUE) . url::current(TRUE), array('id' => 'ticket_state_change_form', 'class' => 'form nopopup')) ?>
    <table cellspacing="0" class="form" style="width: auto;">
        <tr>
            <th colspan="3" class="group" style="text-align: left"><?php echo __('Set state') ?></th>
        </tr>
        <tr>
            <th class="state label_required"><label><?= __("State") ?>:</label></th>
            <td class="state">
                <select type="dropdown" id="state" name="state" class="dropdown required">
                    <?php foreach ($states as $i => $state) : ?>
                        <option value="<?= $i ?>" <?= ($form_data && $i == $form_data['state']) || (!$form_data && $i == $ticket->state) ? 'selected' : '' ?>><?= $state ?></option>
                    <?php endforeach ?>
                </select>
            </td>
        </tr>
        <tr>
            <th class="planned_date_start"><label><?= __("Planned from") ?>:</label></th>
            <td class="planned_date_start" style="display: table-cell;">
                <input type="text" id="planned_date_start" name="planned_date_start" 
                    value="<?= $planned_date_start ? $planned_date_start : '' ?>" 
                    class="date <?= isset($errors['planned_date_start']) ? 'error' : '' ?>"></input>
                <?php if(isset($errors['planned_date_start'])) : ?>
                    <label for='planned_date_start' generated='true' class="error"><?= $errors['planned_date_start']?></label>
                <?php endif ?>
            </td>
        </tr>
        <tr>
            <th class="planned_date_end"><label><?= __("Planned to") ?>:</label></th>
            <td class="planned_date_end" style="display: table-cell;">
                <input type="text" id="planned_date_end" name="planned_date_end" 
                    value="<?= $planned_date_end ? $planned_date_end : '' ?>" 
                    class="date <?= isset($errors['planned_date_end']) ? 'error' : '' ?>"></input>
                <?php if(isset($errors['planned_date_end'])) : ?>
                    <label for='planned_date_end' generated='true' class="error"><?= $errors['planned_date_end']?></label>
                <?php endif ?>
            </td>
        </tr>
        <tr>
            <th class="agreed_date[]"><label><?= __("Agreed on") ?>:</label></th>
            <td class="agreed_date[]" style="display: table-cell;">
                <input type="text" id="agreed_date[]" name="agreed_date[]" 
                    value="<?= $agreed_date ? date('Y-m-d', strtotime($agreed_date)) : ''?>" class="date"></input>
                <input type="time" id="agreed_date_time[]" name="agreed_date[]" 
                    value="<?= $agreed_date ? date('H:i', strtotime($agreed_date)) : ''?>" step="900" mintime="" maxtime=""
                    class="time <?= isset($errors['agreed_date']) ? 'error' : '' ?>" >
                <?php if(isset($errors['agreed_date'])) : ?>
                    <label for='agreed_date' generated='true' class="error"><?= $errors['agreed_date']?></label>
                <?php endif ?>
            </td>
        </tr>
        <tr>
            <th class="done_date[]"><label><?= __("Date of completion") ?>:</label></th>
            <td class="done_date[]" style="display: table-cell;">
                <input type="text" id="done_date[]" name="done_date[]" 
                    value="<?= $done_date ? date('Y-m-d', strtotime($done_date)) : ''?>" class="date"></input>
                <input type="time" id="done_date_time[]" name="done_date[]" 
                    step="900" mintime="" maxtime=""
                    value="<?= $done_date ? date('H:i', strtotime($done_date)) : ''?>" class="time <?= isset($errors['done_date']) ? 'error' : '' ?>">
                <?php if(isset($errors['done_date'])) : ?>
                    <label for='done_date' generated='true' class="error"><?= $errors['done_date']?></label>
                <?php endif ?>
            </td>
        </tr>
        <tr>
            <th class="duration"><label><?= __("Duration") ?>:</label></th>
            <td class="duration" style="display: table-cell;">
                <input type="time" step="900" id="duration" name="duration" value="<?= $form_data ? $form_data['duration'] : $ticket->duration ?>" class="time"></input>
            </td>
        </tr>
        <tr>
            <th class="notify_users_enabled" style="display: table-cell;"></th>
            <td class="notify_users_enabled" style="display: table-cell;">
                <label><input type="checkbox" id="notify_users_enabled" name="notify_users_enabled" value="1" <?= ($form_data ? $form_data['notify_users_enabled'] : $reminder_data['notify_users_enabled']) == 1 ? 'checked' : '' ?> class="checkbox">&nbsp;<?= __('Remind event') ?></label><span class="additional-info"></span>
                <?= help::hint('notify_users_enabled') ?>
            </td>
        </tr>
        <tr>
            <th class="notify_users" style="color:#990000;"><?= __('Reminder settings') ?></th>
            <td class="notify_users" style="display: table-cell;">
                <div style="display: flex; flex-direction:row; align-items:center; gap: 0.25rem;">
                    <input <?= ($form_data ? $form_data['notify_users'] : $reminder_data['notify_users']) == 'all' || !$reminder_data['is_user_technician'] ? 'checked' : '' ?> style="width: auto;" type="radio" value="all" id="notify_all_users" name="notify_users"><label><?= __("All technicians") ?></label>
                    <?php if($reminder_data['is_user_technician']) : ?> 
                    <input <?= ($form_data ? $form_data['notify_users'] : $reminder_data['notify_users']) != 'all' ? 'checked' : '' ?> type="radio" value="me" id="notify_me" name="notify_users" value="1" class="checkbox" /> <label><?= __("Just me") ?></label>
                    <?php endif ?>
                </div>
            </td>
        </tr>
        <tr>
            <th class="notify_agreed_date" style="display: table-cell;"><label for="notify_agreed_date"><?= __("Remind in agreed date") ?>:</label>&nbsp;</th>
            <td class="notify_agreed_date" style="display: table-cell;">
                <input <?= ($form_data ? $form_data['notify_agreed_date_enabled'] : $reminder_data['notify_agreed_date_enabled']) == 1 ? 'checked' : '' ?> type="checkbox" id="notify_agreed_date_enabled" name="notify_agreed_date_enabled" value="1" class="checkbox" /> <label><?= __("Active") ?></label>
                <?php if(isset($errors['notify_agreed_date_enabled'])) : ?>
                    <label for='notify_agreed_date_enabled' generated='true' class="error"><?= $errors['notify_agreed_date_enabled']?></label>
                <?php endif ?>
            </td>
        </tr>
        <tr>
            <th class="notify_minutes" style="display: table-cell;"><label for="notify_minutes"><?= __("Remind # minutes before event") ?>:</label>&nbsp;</th>
            <td class="notify_minutes" style="display: table-cell;">
                <input type="number" value="<?= ($form_data ? $form_data['notify_minutes'] : $reminder_data['notify_minutes']) ?>" id="notify_minutes" name="notify_minutes" maxlength="200" class="textbox" minlength="0" style="display: inline-block;"><span class="additional-info"></span>
                <input <?= ($form_data ? $form_data['notify_minutes_enabled'] : $reminder_data['notify_minutes_enabled']) == 1 ? 'checked' : '' ?> type="checkbox" id="notify_minutes_enabled" name="notify_minutes_enabled" value="1" class="checkbox" /> <label><?= __("Active") ?></label>
                <?php if(isset($errors['notify_minutes'])) : ?>
                    <label for='notify_minutes' generated='true' class="error"><?= $errors['notify_minutes']?></label>
                <?php endif ?>
            </td>
        </tr>
        <tr>
            <th class="notify_hours" style="display: table-cell;"><label for="notify_hours"><?= __("Remind # hours before event") ?>:</label>&nbsp;</th>
            <td class="notify_hours" style="display: table-cell;">
                <input type="number" value="<?= ($form_data ? $form_data['notify_hours'] : $reminder_data['notify_hours']) ?>" id="notify_hours" name="notify_hours" maxlength="200" class="textbox" minlength="0" style="display: inline-block;"><span class="additional-info"></span>
                <input <?= ($form_data ? $form_data['notify_hours_enabled'] : $reminder_data['notify_hours_enabled']) == 1 ? 'checked' : '' ?> type="checkbox" id="notify_hours_enabled" name="notify_hours_enabled" value="1" class="checkbox" /> <label><?= __("Active") ?></label>
                <?php if(isset($errors['notify_hours'])) : ?>
                    <label for='notify_hours' generated='true' class="error"><?= $errors['notify_hours']?></label>
                <?php endif ?>
            </td>
        </tr>
        <tr>
            <th class="notify_days" style="display: table-cell;"><label for="notify_days"><?= __("Remind # days before event") ?>:</label>&nbsp;</th>
            <td class="notify_days" style="display: table-cell;">
                <input type="number" value="<?= ($form_data ? $form_data['notify_days'] : $reminder_data['notify_days']) ?>" id="notify_days" name="notify_days" maxlength="200" class="textbox" minlength="0" style="display: inline-block;"><span class="additional-info"></span>
                <input <?= ($form_data ? $form_data['notify_days_enabled'] : $reminder_data['notify_days_enabled']) == 1 ? 'checked' : '' ?> type="checkbox" id="notify_days_enabled" name="notify_days_enabled" value="1" class="checkbox" /> <label><?= __("Active") ?></label>
                <?php if(isset($errors['notify_days'])) : ?>
                    <label for='notify_days' generated='true' class="error"><?= $errors['notify_days']?></label>
                <?php endif ?>
            </td>
        </tr>
        
        <tr>
            <th colspan="2" style="color:#990000;"><?= __('Additional settings') ?></th>
        </tr>
        <tr>
            <th class="waiting_date_end"><label><?= __("Auto-close") ?>:</label></th>
            <td class="waiting_date_end" style="display: table-cell;">
                <input type="text" id="waiting_date_end" name="waiting_date_end" value="<?= $form_data ?  date('Y-m-d', intval($form_data['waiting_date_end'])) : $ticket->auto_close_date ?>" class="date"></input>
            </td>
        </tr>
        <tr>
            <th class="priority"><label><?= __("Priority") ?>:</label></th>
            <td class="priority">
                <select type="dropdown" id="priority" name="priority" class="dropdown">
                    <?php foreach ($priorities as $i => $priority) : ?>
                        <option value="<?= $i ?>" <?= ($form_data && $i == $form_data['priority']) || $i == $ticket->priority ? 'selected' : '' ?>><?= $priority ?></option>
                    <?php endforeach ?>
                </select>
            </td>
        </tr>
        <tr>
            <th class="add_attachment" style="display: table-cell;"></th>
            <td class="add_attachment" style="display: table-cell;">
                <label><input type="checkbox" id="add_attachment" name="add_attachment" value="1" class="checkbox"><?= __('Add attachment') ?></label><span class="additional-info"></span>
            </td>
        </tr>
        <tr>
            <th class="attachment_name" style="display: table-cell;"><label for="attachment_name"><?= __("Attachment name") ?>:</label>&nbsp;</th>
            <td class="attachment_name" style="display: table-cell;">
                <input type="text" value="<?= strtotime('now') ?>" id="attachment_name" name="attachment_name" maxlength="200" class="textbox" minlength="0" style="display: inline-block;"><span class="additional-info attachment_name_change_state"></span>
            </td>
        </tr>
        <tr>
            <th class="attachment_comment" style="display: table-cell;"><label for="attachment_comment"><?= __('Attachment comment') ?>:</label>&nbsp;</th>
            <td class="attachment_comment" style="display: table-cell;">
                <input type="text" id="attachment_comment" name="attachment_comment" value="" maxlength="200" class="textbox" minlength="0" style="display: inline-block;"><span class="additional-info"></span>
            </td>
        </tr>
        <tr>
            <th class="file" style="display: table-cell;"><label for="file"><?= __("File")?>:</label>&nbsp;</th>
            <td class="file" style="display: table-cell;">
                <input type="file" id="file" name="file" value class="upload" label="<?= __("File")?>:" style="display: inline-block;"><span class="additional-info"></span>
            </td>
        </tr>
        <tr>
            <th class="comment"><label><?= __("Add comment") ?>:</label></th>
            <td class="comment" style="display: table-cell;">
                <textarea style="resize: none; overflow-y: hidden;" type="text" id="comment" name="comment" value="<?= $form_data ? $form_data['comment'] : NULL ?>" class="textarea"></textarea>
            </td>
        </tr>

        <?php if(!count($ticket->job_reports) || $ticket->job_reports[0]->state === Job_report_Model::STATE_NEW) :?>

        <tr>
            <th colspan="3" class="group" style="text-align: left"><?php echo __('Add work record') ?></th>
        </tr>

        <tr>
            <td colspan="3">
                <table class="report-work-table">
                    <thead>
                        <th><?= __('Worker') ?></th>
                        <th># <?= __('Hours') ?> </th>
                        <th># <?= __('Km') ?> </th>
                        <th><?= __('Amount') ?> </th>
                        <th><?= __('Comment') ?> </th>
                        <th><?= __('Date') ?></th>
                        <th><?= __('Actions') ?> </th>
                    </thead>
                    <tbody>
                        <?php if($form_data && isset($form_data['workers'])) {  ?>
                            <?php foreach($form_data['workers'] as $order => $tech_id) { ?>
                                <tr class="report-work-row">
                                    <td>
                                        <select class="select-worker required" name="workers[]">
                                            <?php foreach($technicians as $id => $val): ?>
                                                <option value="<?= $id ?>" <?= $id == $tech_id ? 'selected' : '' ?>><?= $val ?></option>
                                            <?php endforeach ?>
                                        </select>
                                    </td>
                                    <td>
                                        <input class="time" type="time" value="<?= $form_data['worker_hours'][$order] ?>" name="worker_hours[]"/>
                                    </td>
                                    <td>
                                        <input class="numeric" type="number" min="0" value="<?= $form_data['worker_kilometers'][$order] ?>" name="worker_kilometers[]"/>
                                    </td>
                                    <td>
                                        <input type="text" value="<?= $form_data['worker_amount'][$order] ?>" name="worker_amount[]"/>
                                    </td>
                                    <td>
                                        <input type="text" value="<?= $form_data['worker_comments'][$order] ?>" name="worker_comments[]"/>
                                    </td>
                                    <td>
                                        <input class="date" type="date" value="<?= $form_data['worker_dates'][$order] ?>" name="worker_dates[]"/>
                                    </td>
                                    <?php if(!$order) : ?>
                                    <td>
                                        <label class="report-add-row" id="report-add-worker"><img title="<?= __('Add worker')?>" src="/media/images/icons/ico_add.gif"></label>
                                    </td>
                                    <?php else : ?>
                                    <td>
                                        <label class="remove-row"><img title="<?= __('Delete')?>" src="/media/images/icons/ico_minus.gif"></label>
                                    </td>
                                    <?php endif ?>
                                </tr>
                            <?php } ?>
                        <?php } else { ?>
                            <tr class="report-work-row">
                                <td>
                                    <select class="select-worker required" name="workers[]">
                                        <?php foreach($technicians as $id => $val): ?>
                                            <option value="<?= $id ?>" <?= $id == $current_user ? 'selected' : '' ?>><?= $val ?></option>
                                        <?php endforeach ?>
                                    </select>
                                </td>
                                <td>
                                    <input class="time" type="time" name="worker_hours[]"/>
                                </td>
                                <td>
                                    <input class="numeric" type="number" min="0" value="" name="worker_kilometers[]"/>
                                </td>
                                <td>
                                    <input type="text" value="" name="worker_amount[]"/>
                                </td>
                                <td>
                                    <input type="text" name="worker_comments[]"/>
                                </td>
                                <td>
                                    <input class="date" type="date" value="<?= date("Y-m-d") ?>" name="worker_dates[]"/>
                                </td>
                                <td>
                                    <label class="report-add-row" id="report-add-worker"><img title="<?= __('Add worker')?>" src="/media/images/icons/ico_add.gif"></label>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </td>
        </tr>
        <?php else : ?>
        <tr>
            <td colspan="2"><h4 style="color: red"><?= __("Cannot add work to the closed work report.") ?></h4></td>
        </tr>
        <?php endif ?>
    </table>


    <button id="save_button" class="submit" style="width: auto;" type="submit"><?= __("Save") ?></button>

<?php echo form::close() ?>
