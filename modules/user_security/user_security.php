<?php defined('BASEPATH') or exit('No direct script access allowed');

/*
  Module Name: User Security
  Description: Default module for User Security
  Version: 2.3.0
  Requires at least: 2.3.*
  Author: 119Next
  Author URI: https://119next.com
*/

/*
 * User Security Module
*/
define('USER_SECURITY_MODULE_NAME', 'user_security');

// Register language files, must be registered if the module is using languages
register_language_files(USER_SECURITY_MODULE_NAME, [USER_SECURITY_MODULE_NAME]);

// Register activation module hook
register_activation_hook(USER_SECURITY_MODULE_NAME, 'user_security_module_activation_hook');

// Register deactivation module hook
register_deactivation_hook(USER_SECURITY_MODULE_NAME, 'user_security_module_deactivation_hook');

// Login attempt logging (priority 5 so the attempt is logged before any lockout entry)
hooks()->add_action('failed_login_attempt', 'user_security_log_failed_login_attempt', 5);

hooks()->add_action('non_existent_user_login_attempt', 'user_security_log_non_existent_user_login_attempt');

hooks()->add_action('inactive_user_login_attempt', 'user_security_log_inactive_user_login_attempt');

// Locked users get a "you are locked" alert on the login page (runs after the attempt is logged,
// and before the failed-attempt counters so a locked account is not extended)
hooks()->add_action('failed_login_attempt', 'user_security_block_locked_login', 6);

hooks()->add_action('inactive_user_login_attempt', 'user_security_block_locked_login', 20);

hooks()->add_action('failed_login_attempt', 'staff_handle_failed_login_attempt');

hooks()->add_action('failed_login_attempt', 'contact_handle_failed_login_attempt');

hooks()->add_action('before_staff_login', 'staff_reset_failed_login_attempts');

hooks()->add_action('before_client_login', 'contact_reset_failed_login_attempts');

hooks()->add_action('admin_init', 'user_security_module_admin_init');

hooks()->add_action('app_admin_footer', 'user_security_module_hide_staff_profile_two_factor');

hooks()->add_action('app_admin_footer', 'user_security_module_contact_password_strength');

hooks()->add_action('app_admin_footer', 'user_security_module_staff_password_strength');

hooks()->add_action('app_admin_authentication_head', 'user_security_module_reset_password_strength');

hooks()->add_action('app_customers_footer', 'user_security_module_client_portal_profile_password_strength');

hooks()->add_action('app_customers_footer', 'user_security_module_client_reset_password_strength');

hooks()->add_action('app_customers_footer', 'user_security_module_contact_page_password_strength');

hooks()->add_action('app_customers_footer', 'user_security_module_register_password_strength');

hooks()->add_action('after_client_profile_password_form_loaded', 'user_security_module_contact_two_factor_section');

hooks()->add_action('before_client_login', 'user_security_module_enforce_contact_two_factor');

// New accounts get Email 2FA enabled by default
hooks()->add_action('staff_member_created', 'user_security_enable_email_2fa_for_new_staff');

hooks()->add_action('contact_created', 'user_security_enable_email_2fa_for_new_contact');

/**
 * Load the module helper
 */
$CI = &get_instance();
$CI->load->helper(USER_SECURITY_MODULE_NAME . '/user_security');

/**
 * Edit profile page: 2FA is managed by admins from Security Protocol, so staff don't see
 * (or change) their own Two Factor Authentication section.
 */
function user_security_module_hide_staff_profile_two_factor()
{
    $CI = &get_instance();
    if ($CI->uri->segment(2) !== 'staff' || $CI->uri->segment(3) !== 'edit_profile') {
        return;
    }
?>
    <script>
        $(function() {
            var $form = $('#two_factor_auth_form');
            $form.prev('h4').hide();
            $form.hide();
        });
    </script>
<?php
}

function user_security_module_activation_hook()
{
    require_once __DIR__ . '/install.php';
}

function user_security_module_deactivation_hook()
{
    require_once(__DIR__ . '/uninstall.php');
}

function staff_handle_failed_login_attempt($data)
{
    if (empty($data['is_staff_member'])) {
        return;
    }

    $CI   = &get_instance();
    $user = $data['user'];

    $new_attempts = (int) $user->failed_login_attempts + 1;
    $update       = ['failed_login_attempts' => $new_attempts];

    if ($new_attempts >= 3) {
        $update['active']        = 0;
        $update['lockout_until'] = date('Y-m-d H:i:s', strtotime('+3 hours'));
        user_security_log('staff_locked', 'Staff Account Temporarily Locked for 3 Hours After Failed Login Attempts', $user->staffid, null, $user->email);
        staff_send_lockout_notification($user, $CI);
    }

    $CI->db->where('staffid', $user->staffid);
    $CI->db->update(db_prefix() . 'staff', $update);
}

