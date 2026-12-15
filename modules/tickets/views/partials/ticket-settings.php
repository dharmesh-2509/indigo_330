<div id="settings">
    <div class="form-group hide">
        <label for="tags" class="control-label">
            <i class="fa fa-tag" aria-hidden="true"></i>
            <?= _l('tags'); ?>
        </label>
        <input type="text" class="tagsinput" id="tags" name="tags"
            value="<?= prep_tags_input(get_tags_in($ticket->ticketid, 'ticket')); ?>"
            data-role="tagsinput">
    </div>

    <?= render_input('subject', 'ticket_settings_subject', $ticket->subject); ?>

    <div class="form-group select-placeholder">
        <label for="contactid"
            class="control-label"><?= _l('contact'); ?></label>
        <select name="contactid" id="contactid" class="ajax-search" data-width="100%" data-live-search="true"
            data-none-selected-text="<?= _l('dropdown_non_selected_tex'); ?>"
            <?php if (! $ticket->userid) {
                echo ' data-no-contact="true"';
            } else {
                echo ' data-ticket-emails="' . $ticket->ticket_emails . '"';
            } ?>>
            <?php
            $rel_data = get_relation_data('contact', $ticket->contactid);
            $rel_val                    = get_relation_values($rel_data, 'contact');
            echo '<option value="' . $rel_val['id'] . '" selected data-subtext="' . $rel_val['subtext'] . '">' . $rel_val['name'] . '</option>';
            ?>
        </select>
        <?= form_hidden('userid', $ticket->userid); ?>
    </div>
    <div class="row">
        <div class="col-md-6">
            <?= render_input('name', 'ticket_settings_to', $ticket->submitter, 'text', ['disabled' => true]); ?>
        </div>
        <div class="col-md-6">
            <?php
            if ($ticket->userid != 0) {
                echo render_input(
                    'email',
                    'ticket_settings_email',
                    $ticket->email,
                    'email',
                    ['disabled' => true]
                );
            } else {
                echo render_input(
                    'email',
                    'ticket_settings_email',
                    $ticket->ticket_email,
                    'email',
                    ['disabled' => true]
                );
            } ?>
        </div>
    </div>
    <?= render_select(
        'department',
        $departments,
        ['departmentid', 'name'],
        'ticket_settings_departments',
        $ticket->department
    ); ?>

    <div class="form-group">
        <label for="reference" class="control-label reference_label"><?= $ticket->unique_reference && $ticket->unique_reference != '' ? $ticket->unique_reference : _l('reference'); ?></label>
        <input type="text" class="form-control" id="reference" name="reference" value="<?= $ticket->reference; ?>">
    </div>

    <div class="form-group select-placeholder">
        <label for="assigned" class="control-label">
            <?= _l('ticket_settings_assign_to'); ?>
        </label>
        <select name="assigned" data-live-search="true" id="assigned" class="form-control selectpicker"
            data-none-selected-text="<?= _l('dropdown_non_selected_tex'); ?>">
            <option value="">
                <?= _l('ticket_settings_none_assigned'); ?>
            </option>
            <?php foreach ($staff as $member) {
                // Ticket is assigned to member
                // Member is set to inactive
                // We should show the member in the dropdown too
                // Otherwise, skip this member
                if ($member['active'] == 0 && $ticket->assigned != $member['staffid']) {
                    continue;
                } ?>
                <option
                    value="<?= e($member['staffid']); ?>"
                    <?= $ticket->assigned == $member['staffid'] ? 'selected' : ''; ?>>
                    <?= e($member['firstname'] . ' ' . $member['lastname']); ?>
                </option>
            <?php } ?>
        </select>
    </div>
    <div class="row">
        <div
            class="col-md-6">
            <?= render_select(
                'priority',
                $priorities += ['callback_translate' => 'ticket_priority_translate'],
                ['priorityid', 'name'],
                'ticket_settings_priority',
                $ticket->priority
            ); ?>
        </div>
        <div class="col-md-6">
            <?php echo render_select('channel_type_id', !empty($channels) ? $channels : [], ['id', 'name'], 'ticket_settings_channel', $ticket->channel_type_id); ?>
        </div>
    </div>
    <div class="row">
        <div class="col-md-6">
            <?php echo render_select('service', !empty($services) ? $services : [], ['serviceid', 'name'], 'ticket_settings_service', $ticket->service); ?>
        </div>
        <div class="col-md-6">
            <?php echo render_select('sub_service', !empty($sub_services) ? $sub_services : [], ['id', 'name'], 'ticket_settings_sub_service', $ticket->sub_service); ?>
        </div>
    </div>
    <div
        class="form-group select-placeholder projects-wrapper<?= $ticket->userid == 0 ? ' hide' : ''; ?>">
        <label for="project_id">
            <?= _l('project'); ?>
        </label>
        <div id="project_ajax_search_wrapper">
            <select name="project_id" id="project_id" class="projects ajax-search" data-live-search="true"
                data-width="100%"
                data-none-selected-text="<?= _l('dropdown_non_selected_tex'); ?>">
                <?php if ($ticket->project_id) { ?>
                    <option value="<?= e($ticket->project_id); ?>">
                        <?= e(get_project_name_by_id($ticket->project_id)); ?>
                    </option>
                <?php } ?>
            </select>
        </div>
    </div>
    <?= render_input('merge_ticket_ids', 'merge_ticket_ids_field_label', '', 'text', $ticket->merged_ticket_id === null ? ['placeholder' => _l('merge_ticket_ids_field_placeholder')] : ['disabled' => true]); ?>

    <?= render_custom_fields('tickets', $ticket->ticketid); ?>

    <?php if (get_option('customer_contact_department') > 0 && $ticket->department == get_option('customer_contact_department')) { ?>
        <div class="panel panel-default">
            <div class="panel-heading" role="tab" id="headingclickatell">
                <h4 class="panel-title">
                    <a role="button" data-toggle="collapse" href="#CustomerContact" aria-expanded="false" aria-controls="sms_clickatell" class="collapsed">
                        <?php echo _l('ticket_customer_contact_info'); ?> <span class="pull-right"><i class="fa fa-sort-down"></i></span>
                    </a>
                </h4>
            </div>
            <div id="CustomerContact" class="panel-collapse collapse" role="tabpanel" aria-labelledby="headingclickatell" aria-expanded="false" style="height: 0px;">
                <div class="panel-body no-br-tlr no-border-color">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-12">
                                <?php if ($ticket->userid > 0) {
                                    $name_value = $ticket->submitter;
                                } else {
                                    $name_value = $ticket->from_name;
                                } ?>
                                <?php echo render_input('name', 'ticket_settings_to_new', $name_value, 'text'); ?>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <?php echo render_input('landline', 'ticket_contact_landline', $ticket->landline, 'number', array('onkeypress' => 'return isNumberKey(event)')); ?>
                            </div>
                            <div class="col-md-6">
                                <?php echo render_input('mobile', 'ticket_contact_mobile', $ticket->mobile, 'number', array('onkeypress' => 'return isNumberKey(event)')); ?>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <?php if ($ticket->userid > 0) {
                                    $email_value = $ticket->email;
                                } else {
                                    $email_value = $ticket->ticket_email;
                                } ?>
                                <?php echo render_input('email', 'ticket_contact_email', $email_value, 'email'); ?>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <?php echo render_input('contact_id', 'ticket_contact_id', $ticket->contact_id, 'text'); ?>
                            </div>
                            <div class="col-md-6">
                                <?php echo render_input('passport', 'ticket_contact_passport', $ticket->passport, 'text'); ?>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <?php echo render_input('alternativecontact_name', 'ticket_contact_alt_name', $ticket->alternativecontact_name, 'text'); ?>
                            </div>
                            <div class="col-md-6">
                                <?php echo render_input('alternativecontact_number', 'ticket_contact_alt_number', $ticket->alternativecontact_number, 'text'); ?>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <?php echo render_datetime_input('booking_date', 'ticket_contact_booking_date', $ticket->booking_date && $ticket->booking_date != '0000-00-00 00:00:00' ? $ticket->booking_date : ''); ?>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <?php echo render_input('primary_address', 'ticket_contact_primary_address', $ticket->primary_address, 'text'); ?>
                            </div>
                            <div class="col-md-12">
                                <?php echo render_input('alternative_address', 'ticket_contact_alt_address', $ticket->alternative_address, 'text'); ?>
                            </div>
                            <div class="col-md-12">
                                <?php echo render_input('city', 'ticket_contact_city', $ticket->city, 'text'); ?>
                            </div>
                            <div class="col-md-12">
                                <?php echo render_input('province', 'ticket_contact_province', $ticket->province, 'text'); ?>
                            </div>
                            <div class="col-md-12">
                                <?php echo render_input('postal_code', 'ticket_contact_post_code', $ticket->postal_code, 'number', array('onkeypress' => 'return isNumberKey(event)')); ?>
                            </div>
                            <div class="col-md-12">
                                <?php echo render_input('country', 'ticket_contact_country', $ticket->ticket_country, 'text'); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php } ?>
</div>