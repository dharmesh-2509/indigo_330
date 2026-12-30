<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group" id="lockout_notification_group">
                                    <label for="lockout_notification" class="control-label"><?php echo _l('lockout_notification'); ?></label>
                                    <div class="input-group">
                                        <input type="email" id="lockout_notification" name="lockout_notification" class="form-control"
                                            value="<?php echo html_escape(get_option('lockout_notification')); ?>">
                                        <span class="input-group-btn">
                                            <button type="button" class="btn btn-primary" id="save_lockout_notification"><?php echo _l('submit'); ?></button>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <hr class="hr-panel-heading" />
                        <h4 class="tw-mt-0 tw-font-semibold tw-text-lg tw-text-neutral-700"><?php echo _l('user_security_2fa_heading'); ?></h4>
                        <p class="text-muted"><?php echo _l('user_security_2fa_info'); ?></p>
                        <div class="row" id="two_factor_settings">
                            <div class="col-md-3">
                                <label class="control-label"><?php echo _l('user_security_2fa_staff'); ?></label>
                                <div class="radio radio-primary">
                                    <input type="radio" id="staff_2fa_enable" name="staff_2fa" value="1">
                                    <label for="staff_2fa_enable"><?php echo _l('user_security_2fa_enable'); ?></label>
                                </div>
                                <div class="radio radio-primary">
                                    <input type="radio" id="staff_2fa_disable" name="staff_2fa" value="0">
                                    <label for="staff_2fa_disable"><?php echo _l('user_security_2fa_disable'); ?></label>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="control-label"><?php echo _l('user_security_2fa_contacts'); ?></label>
                                <div class="radio radio-primary">
                                    <input type="radio" id="contact_2fa_enable" name="contact_2fa" value="1">
                                    <label for="contact_2fa_enable"><?php echo _l('user_security_2fa_enable'); ?></label>
                                </div>
                                <div class="radio radio-primary">
                                    <input type="radio" id="contact_2fa_disable" name="contact_2fa" value="0">
                                    <label for="contact_2fa_disable"><?php echo _l('user_security_2fa_disable'); ?></label>
                                </div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-primary" id="save_two_factor_settings"><?php echo _l('submit'); ?></button>
                        <hr class="hr-panel-heading" />
                        <h4 class="tw-mt-0 tw-font-semibold tw-text-lg tw-text-neutral-700"><?php echo _l('user_security_selected_2fa_heading'); ?></h4>
                        <p class="text-muted"><?php echo _l('user_security_selected_2fa_info'); ?></p>
                        <div class="row" id="selected_two_factor">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="tfa_staff_ids" class="control-label"><?php echo _l('user_security_2fa_staff'); ?></label>
                                    <select id="tfa_staff_ids" name="tfa_staff_ids[]" class="selectpicker" multiple
                                        data-width="100%" data-live-search="true" data-actions-box="true"
                                        data-none-selected-text="<?php echo _l('user_security_selected_2fa_select_staff'); ?>">
                                        <?php foreach ($tfa_staff as $member) { ?>
                                            <option value="<?php echo $member['staffid']; ?>"
                                                data-subtext="<?php echo html_escape($member['email'] . ' | ' . user_security_2fa_status_label($member['two_factor_auth_enabled'])); ?>">
                                                <?php echo html_escape($member['firstname'] . ' ' . $member['lastname']); ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="tfa_contact_ids" class="control-label"><?php echo _l('user_security_2fa_contacts'); ?></label>
                                    <select id="tfa_contact_ids" name="tfa_contact_ids[]" class="ajax-search" multiple
                                        data-width="100%" data-live-search="true"
                                        data-none-selected-text="<?php echo _l('user_security_selected_2fa_select_contacts'); ?>">
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="control-label"><?php echo _l('user_security_selected_2fa_action'); ?></label>
                            <div class="radio radio-primary radio-inline">
                                <input type="radio" id="tfa_action_enable" name="tfa_action" value="1">
                                <label for="tfa_action_enable"><?php echo _l('user_security_2fa_enable'); ?></label>
                            </div>
                            <div class="radio radio-primary radio-inline">
                                <input type="radio" id="tfa_action_disable" name="tfa_action" value="0">
                                <label for="tfa_action_disable"><?php echo _l('user_security_2fa_disable'); ?></label>
                            </div>
                        </div>
                        <button type="button" class="btn btn-primary" id="save_selected_two_factor"><?php echo _l('submit'); ?></button>
                        <hr class="hr-panel-heading" />
                        <h4 class="tw-mt-0 tw-font-semibold tw-text-lg tw-text-neutral-700"><?php echo _l('user_security_logs'); ?></h4>
                        <?php render_datatable([
                            _l('user_security_log_date'),
                            _l('user_security_log_action'),
                            _l('user_security_log_account'),
                            _l('user_security_log_email'),
                            _l('user_security_log_description'),
                            _l('user_security_log_ip'),
                            _l('user_security_log_last_login'),
                        ], 'user-security-logs'); ?>
                        <hr class="hr-panel-heading" />
                        <div class="alert alert-info tw-mt-4 tw-mb-0">
                            <span class="bold text-info">CRON COMMAND: wget -q -O-
                                <?php echo site_url('user_security/script/process_accounts'); ?></span><br />
                            <?php if (is_admin()) { ?>
                                <a href="<?php echo site_url('user_security/script/process_accounts'); ?>" target="_blank" rel="noopener" class="alert-link">
                                    Run Cron Manually
                                </a>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<script>
    $(function () {
        // Security logs table, newest first
        initDataTable('.table-user-security-logs', admin_url + 'user_security/table_user_security_logs', undefined, undefined, {}, [0, 'desc']);

        var $input = $('#lockout_notification');
        var $button = $('#save_lockout_notification');
        var $group = $('#lockout_notification_group');
        var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        function setError(message) {
            $group.find('.lockout-email-error').remove();
            $group.removeClass('has-error');
            if (message) {
                $group.addClass('has-error');
                $group.append($('<p class="text-danger lockout-email-error"></p>').text(message));
            }
        }

        function saveEmail() {
            var email = $.trim($input.val());
            $input.val(email);

            if (email !== '' && !emailRegex.test(email)) {
                setError(<?php echo json_encode(_l('lockout_notification_invalid_email')); ?>);
                return;
            }
            setError(false);

            $button.prop('disabled', true);

            $.post(admin_url + 'user_security/save_lockout_notification', {
                lockout_notification: email
            }).done(function (response) {
                response = JSON.parse(response);
                if (response.success) {
                    alert_float('success', response.message);
                } else {
                    setError(response.message);
                    alert_float('danger', response.message);
                }
            }).fail(function (xhr) {
                alert_float('danger', xhr.responseText || 'Error');
            }).always(function () {
                $button.prop('disabled', false);
            });
        }

        $button.on('click', saveEmail);

        // Selected users two-factor authentication
        init_ajax_search('contact', '#tfa_contact_ids', {}, admin_url + 'user_security/search_2fa_contacts');

        $('#save_selected_two_factor').on('click', function () {
            var $btn = $(this);
            var staffIds = $('#tfa_staff_ids').val() || [];
            var contactIds = $('#tfa_contact_ids').val() || [];
            var action = $('input[name="tfa_action"]:checked').val();
            var lang = <?php echo json_encode([
                'select_users'  => _l('user_security_selected_2fa_select_users'),
                'select_action' => _l('user_security_selected_2fa_select_action'),
                'enable'        => _l('user_security_selected_2fa_confirm_enable'),
                'disable'       => _l('user_security_selected_2fa_confirm_disable'),
                'staff'         => _l('user_security_2fa_staff'),
                'contacts'      => _l('user_security_2fa_contacts'),
                'question'      => _l('user_security_2fa_confirm_question'),
            ]); ?>;

            if (staffIds.length === 0 && contactIds.length === 0) {
                alert_float('warning', lang.select_users);
                return;
            }
            if (action === undefined) {
                alert_float('warning', lang.select_action);
                return;
            }

            var message = (action === '1' ? lang.enable : lang.disable) + '\n';
            if (staffIds.length) {
                message += '\n- ' + lang.staff + ': ' + staffIds.length;
            }
            if (contactIds.length) {
                message += '\n- ' + lang.contacts + ': ' + contactIds.length;
            }
            if (!confirm(message + '\n\n' + lang.question)) {
                return;
            }

            $btn.prop('disabled', true);

            $.post(admin_url + 'user_security/save_selected_two_factor', {
                staff_ids: staffIds,
                contact_ids: contactIds,
                tfa_action: action
            }).done(function (response) {
                response = JSON.parse(response);
                if (response.success) {
                    // Reload to refresh 2FA status in the dropdowns; success alert is shown after reload
                    window.location.reload();
                } else {
                    alert_float('danger', response.message);
                    $btn.prop('disabled', false);
                }
            }).fail(function (xhr) {
                alert_float('danger', xhr.responseText || 'Error');
                $btn.prop('disabled', false);
            });
        });

        // Global two-factor authentication settings
        $('#save_two_factor_settings').on('click', function () {
            var $btn = $(this);
            var staff2fa = $('input[name="staff_2fa"]:checked').val();
            var contact2fa = $('input[name="contact_2fa"]:checked').val();

            // At least one option (Staff Users or Contacts) must be selected
            if (staff2fa === undefined && contact2fa === undefined) {
                alert_float('warning', <?php echo json_encode(_l('user_security_2fa_select_option')); ?>);
                return;
            }

            var postData = {};
            var summary = [];
            var confirmLang = <?php echo json_encode([
                'staff_enable'    => _l('user_security_2fa_confirm_staff_enable'),
                'staff_disable'   => _l('user_security_2fa_confirm_staff_disable'),
                'contact_enable'  => _l('user_security_2fa_confirm_contact_enable'),
                'contact_disable' => _l('user_security_2fa_confirm_contact_disable'),
                'question'        => _l('user_security_2fa_confirm_question'),
            ]); ?>;

            if (staff2fa !== undefined) {
                postData.staff_2fa = staff2fa;
                summary.push('- ' + (staff2fa === '1' ? confirmLang.staff_enable : confirmLang.staff_disable));
            }
            if (contact2fa !== undefined) {
                postData.contact_2fa = contact2fa;
                summary.push('- ' + (contact2fa === '1' ? confirmLang.contact_enable : confirmLang.contact_disable));
            }

            // Confirm before applying the bulk change
            if (!confirm(summary.join('\n') + '\n\n' + confirmLang.question)) {
                return;
            }

            $btn.prop('disabled', true);

            $.post(admin_url + 'user_security/save_two_factor_settings', postData).done(function (response) {
                response = JSON.parse(response);
                alert_float(response.success ? 'success' : 'danger', response.message);
                if (response.success) {
                    $('.table-user-security-logs').DataTable().ajax.reload();
                }
            }).fail(function (xhr) {
                alert_float('danger', xhr.responseText || 'Error');
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        // Enter key in the field triggers save as well
        $input.on('keydown', function (e) {
            if (e.which === 13) {
                e.preventDefault();
                saveEmail();
            }
        });
    });
</script>