function staff_send_lockout_notification($locked_user, $CI)
{
    if (strlen(get_option('smtp_host')) == 0 || strlen(get_option('smtp_password')) == 0 || strlen(get_option('smtp_username')) == 0) {
        return;
    }

    $CI->db->distinct();
    $CI->db->select(db_prefix() . 'staff.staffid as staffid, ' . db_prefix() . 'staff.firstname as firstname, ' . db_prefix() . 'staff.lastname as lastname, ' . db_prefix() . 'staff.email as email');
    $CI->db->join(db_prefix() . 'staff_permissions', db_prefix() . 'staff_permissions.staff_id = ' . db_prefix() . 'staff.staffid', 'inner');
    $CI->db->where(db_prefix() . 'staff_permissions.feature', 'user_security');
    $CI->db->where(db_prefix() . 'staff_permissions.capability', 'lockout_notification');
    $CI->db->where(db_prefix() . 'staff.active', 1);
    $CI->db->where(db_prefix() . 'staff.email !=', '');
    $staff_recipients = $CI->db->get(db_prefix() . 'staff')->result_array();

    $settings_email = get_option('lockout_notification');

    if (empty($staff_recipients) && empty($settings_email)) {
        return;
    }

    $locked_name  = $locked_user->firstname . ' ' . $locked_user->lastname;
    $locked_email = $locked_user->email;
    $ip           = $CI->input->ip_address();
    $time         = date('Y-m-d H:i:s');
    $from_name    = get_option('companyname') != '' ? get_option('companyname') : 'System';
    $subject      = 'Security Alert: Staff Account Locked - ' . $locked_name;

    $CI->load->config('email');
    $CI->load->library('email');

    $build_body = function ($greeting) use ($locked_name, $locked_email, $ip, $time) {
        $body  = get_option('email_header');
        $body .= '<p>' . $greeting . '</p>';
        $body .= '<p>This is an automated security alert. The following staff account has been <strong>deactivated</strong> due to <strong>3 consecutive failed login attempts</strong>.</p>';
        $body .= '<table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;font-family:Arial,sans-serif;font-size:13px;">';
        $body .= '<tr><td><strong>Name</strong></td><td>' . $locked_name . '</td></tr>';
        $body .= '<tr><td><strong>Email</strong></td><td>' . $locked_email . '</td></tr>';
        $body .= '<tr><td><strong>IP Address</strong></td><td>' . $ip . '</td></tr>';
        $body .= '<tr><td><strong>Time</strong></td><td>' . $time . '</td></tr>';
        $body .= '</table>';
        $body .= '<p>Please review and reactivate the account manually if this was a legitimate user.</p>';
        $body .= get_option('email_footer');
        return $body;
    };

    // Send to flagged staff members
    foreach ($staff_recipients as $recipient) {
        $template          = new StdClass();
        $template->message = $build_body('Dear ' . $recipient['firstname'] . ' ' . $recipient['lastname'] . ',');
        $template->fromname = $from_name;
        $template->subject  = $subject;
        $template           = parse_email_template($template);

        $CI->email->initialize();
        $CI->email->clear(true);
        $CI->email->set_newline(config_item('newline'));
        $CI->email->set_crlf(config_item('crlf'));
        $CI->email->from(get_option('smtp_email'), $template->fromname);
        $CI->email->to($recipient['email']);
        $CI->email->subject($template->subject);
        $CI->email->message($template->message);
        $CI->email->send(true);
    }

    // Send to the settings-configured email address
    if (!empty($settings_email)) {
        $template          = new StdClass();
        $template->message = $build_body('Dear Security Team,');
        $template->fromname = $from_name;
        $template->subject  = $subject;
        $template           = parse_email_template($template);

        $CI->email->initialize();
        $CI->email->clear(true);
        $CI->email->set_newline(config_item('newline'));
        $CI->email->set_crlf(config_item('crlf'));
        $CI->email->from(get_option('smtp_email'), $template->fromname);
        $CI->email->to($settings_email);
        $CI->email->subject($template->subject);
        $CI->email->message($template->message);
        $CI->email->send(true);
    }
}

function staff_reset_failed_login_attempts($data)
{
    $CI = &get_instance();
    $CI->db->where('staffid', $data['userid']);
    $CI->db->update(db_prefix() . 'staff', ['failed_login_attempts' => 0]);
}

function contact_handle_failed_login_attempt($data)
{
    if (!empty($data['is_staff_member'])) {
        return;
    }

    $CI   = &get_instance();
    $user = $data['user'];

    $new_attempts = (int) $user->failed_login_attempts + 1;
    $update       = ['failed_login_attempts' => $new_attempts];

    if ($new_attempts >= 3) {
        $update['active']        = 0;
        $update['lockout_until'] = date('Y-m-d H:i:s', strtotime('+3 hours'));
        user_security_log('contact_locked', 'Contact Account Temporarily Locked for 3 Hours After Failed Login Attempts', null, $user->id, $user->email);
        contact_send_lockout_notification($user, $CI);
    }

    $CI->db->where('id', $user->id);
    $CI->db->update(db_prefix() . 'contacts', $update);
}

function contact_reset_failed_login_attempts($data)
{
    $CI = &get_instance();
    $CI->db->where('id', $data['contact_user_id']);
    $CI->db->update(db_prefix() . 'contacts', ['failed_login_attempts' => 0]);
}

function contact_send_lockout_notification($locked_user, $CI)
{
    if (strlen(get_option('smtp_host')) == 0 || strlen(get_option('smtp_password')) == 0 || strlen(get_option('smtp_username')) == 0) {
        return;
    }

    $CI->db->distinct();
    $CI->db->select(db_prefix() . 'staff.staffid as staffid, ' . db_prefix() . 'staff.firstname as firstname, ' . db_prefix() . 'staff.lastname as lastname, ' . db_prefix() . 'staff.email as email');
    $CI->db->join(db_prefix() . 'staff_permissions', db_prefix() . 'staff_permissions.staff_id = ' . db_prefix() . 'staff.staffid', 'inner');
    $CI->db->where(db_prefix() . 'staff_permissions.feature', 'user_security');
    $CI->db->where(db_prefix() . 'staff_permissions.capability', 'lockout_notification');
    $CI->db->where(db_prefix() . 'staff.active', 1);
    $CI->db->where(db_prefix() . 'staff.email !=', '');
    $staff_recipients = $CI->db->get(db_prefix() . 'staff')->result_array();

    $settings_email = get_option('lockout_notification');

    if (empty($staff_recipients) && empty($settings_email)) {
        return;
    }

    $locked_name  = $locked_user->firstname . ' ' . $locked_user->lastname;
    $locked_email = $locked_user->email;
    $ip           = $CI->input->ip_address();
    $time         = date('Y-m-d H:i:s');
    $from_name    = get_option('companyname') != '' ? get_option('companyname') : 'System';
    $subject      = 'Security Alert: Contact Account Locked - ' . $locked_name;

    $CI->load->config('email');
    $CI->load->library('email');

    $build_body = function ($greeting) use ($locked_name, $locked_email, $ip, $time) {
        $body  = get_option('email_header');
        $body .= '<p>' . $greeting . '</p>';
        $body .= '<p>This is an automated security alert. The following contact account has been <strong>deactivated</strong> due to <strong>3 consecutive failed login attempts</strong>.</p>';
        $body .= '<table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;font-family:Arial,sans-serif;font-size:13px;">';
        $body .= '<tr><td><strong>Name</strong></td><td>' . $locked_name . '</td></tr>';
        $body .= '<tr><td><strong>Email</strong></td><td>' . $locked_email . '</td></tr>';
        $body .= '<tr><td><strong>IP Address</strong></td><td>' . $ip . '</td></tr>';
        $body .= '<tr><td><strong>Time</strong></td><td>' . $time . '</td></tr>';
        $body .= '</table>';
        $body .= '<p>Please review and reactivate the account manually if this was a legitimate user.</p>';
        $body .= get_option('email_footer');
        return $body;
    };

    // Send to flagged staff members
    foreach ($staff_recipients as $recipient) {
        $template           = new StdClass();
        $template->message  = $build_body('Dear ' . $recipient['firstname'] . ' ' . $recipient['lastname'] . ',');
        $template->fromname = $from_name;
        $template->subject  = $subject;
        $template           = parse_email_template($template);

        $CI->email->initialize();
        $CI->email->clear(true);
        $CI->email->set_newline(config_item('newline'));
        $CI->email->set_crlf(config_item('crlf'));
        $CI->email->from(get_option('smtp_email'), $template->fromname);
        $CI->email->to($recipient['email']);
        $CI->email->subject($template->subject);
        $CI->email->message($template->message);
        $CI->email->send(true);
    }

    // Send to the settings-configured email address
    if (!empty($settings_email)) {
        $template           = new StdClass();
        $template->message  = $build_body('Dear Security Team,');
        $template->fromname = $from_name;
        $template->subject  = $subject;
        $template           = parse_email_template($template);

        $CI->email->initialize();
        $CI->email->clear(true);
        $CI->email->set_newline(config_item('newline'));
        $CI->email->set_crlf(config_item('crlf'));
        $CI->email->from(get_option('smtp_email'), $template->fromname);
        $CI->email->to($settings_email);
        $CI->email->subject($template->subject);
        $CI->email->message($template->message);
        $CI->email->send(true);
    }
}

