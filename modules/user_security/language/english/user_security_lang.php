<?php defined('BASEPATH') or exit('No direct script access allowed');

$lang['user_security'] = 'User Security';
$lang['permission_lockout_notification'] = 'Receive Account Lockout Notifications';
$lang['security_protocol'] = 'Security Protocol';
$lang['lockout_notification'] = 'Receive Account Lockout Notifications';
$lang['lockout_notification_invalid_email'] = 'Please enter a valid email address.';
$lang['lockout_notification_saved'] = 'Lockout notification email saved successfully.';

// Security logs table
$lang['user_security_logs']             = 'Security Logs';
$lang['user_security_log_last_login']   = 'Last Login';
$lang['user_security_account_locked_message'] = 'Due to multiple incorrect login attempts you are locked. You will be restored after 3 hours.';
$lang['user_security_log_date']         = 'Date';
$lang['user_security_log_action']       = 'Action';
$lang['user_security_log_account']      = 'Account';
$lang['user_security_log_email']        = 'Email';
$lang['user_security_log_description']  = 'Description';
$lang['user_security_log_ip']           = 'IP Address';
$lang['user_security_log_system']       = 'System (Cron)';
$lang['user_security_log_unknown_user'] = 'Unknown User';

// Global two-factor authentication
$lang['user_security_2fa_heading']                = 'Two-Factor Authentication';
$lang['user_security_2fa_info']                   = 'Enable turns on Email Two-Factor Authentication for every account of that type that has it off (accounts already using Email or Google Authenticator 2FA are ignored). Disable turns two-factor authentication off for every account of that type. Admin staff are never changed.';
$lang['user_security_2fa_staff']                  = 'Staff Users';
$lang['user_security_2fa_contacts']               = 'Contacts';
$lang['user_security_2fa_enable']                 = 'Enable';
$lang['user_security_2fa_disable']                = 'Disable';
$lang['user_security_2fa_select_option']         = 'Please select Enable or Disable for Staff Users or Contacts before saving.';
$lang['user_security_2fa_confirm_staff_enable']    = 'Email Two-Factor Authentication will be ENABLED for all non-admin staff users.';
$lang['user_security_2fa_confirm_staff_disable']   = 'Two-Factor Authentication will be DISABLED for all non-admin staff users.';
$lang['user_security_2fa_confirm_contact_enable']  = 'Email Two-Factor Authentication will be ENABLED for all contacts.';
$lang['user_security_2fa_confirm_contact_disable'] = 'Two-Factor Authentication will be DISABLED for all contacts.';
$lang['user_security_2fa_confirm_question']        = 'Are you sure you want to continue?';
$lang['user_security_2fa_saved']                = 'Two-factor authentication settings saved successfully.';
$lang['user_security_2fa_smtp_required']          = 'SMTP is not configured. Configure email settings before enabling Email Two-Factor Authentication, otherwise users cannot receive their login code.';
$lang['user_security_2fa_staff_template_inactive'] = 'The "Two Factor Authentication" email template is disabled. Activate it in Setup > Email Templates before enabling it for staff.';

// Selected users two-factor authentication
$lang['user_security_selected_2fa_heading']         = 'Two-Factor Authentication for Selected Users';
$lang['user_security_selected_2fa_info']            = 'Select staff users and/or contacts, choose Enable or Disable and save. Enable turns on Email Two-Factor Authentication only for selected accounts that have it off (accounts already using Email or Google Authenticator 2FA are ignored). Admin staff are not listed.';
$lang['user_security_selected_2fa_select_staff']    = 'Select staff users';
$lang['user_security_selected_2fa_select_contacts'] = 'Search and select contacts';
$lang['user_security_selected_2fa_action']          = 'Email Two-Factor Authentication';
$lang['user_security_selected_2fa_select_users']    = 'Please select at least one staff user or contact.';
$lang['user_security_selected_2fa_select_action']   = 'Please select Enable or Disable.';
$lang['user_security_selected_2fa_confirm_enable']  = 'Email Two-Factor Authentication will be ENABLED for the selected accounts:';
$lang['user_security_selected_2fa_confirm_disable'] = 'Two-Factor Authentication will be DISABLED for the selected accounts:';
$lang['user_security_selected_2fa_saved']           = 'Two-factor authentication updated for %s account(s).';
$lang['user_security_2fa_status_off']               = '2FA Off';
$lang['user_security_2fa_status_email']             = 'Email 2FA';
$lang['user_security_2fa_status_google']            = 'Google 2FA';

$lang['user_security_log_action_staff_2fa_enabled']   = 'Staff 2FA Enabled';
$lang['user_security_log_action_staff_2fa_disabled']   = 'Staff 2FA Disabled';
$lang['user_security_log_action_contact_2fa_enabled']  = 'Contact 2FA Enabled';
$lang['user_security_log_action_contact_2fa_disabled'] = 'Contact 2FA Disabled';

$lang['user_security_log_action_staff_locked']                   = 'Staff Locked';
$lang['user_security_log_action_contact_locked']                 = 'Contact Locked';
$lang['user_security_log_action_staff_reactivated']              = 'Staff Reactivated';
$lang['user_security_log_action_contact_reactivated']            = 'Contact Reactivated';
$lang['user_security_log_action_staff_deactivated_inactivity']   = 'Staff Deactivated (Inactivity)';
$lang['user_security_log_action_contact_deactivated_inactivity'] = 'Contact Deactivated (Inactivity)';
$lang['user_security_log_action_staff_failed_login']             = 'Staff Failed Login';
$lang['user_security_log_action_contact_failed_login']           = 'Contact Failed Login';
$lang['user_security_log_action_staff_non_existing_login']       = 'Unknown User (Staff Login)';
$lang['user_security_log_action_contact_non_existing_login']     = 'Unknown User (Customer Login)';
$lang['user_security_log_action_staff_inactive_login']           = 'Inactive Staff Login';
$lang['user_security_log_action_contact_inactive_login']         = 'Inactive Contact Login';