function user_security_module_admin_init()
{
    $CI = &get_instance();

    $user_security_capabilities = [];

    $user_security_capabilities['capabilities'] = [
        'lockout_notification'         => _l('permission_lockout_notification'),
    ];

    register_staff_capabilities('user_security', $user_security_capabilities, _l('user_security'));

    if (is_admin()) {
        $CI->app_menu->add_setup_menu_item('user_security', [
            'slug'     => 'security-protocol',
            'name'     => _l('security_protocol'),
            'href'     => admin_url('user_security/security_protocol'),
            'position' => 55,
            'badge'    => [],
        ]);
    }
}

function user_security_module_reset_password_strength()
{
?>
    <style>
        #us_reset_pw_bar {
            margin-top: 8px;
            display: none;
        }

        #us_reset_pw_bar .us-lbl {
            font-size: 12px;
            display: block;
            margin-bottom: 4px;
        }

        #us_reset_pw_bar ul {
            list-style: none;
            padding: 0;
            margin: 4px 0 0;
            font-size: 12px;
            color: #6b7280;
        }

        #us_reset_pw_bar .us-ok {
            color: #22c55e;
        }

        #us_reset_pw_bar .us-fail {
            color: #ef4444;
        }

        .us-pw-error {
            color: #ef4444;
            font-size: 12px;
            margin-top: 4px;
            display: none;
        }
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var body = document.body;
            if (!body.classList.contains('reset-password') && !body.classList.contains('set-password')) return;

            var pwInput = document.querySelector('input[name="password"]');
            if (!pwInput) return;

            var barHtml =
                '<div id="us_reset_pw_bar">' +
                '<span class="us-lbl" id="us_rs_lbl"></span>' +
                '<ul>' +
                '<li id="us_rs_r1"><span class="us-fail">&#x2715;</span> Min. 8 characters</li>' +
                '<li id="us_rs_r2"><span class="us-fail">&#x2715;</span> Uppercase letter (A-Z)</li>' +
                '<li id="us_rs_r3"><span class="us-fail">&#x2715;</span> Lowercase letter (a-z)</li>' +
                '<li id="us_rs_r4"><span class="us-fail">&#x2715;</span> Number (0-9)</li>' +
                '<li id="us_rs_r5"><span class="us-fail">&#x2715;</span> Special character (!@#$...)</li>' +
                '</ul>' +
                '</div>' +
                '<div class="us-pw-error" id="us_rs_err">Password must be at least 8 characters and include uppercase, lowercase, number, and special character.</div>';

            pwInput.insertAdjacentHTML('afterend', barHtml);

            var bar = document.getElementById('us_reset_pw_bar');
            var lbl = document.getElementById('us_rs_lbl');
            var err = document.getElementById('us_rs_err');
            var reqs = [document.getElementById('us_rs_r1'), document.getElementById('us_rs_r2'), document.getElementById('us_rs_r3'), document.getElementById('us_rs_r4'), document.getElementById('us_rs_r5')];
            var colors = ['#ef4444', '#f97316', '#eab308', '#84cc16', '#22c55e'];
            var labels = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong'];

            function checkPw(val) {
                return [val.length >= 8, /[A-Z]/.test(val), /[a-z]/.test(val), /[0-9]/.test(val), /[^A-Za-z0-9]/.test(val)];
            }

            function updateReq(el, met, text) {
                el.innerHTML = (met ? '<span class="us-ok">&#x2713;</span>' : '<span class="us-fail">&#x2715;</span>') + ' ' + text;
            }

            var reqTexts = ['Min. 8 characters', 'Uppercase letter (A-Z)', 'Lowercase letter (a-z)', 'Number (0-9)', 'Special character (!@#$...)'];

            pwInput.addEventListener('input', function() {
                var val = this.value;
                if (val.length === 0) {
                    bar.style.display = 'none';
                    return;
                }
                bar.style.display = 'block';
                var checks = checkPw(val);
                checks.forEach(function(met, i) {
                    updateReq(reqs[i], met, reqTexts[i]);
                });
                var score = checks.filter(Boolean).length;
                lbl.textContent = labels[score - 1] || '';
                lbl.style.color = colors[score - 1] || '';
            });

            pwInput.closest('form').addEventListener('submit', function(e) {
                var checks = checkPw(pwInput.value);
                if (!checks.every(Boolean)) {
                    e.preventDefault();
                    err.style.display = 'block';
                    bar.style.display = 'block';
                    checks.forEach(function(met, i) {
                        updateReq(reqs[i], met, reqTexts[i]);
                    });
                } else {
                    err.style.display = 'none';
                }
            });
        });
    </script>
<?php
}

function user_security_module_staff_password_strength()
{
?>
    <script>
        (function($) {
            $(function() {
                // Shared strongPassword validator registration
                if (!$.validator.methods.strongPassword) {
                    $.validator.addMethod('strongPassword', function(value, element) {
                        if (value === '') return true;
                        return /[A-Z]/.test(value) &&
                            /[a-z]/.test(value) &&
                            /[0-9]/.test(value) &&
                            /[^A-Za-z0-9]/.test(value) &&
                            value.length >= 8;
                    }, 'Password must be at least 8 characters and include uppercase, lowercase, number, and special character.');
                }

                function usStrengthBar(prefix) {
                    return '<div id="us_' + prefix + '_bar" class="tw-mt-2" style="display:none;">' +
                        '<small id="us_' + prefix + '_lbl" class="text-muted"></small>' +
                        '<ul class="tw-mt-1 tw-text-xs tw-text-gray-500 tw-list-none tw-pl-0">' +
                        '<li id="us_' + prefix + '_r1"><i class="fa fa-times text-danger"></i> Min. 8 characters</li>' +
                        '<li id="us_' + prefix + '_r2"><i class="fa fa-times text-danger"></i> Uppercase letter (A-Z)</li>' +
                        '<li id="us_' + prefix + '_r3"><i class="fa fa-times text-danger"></i> Lowercase letter (a-z)</li>' +
                        '<li id="us_' + prefix + '_r4"><i class="fa fa-times text-danger"></i> Number (0-9)</li>' +
                        '<li id="us_' + prefix + '_r5"><i class="fa fa-times text-danger"></i> Special character (!@#$...)</li>' +
                        '</ul>' +
                        '</div>';
                }

                function usWireStrength($input, prefix) {
                    $input.on('input', function() {
                        var val = $(this).val();
                        if (val.length === 0) {
                            $('#us_' + prefix + '_bar').hide();
                            return;
                        }
                        $('#us_' + prefix + '_bar').show();
                        var checks = [val.length >= 8, /[A-Z]/.test(val), /[a-z]/.test(val), /[0-9]/.test(val), /[^A-Za-z0-9]/.test(val)];
                        for (var r = 1; r <= 5; r++) {
                            var $el = $('#us_' + prefix + '_r' + r);
                            var txt = $el.text().trim();
                            $el.html((checks[r - 1] ? '<i class="fa fa-check text-success"></i>' : '<i class="fa fa-times text-danger"></i>') + ' ' + txt);
                        }
                        var score = checks.filter(Boolean).length;
                        var colors = {
                            1: '#ef4444',
                            2: '#f97316',
                            3: '#eab308',
                            4: '#84cc16',
                            5: '#22c55e'
                        };
                        var labels = {
                            1: 'Very Weak',
                            2: 'Weak',
                            3: 'Fair',
                            4: 'Good',
                            5: 'Strong'
                        };
                        $('#us_' + prefix + '_lbl').text(labels[score] || '').css('color', colors[score] || '');
                    });
                }

                // --- Add / Edit staff member form ---
                var $pw = $('.staff-form input.password[name="password"]');
                if ($pw.length) {
                    $pw.attr('id', 'us_staff_password');
                    $pw.closest('.input-group').after(usStrengthBar('staff'));
                    usWireStrength($pw, 'staff');

                    // app_admin_footer fires before the view's inline <script> (appValidateForm),
                    // so defer .rules('add') to the macrotask queue via setTimeout(0).
                    setTimeout(function() {
                        try {
                            $pw.rules('add', {
                                strongPassword: true,
                                messages: {
                                    strongPassword: 'Password must be at least 8 characters and include uppercase, lowercase, number, and special character.'
                                }
                            });
                        } catch (e) {}
                    }, 0);

                    generatePassword = function(field) {
                        var upper = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ',
                            lower = 'abcdefghijklmnopqrstuvwxyz',
                            numbers = '0123456789',
                            special = '!@#$%^&*()-_=+[]{}|;:,.<>?';
                        var all = upper + lower + numbers + special;
                        var pwd = [
                            upper.charAt(Math.floor(Math.random() * upper.length)),
                            lower.charAt(Math.floor(Math.random() * lower.length)),
                            numbers.charAt(Math.floor(Math.random() * numbers.length)),
                            special.charAt(Math.floor(Math.random() * special.length))
                        ];
                        for (var i = pwd.length; i < 12; i++) {
                            pwd.push(all.charAt(Math.floor(Math.random() * all.length)));
                        }
                        pwd = pwd.sort(function() {
                            return Math.random() - 0.5;
                        });
                        var retVal = pwd.join('');
                        $(field).parents().find('input.password').val(retVal);
                        $('#us_staff_password').val(retVal).trigger('input');
                    };
                }

                // --- Edit profile: Change your password form ---
                var $profilePw = $('#staff_password_change_form #newpassword');
                if ($profilePw.length) {
                    $profilePw.after(usStrengthBar('profile'));
                    usWireStrength($profilePw, 'profile');

                    setTimeout(function() {
                        try {
                            $profilePw.rules('add', {
                                strongPassword: true,
                                messages: {
                                    strongPassword: 'Password must be at least 8 characters and include uppercase, lowercase, number, and special character.'
                                }
                            });
                        } catch (e) {}
                    }, 0);
                }
            });
        })(jQuery);
    </script>
<?php
}

function user_security_module_client_reset_password_strength()
{
    $CI = &get_instance();
    if ($CI->uri->segment(1) !== 'authentication' || $CI->uri->segment(2) !== 'reset_password') {
        return;
    }
?>
    <script>
        (function($) {
            $(function() {
                var $pw = $('input[name="password"]').first();
                if (!$pw.length) return;

                var strengthBarHtml =
                    '<div id="us_crp_bar" class="tw-mt-2" style="display:none;">' +
                    '<small id="us_crp_lbl" class="text-muted"></small>' +
                    '<ul class="tw-mt-1 tw-text-xs tw-text-gray-500 tw-list-none tw-pl-0">' +
                    '<li id="us_crp_r1"><i class="fa fa-times text-danger"></i> Min. 8 characters</li>' +
                    '<li id="us_crp_r2"><i class="fa fa-times text-danger"></i> Uppercase letter (A-Z)</li>' +
                    '<li id="us_crp_r3"><i class="fa fa-times text-danger"></i> Lowercase letter (a-z)</li>' +
                    '<li id="us_crp_r4"><i class="fa fa-times text-danger"></i> Number (0-9)</li>' +
                    '<li id="us_crp_r5"><i class="fa fa-times text-danger"></i> Special character (!@#$...)</li>' +
                    '</ul>' +
                    '</div>' +
                    '<div id="us_crp_err" style="color:#ef4444;font-size:12px;margin-top:4px;display:none;">' +
                    'Password must be at least 8 characters and include uppercase, lowercase, number, and special character.' +
                    '</div>';

                $pw.after(strengthBarHtml);

                var reqIds = ['us_crp_r1', 'us_crp_r2', 'us_crp_r3', 'us_crp_r4', 'us_crp_r5'];
                var reqTexts = ['Min. 8 characters', 'Uppercase letter (A-Z)', 'Lowercase letter (a-z)', 'Number (0-9)', 'Special character (!@#$...)'];

                function checkPw(val) {
                    return [val.length >= 8, /[A-Z]/.test(val), /[a-z]/.test(val), /[0-9]/.test(val), /[^A-Za-z0-9]/.test(val)];
                }

                function setReq(id, met, txt) {
                    $('#' + id).html((met ? '<i class="fa fa-check text-success"></i>' : '<i class="fa fa-times text-danger"></i>') + ' ' + txt);
                }

                $pw.on('input', function() {
                    var val = $(this).val();
                    if (val.length === 0) {
                        $('#us_crp_bar').hide();
                        return;
                    }
                    $('#us_crp_bar').show();
                    var checks = checkPw(val);
                    $.each(checks, function(i, met) {
                        setReq(reqIds[i], met, reqTexts[i]);
                    });
                    var score = checks.filter(Boolean).length;
                    var colors = {
                        1: '#ef4444',
                        2: '#f97316',
                        3: '#eab308',
                        4: '#84cc16',
                        5: '#22c55e'
                    };
                    var labels = {
                        1: 'Very Weak',
                        2: 'Weak',
                        3: 'Fair',
                        4: 'Good',
                        5: 'Strong'
                    };
                    $('#us_crp_lbl').text(labels[score] || '').css('color', colors[score] || '');
                });

                $pw.closest('form').on('submit', function(e) {
                    var checks = checkPw($pw.val());
                    var valid = checks.every(function(c) {
                        return c;
                    });
                    if (!valid) {
                        e.preventDefault();
                        $('#us_crp_err').show();
                        $('#us_crp_bar').show();
                        $.each(checks, function(i, met) {
                            setReq(reqIds[i], met, reqTexts[i]);
                        });
                    } else {
                        $('#us_crp_err').hide();
                    }
                });
            });
        })(jQuery);
    </script>
<?php
}

function user_security_module_client_portal_profile_password_strength()
{
    $CI = &get_instance();
    if ($CI->uri->segment(1) !== 'clients' || $CI->uri->segment(2) !== 'profile') {
        return;
    }
?>
    <script>
        (function($) {
            $(function() {
                var strengthBarHtml =
                    '<div id="contact_profile_pw_strength_bar" class="tw-mt-2" style="display:none;">' +
                    '<small id="cpw_strength_label" class="text-muted"></small>' +
                    '<ul class="tw-mt-1 tw-text-xs tw-text-gray-500 tw-list-none tw-pl-0">' +
                    '<li id="cpw_req_length"><i class="fa fa-times text-danger"></i> Min. 8 characters</li>' +
                    '<li id="cpw_req_upper"><i class="fa fa-times text-danger"></i> Uppercase letter (A-Z)</li>' +
                    '<li id="cpw_req_lower"><i class="fa fa-times text-danger"></i> Lowercase letter (a-z)</li>' +
                    '<li id="cpw_req_number"><i class="fa fa-times text-danger"></i> Number (0-9)</li>' +
                    '<li id="cpw_req_special"><i class="fa fa-times text-danger"></i> Special character (!@#$...)</li>' +
                    '</ul>' +
                    '</div>';

                $('#newpassword').after(strengthBarHtml);

                if (!$.validator.methods.strongPassword) {
                    $.validator.addMethod('strongPassword', function(value, element) {
                        if (value === '') return true;
                        return /[A-Z]/.test(value) &&
                            /[a-z]/.test(value) &&
                            /[0-9]/.test(value) &&
                            /[^A-Za-z0-9]/.test(value) &&
                            value.length >= 8;
                    }, 'Password must be at least 8 characters and include uppercase, lowercase, number, and special character.');
                }

                $('#newpassword').on('input', function() {
                    var val = $(this).val();
                    if (val.length === 0) {
                        $('#contact_profile_pw_strength_bar').hide();
                        return;
                    }
                    $('#contact_profile_pw_strength_bar').show();
                    var hasLength = val.length >= 8;
                    var hasUpper = /[A-Z]/.test(val);
                    var hasLower = /[a-z]/.test(val);
                    var hasNumber = /[0-9]/.test(val);
                    var hasSpecial = /[^A-Za-z0-9]/.test(val);

                    function setReq(id, met) {
                        var $el = $('#' + id);
                        var txt = $el.text().trim();
                        $el.html((met ? '<i class="fa fa-check text-success"></i>' : '<i class="fa fa-times text-danger"></i>') + ' ' + txt);
                    }
                    setReq('cpw_req_length', hasLength);
                    setReq('cpw_req_upper', hasUpper);
                    setReq('cpw_req_lower', hasLower);
                    setReq('cpw_req_number', hasNumber);
                    setReq('cpw_req_special', hasSpecial);
                    var score = [hasLength, hasUpper, hasLower, hasNumber, hasSpecial].filter(Boolean).length;
                    var colors = {
                        1: '#ef4444',
                        2: '#f97316',
                        3: '#eab308',
                        4: '#84cc16',
                        5: '#22c55e'
                    };
                    var labels = {
                        1: 'Very Weak',
                        2: 'Weak',
                        3: 'Fair',
                        4: 'Good',
                        5: 'Strong'
                    };
                    $('#cpw_strength_label').text(labels[score] || '').css('color', colors[score] || '');
                });

                appValidateForm($('.contact-profile-change-password-section form'), {
                    oldpassword: 'required',
                    newpassword: {
                        required: true,
                        strongPassword: true
                    },
                    newpasswordr: {
                        equalTo: '#newpassword'
                    }
                });
            });
        })(jQuery);
    </script>
<?php
}

function user_security_module_contact_page_password_strength()
{
    $CI = &get_instance();
    if ($CI->uri->segment(1) !== 'contacts' || $CI->uri->segment(2) !== 'contact') {
        return;
    }
?>
    <script>
        (function($) {
            $(function() {
                var $pw = $('#contact-form .client_password_set_wrapper input[name="password"]');
                if (!$pw.length) return;

                $pw.attr('id', 'us_contact_pg_pw');

                var strengthBarHtml =
                    '<div id="us_cpg_bar" class="tw-mt-2" style="display:none;">' +
                    '<small id="us_cpg_lbl" class="text-muted"></small>' +
                    '<ul class="tw-mt-1 tw-text-xs tw-text-gray-500 tw-list-none tw-pl-0">' +
                    '<li id="us_cpg_r1"><i class="fa fa-times text-danger"></i> Min. 8 characters</li>' +
                    '<li id="us_cpg_r2"><i class="fa fa-times text-danger"></i> Uppercase letter (A-Z)</li>' +
                    '<li id="us_cpg_r3"><i class="fa fa-times text-danger"></i> Lowercase letter (a-z)</li>' +
                    '<li id="us_cpg_r4"><i class="fa fa-times text-danger"></i> Number (0-9)</li>' +
                    '<li id="us_cpg_r5"><i class="fa fa-times text-danger"></i> Special character (!@#$...)</li>' +
                    '</ul>' +
                    '</div>';

                $pw.closest('.input-group').after(strengthBarHtml);

                var reqIds = ['us_cpg_r1', 'us_cpg_r2', 'us_cpg_r3', 'us_cpg_r4', 'us_cpg_r5'];
                var reqTexts = ['Min. 8 characters', 'Uppercase letter (A-Z)', 'Lowercase letter (a-z)', 'Number (0-9)', 'Special character (!@#$...)'];

                function checkPw(val) {
                    return [val.length >= 8, /[A-Z]/.test(val), /[a-z]/.test(val), /[0-9]/.test(val), /[^A-Za-z0-9]/.test(val)];
                }

                function setReq(id, met, txt) {
                    $('#' + id).html((met ? '<i class="fa fa-check text-success"></i>' : '<i class="fa fa-times text-danger"></i>') + ' ' + txt);
                }

                $pw.on('input', function() {
                    var val = $(this).val();
                    if (val.length === 0) {
                        $('#us_cpg_bar').hide();
                        return;
                    }
                    $('#us_cpg_bar').show();
                    var checks = checkPw(val);
                    $.each(checks, function(i, met) {
                        setReq(reqIds[i], met, reqTexts[i]);
                    });
                    var score = checks.filter(Boolean).length;
                    var colors = {
                        1: '#ef4444',
                        2: '#f97316',
                        3: '#eab308',
                        4: '#84cc16',
                        5: '#22c55e'
                    };
                    var labels = {
                        1: 'Very Weak',
                        2: 'Weak',
                        3: 'Fair',
                        4: 'Good',
                        5: 'Strong'
                    };
                    $('#us_cpg_lbl').text(labels[score] || '').css('color', colors[score] || '');
                });

                if (!$.validator.methods.strongPassword) {
                    $.validator.addMethod('strongPassword', function(value, element) {
                        if (value === '') return true;
                        return /[A-Z]/.test(value) && /[a-z]/.test(value) && /[0-9]/.test(value) && /[^A-Za-z0-9]/.test(value) && value.length >= 8;
                    }, 'Password must be at least 8 characters and include uppercase, lowercase, number, and special character.');
                }

                appValidateForm($('#contact-form'), {
                    password: {
                        strongPassword: true
                    }
                });

                generatePassword = function() {
                    var upper = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ',
                        lower = 'abcdefghijklmnopqrstuvwxyz',
                        numbers = '0123456789',
                        special = '!@#$%^&*()-_=+[]{}|;:,.<>?';
                    var all = upper + lower + numbers + special;
                    var pwd = [
                        upper.charAt(Math.floor(Math.random() * upper.length)),
                        lower.charAt(Math.floor(Math.random() * lower.length)),
                        numbers.charAt(Math.floor(Math.random() * numbers.length)),
                        special.charAt(Math.floor(Math.random() * special.length))
                    ];
                    for (var i = pwd.length; i < 12; i++) {
                        pwd.push(all.charAt(Math.floor(Math.random() * all.length)));
                    }
                    pwd = pwd.sort(function() {
                        return Math.random() - 0.5;
                    });
                    $('#us_contact_pg_pw').val(pwd.join('')).trigger('input');
                };
            });
        })(jQuery);
    </script>
<?php
}

function user_security_module_register_password_strength()
{
    $CI = &get_instance();
    if ($CI->uri->segment(1) !== 'authentication' || $CI->uri->segment(2) !== 'register') {
        return;
    }
?>
    <script>
        (function($) {
            $(function() {
                var $pw = $('#register-form #password');
                if (!$pw.length) return;

                var strengthBarHtml =
                    '<div id="us_reg_bar" class="tw-mt-2" style="display:none;">' +
                    '<small id="us_reg_lbl" class="text-muted"></small>' +
                    '<ul class="tw-mt-1 tw-text-xs tw-text-gray-500 tw-list-none tw-pl-0">' +
                    '<li id="us_reg_r1"><i class="fa fa-times text-danger"></i> Min. 8 characters</li>' +
                    '<li id="us_reg_r2"><i class="fa fa-times text-danger"></i> Uppercase letter (A-Z)</li>' +
                    '<li id="us_reg_r3"><i class="fa fa-times text-danger"></i> Lowercase letter (a-z)</li>' +
                    '<li id="us_reg_r4"><i class="fa fa-times text-danger"></i> Number (0-9)</li>' +
                    '<li id="us_reg_r5"><i class="fa fa-times text-danger"></i> Special character (!@#$...)</li>' +
                    '</ul>' +
                    '</div>';

                $pw.after(strengthBarHtml);

                var reqIds = ['us_reg_r1', 'us_reg_r2', 'us_reg_r3', 'us_reg_r4', 'us_reg_r5'];
                var reqTexts = ['Min. 8 characters', 'Uppercase letter (A-Z)', 'Lowercase letter (a-z)', 'Number (0-9)', 'Special character (!@#$...)'];

                function checkPw(val) {
                    return [val.length >= 8, /[A-Z]/.test(val), /[a-z]/.test(val), /[0-9]/.test(val), /[^A-Za-z0-9]/.test(val)];
                }

                function setReq(id, met, txt) {
                    $('#' + id).html((met ? '<i class="fa fa-check text-success"></i>' : '<i class="fa fa-times text-danger"></i>') + ' ' + txt);
                }

                $pw.on('input', function() {
                    var val = $(this).val();
                    if (val.length === 0) {
                        $('#us_reg_bar').hide();
                        return;
                    }
                    $('#us_reg_bar').show();
                    var checks = checkPw(val);
                    $.each(checks, function(i, met) {
                        setReq(reqIds[i], met, reqTexts[i]);
                    });
                    var score = checks.filter(Boolean).length;
                    var colors = {
                        1: '#ef4444',
                        2: '#f97316',
                        3: '#eab308',
                        4: '#84cc16',
                        5: '#22c55e'
                    };
                    var labels = {
                        1: 'Very Weak',
                        2: 'Weak',
                        3: 'Fair',
                        4: 'Good',
                        5: 'Strong'
                    };
                    $('#us_reg_lbl').text(labels[score] || '').css('color', colors[score] || '');
                });

                if (!$.validator.methods.strongPassword) {
                    $.validator.addMethod('strongPassword', function(value, element) {
                        if (value === '') return true;
                        return /[A-Z]/.test(value) && /[a-z]/.test(value) && /[0-9]/.test(value) && /[^A-Za-z0-9]/.test(value) && value.length >= 8;
                    }, 'Password must be at least 8 characters and include uppercase, lowercase, number, and special character.');
                }

                appValidateForm($('#register-form'), {
                    password: {
                        required: true,
                        strongPassword: true
                    },
                    passwordr: {
                        required: true,
                        equalTo: '#password'
                    }
                });
            });
        })(jQuery);
    </script>
<?php
}

function user_security_module_contact_two_factor_section()
{
    $CI = &get_instance();

    if (!is_client_logged_in()) {
        return;
    }

    $contact = $CI->db->where('id', get_contact_user_id())
        ->get(db_prefix() . 'contacts')
        ->row();

    $two_factor_enabled = isset($contact->two_factor_auth_enabled) ? (int) $contact->two_factor_auth_enabled : 0;
?>
    <h4 class="tw-mt-4 tw-font-bold tw-text-lg tw-text-neutral-700 section-text hide">
        <?= _l('staff_two_factor_authentication'); ?>
    </h4>

    <div class="panel_s hide">
        <div class="panel-body">
            <?= form_open(site_url('staff/contact_two_factor/update'), ['id' => 'contact_two_factor_auth_form']); ?>
            <div class="radio radio-primary">
                <input type="radio" id="contact_two_factor_auth_disabled" name="two_factor_auth" value="off"
                    <?= ($two_factor_enabled == 0) ? 'checked' : ''; ?>>
                <label for="contact_two_factor_auth_disabled"><?= _l('two_factor_authentication_disabed'); ?></label>
            </div>
            <div class="radio radio-primary">
                <input type="radio" id="contact_two_factor_auth_email" name="two_factor_auth" value="email"
                    <?= ($two_factor_enabled == 1) ? 'checked' : ''; ?>>
                <label for="contact_two_factor_auth_email">
                    <i class="fa-regular fa-circle-question" data-placement="right" data-toggle="tooltip"
                        data-title="<?= _l('two_factor_authentication_info'); ?>"></i>
                    <?= _l('enable_two_factor_authentication'); ?>
                </label>
            </div>
            <div class="radio radio-primary">
                <input type="radio" id="contact_google_two_factor_auth" name="two_factor_auth" value="google"
                    <?= ($two_factor_enabled == 2) ? 'checked' : ''; ?>>
                <label for="contact_google_two_factor_auth"><?= _l('enable_google_two_factor_authentication'); ?></label>
            </div>

            <div id="contact_qr_image" class="mtop30 card"></div>
            <?= form_close(); ?>
        </div>
        <div class="panel-footer text-right">
            <button id="contact_submit_2fa" type="submit" form="contact_two_factor_auth_form" class="btn btn-primary">
                <?= _l('clients_edit_profile_update_btn'); ?>
            </button>
        </div>
    </div>

    <script>
        (function($) {
            var contact_qr_loaded = 0;
            var contact_is_g2fa_enabled = <?= $two_factor_enabled; ?>;

            $('input[type=radio][name="two_factor_auth"]').on('change', function() {
                if (this.value === 'google') {
                    if (contact_is_g2fa_enabled == 2) {
                        $('#contact_submit_2fa').prop('disabled', false);
                        return;
                    }
                    if (contact_qr_loaded === 0) {
                        $('#contact_qr_image').load('<?= site_url('staff/contact_two_factor/get_qr'); ?>', function() {
                            contact_qr_loaded = 1;
                            $('#contact_qr_image').show();
                        });
                    } else {
                        $('#contact_qr_image').show();
                    }
                    $('#contact_submit_2fa').prop('disabled', true);
                } else {
                    $('#contact_qr_image').hide();
                    $('#contact_submit_2fa').prop('disabled', false);
                }
            });
        })(jQuery);
    </script>
<?php
}

function user_security_module_contact_password_strength()
{
?>
    <script>
        (function($) {
            var strengthBarHtml =
                '<div id="contact_password_strength_bar" class="tw-mt-2" style="display:none;">' +
                '<small id="cpw_strength_label" class="text-muted"></small>' +
                '<ul class="tw-mt-1 tw-text-xs tw-text-gray-500 tw-list-none tw-pl-0" id="cpw_requirements">' +
                '<li id="creq_length"><i class="fa fa-times text-danger"></i> Min. 8 characters</li>' +
                '<li id="creq_upper"><i class="fa fa-times text-danger"></i> Uppercase letter (A-Z)</li>' +
                '<li id="creq_lower"><i class="fa fa-times text-danger"></i> Lowercase letter (a-z)</li>' +
                '<li id="creq_number"><i class="fa fa-times text-danger"></i> Number (0-9)</li>' +
                '<li id="creq_special"><i class="fa fa-times text-danger"></i> Special character (!@#$...)</li>' +
                '</ul>' +
                '</div>';

            // Delegated real-time strength indicator — set up immediately, works for any future #contact_password
            $(document).on('input', '#contact_password', function() {
                var val = $(this).val();
                if (val.length === 0) {
                    $('#contact_password_strength_bar').hide();
                    return;
                }
                $('#contact_password_strength_bar').show();

                var hasLength = val.length >= 8;
                var hasUpper = /[A-Z]/.test(val);
                var hasLower = /[a-z]/.test(val);
                var hasNumber = /[0-9]/.test(val);
                var hasSpecial = /[^A-Za-z0-9]/.test(val);

                function setReq(id, met) {
                    var $el = $('#' + id);
                    var txt = $el.text().trim();
                    $el.html((met ? '<i class="fa fa-check text-success"></i>' : '<i class="fa fa-times text-danger"></i>') + ' ' + txt);
                }
                setReq('creq_length', hasLength);
                setReq('creq_upper', hasUpper);
                setReq('creq_lower', hasLower);
                setReq('creq_number', hasNumber);
                setReq('creq_special', hasSpecial);
                var score = [hasLength, hasUpper, hasLower, hasNumber, hasSpecial].filter(Boolean).length;
                var colors = {
                    1: '#ef4444',
                    2: '#f97316',
                    3: '#eab308',
                    4: '#84cc16',
                    5: '#22c55e'
                };
                var labels = {
                    1: 'Very Weak',
                    2: 'Weak',
                    3: 'Fair',
                    4: 'Good',
                    5: 'Strong'
                };
                $('#cpw_strength_label').text(labels[score] || '').css('color', colors[score] || '');
            });

            // DOM-ready: by this point client_js.php has been parsed so validate_contact_form is defined
            $(document).ready(function() {
                // Only activate on pages that include the contact form JS
                if (typeof validate_contact_form === 'undefined') return;

                // Register strongPassword validator
                if (!$.validator.methods.strongPassword) {
                    $.validator.addMethod('strongPassword', function(value, element) {
                        if (value === '') return true;
                        return /[A-Z]/.test(value) &&
                            /[a-z]/.test(value) &&
                            /[0-9]/.test(value) &&
                            /[^A-Za-z0-9]/.test(value) &&
                            value.length >= 8;
                    }, 'Password must be at least 8 characters and include uppercase, lowercase, number, and special character.');
                }

                // Wrap validate_contact_form to inject strongPassword after the original sets up jQuery validate
                var _origValidate = validate_contact_form;
                validate_contact_form = function() {
                    _origValidate.apply(this, arguments);
                    $('#contact-form input[name="password"]').rules('add', {
                        strongPassword: true,
                        messages: {
                            strongPassword: 'Password must be at least 8 characters and include uppercase, lowercase, number, and special character.'
                        }
                    });
                };

                // Override generatePassword with a strong version that satisfies all requirements
                generatePassword = function(field) {
                    var upper = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
                    var lower = 'abcdefghijklmnopqrstuvwxyz';
                    var numbers = '0123456789';
                    var special = '!@#$%^&*()-_=+[]{}|;:,.<>?';
                    var all = upper + lower + numbers + special;
                    var pwd = [
                        upper.charAt(Math.floor(Math.random() * upper.length)),
                        lower.charAt(Math.floor(Math.random() * lower.length)),
                        numbers.charAt(Math.floor(Math.random() * numbers.length)),
                        special.charAt(Math.floor(Math.random() * special.length))
                    ];
                    for (var i = pwd.length; i < 12; i++) {
                        pwd.push(all.charAt(Math.floor(Math.random() * all.length)));
                    }
                    pwd = pwd.sort(function() {
                        return Math.random() - 0.5;
                    });
                    var retVal = pwd.join('');
                    $(field).parents().find('input.password').val(retVal);
                    if ($('#contact_password').length) {
                        $('#contact_password').val(retVal).trigger('input');
                    }
                };

                // Watch #contact_data for AJAX content injection (fires each time modal opens)
                var contactDataEl = document.getElementById('contact_data');
                if (!contactDataEl) return;

                new MutationObserver(function() {
                    var $wrapper = $('#contact-form .client_password_set_wrapper');
                    if (!$wrapper.length || $('#contact_password_strength_bar').length) return;

                    $wrapper.find('input[name="password"]').attr('id', 'contact_password');
                    $wrapper.find('.input-group').after(strengthBarHtml);
                }).observe(contactDataEl, {
                    childList: true
                });
            });

        })(jQuery);
    </script>
<?php
}

function user_security_module_enforce_contact_two_factor($data)
{
    // Skip if this is a staff login
    if (!empty($data['is_staff_member'])) {
        return;
    }

    $contact_id = isset($data['contact_user_id']) ? $data['contact_user_id'] : null;
    $client_id  = isset($data['userid']) ? $data['userid'] : null;

    if (!$contact_id || !$client_id) {
        return;
    }

    $CI = &get_instance();

    $contact = $CI->db->where('id', $contact_id)
        ->get(db_prefix() . 'contacts')
        ->row();

    if (!$contact || empty($contact->two_factor_auth_enabled)) {
        return;
    }

    $two_factor_type = (int) $contact->two_factor_auth_enabled;

    // Store pending 2FA identifiers in session before any session login data is set
    $CI->session->set_userdata([
        'tfa_contact_pending_id'        => $contact_id,
        'tfa_contact_pending_client_id' => $client_id,
    ]);

    if ($two_factor_type == 1) {
        // Email 2FA
        $code = generate_two_factor_auth_key() . $contact_id;

        $CI->db->where('id', $contact_id);
        $CI->db->update(db_prefix() . 'contacts', [
            'two_factor_auth_code'           => $code,
            'two_factor_auth_code_requested' => date('Y-m-d H:i:s'),
        ]);

        $sent = staff_module_send_contact_two_factor_email($contact, $code, $CI);

        if (!$sent) {
            $CI->session->unset_userdata('tfa_contact_pending_id');
            $CI->session->unset_userdata('tfa_contact_pending_client_id');
            set_alert('danger', _l('two_factor_auth_failed_to_send_code'));
            redirect(site_url('authentication/login'));
        }

        set_alert('success', _l('two_factor_auth_code_sent_successfully', $contact->email));
        redirect(site_url('staff/contact_two_factor/login_verify/email'));
    } elseif ($two_factor_type == 2) {
        // Google Authenticator 2FA
        set_alert('success', _l('enter_two_factor_auth_code_from_mobile'));
        redirect(site_url('staff/contact_two_factor/login_verify/app'));
    }
}

function staff_module_send_contact_two_factor_email($contact, $code, $CI)
{
    if (strlen(get_option('smtp_host')) == 0 || strlen(get_option('smtp_password')) == 0 || strlen(get_option('smtp_username')) == 0) {
        return false;
    }

    $from_name = get_option('companyname') != '' ? get_option('companyname') : 'System';

    $template          = new StdClass();
    $template->message = get_option('email_header');
    $template->message .= '<p>Dear ' . $contact->firstname . ' ' . $contact->lastname . ',</p>';
    $template->message .= '<p>Your two factor authentication code is: <strong>' . $code . '</strong></p>';
    $template->message .= '<p>This code expires in 1 hour.</p>';
    $template->message .= get_option('email_footer');
    $template->fromname = $from_name;
    $template->subject  = 'Your Authentication Code - ' . $from_name;
    $template           = parse_email_template($template);

    $CI->load->config('email');
    $CI->load->library('email');
    $CI->email->initialize();
    $CI->email->clear(true);
    $CI->email->set_newline(config_item('newline'));
    $CI->email->set_crlf(config_item('crlf'));
    $CI->email->from(get_option('smtp_email'), $template->fromname);
    $CI->email->to($contact->email);
    $CI->email->subject($template->subject);
    $CI->email->message($template->message);

    return $CI->email->send(true);
}
