<?php defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Write an entry to the module's own security log table (tbl_user_security_logs).
 *
 * @param string      $action      Short action key, e.g. 'staff_locked', 'contact_reactivated'
 * @param string      $description Human readable description
 * @param int|null    $staffid     Affected staff member id
 * @param int|null    $contactid   Affected contact id
 * @param string|null $email       Affected account email
 * @param bool        $with_request Store IP / user agent of the current request (false for cron)
 *
 * @return int|false Inserted log id or false
 */
function user_security_log($action, $description, $staffid = null, $contactid = null, $email = null, $with_request = true)
{
    $CI = &get_instance();

    $data = [
        'staffid'     => $staffid ? (int) $staffid : null,
        'contactid'   => $contactid ? (int) $contactid : null,
        'action'      => $action,
        'description' => $description,
        'email'       => $email,
        'ip_address'  => null,
        'user_agent'  => null,
        'date'        => date('Y-m-d H:i:s'),
    ];

    if ($with_request && !is_cli()) {
        $data['ip_address'] = $CI->input->ip_address();
        $data['user_agent'] = substr((string) $CI->input->user_agent(), 0, 255);
    }

    $CI->db->insert(db_prefix() . 'user_security_logs', $data);

    return $CI->db->insert_id() ?: false;
}

/**
 * Readable 2FA status for a two_factor_auth_enabled value (0 off, 1 email, 2 google).
 */
function user_security_2fa_status_label($value)
{
    switch ((int) $value) {
        case 1:
            return _l('user_security_2fa_status_email');
        case 2:
            return _l('user_security_2fa_status_google');
        default:
            return _l('user_security_2fa_status_off');
    }
}

/**
 * Hook: staff_member_created - enable Email 2FA for every new non-admin staff member.
 */
function user_security_enable_email_2fa_for_new_staff($staffid)
{
    $CI = &get_instance();

    $CI->db->where('staffid', (int) $staffid);
    $CI->db->where('admin', 0);
    $CI->db->where('two_factor_auth_enabled', 0);
    $CI->db->update(db_prefix() . 'staff', ['two_factor_auth_enabled' => 1]);

    if ($CI->db->affected_rows() > 0) {
        $staff = $CI->db->select('email')->where('staffid', (int) $staffid)->get(db_prefix() . 'staff')->row();
        user_security_log(
            'staff_2fa_enabled',
            'Email Two-Factor Authentication Enabled by Default for New Staff Member',
            $staffid,
            null,
            $staff ? $staff->email : null
        );
    }
}

/**
 * Hook: contact_created - enable Email 2FA for every new contact.
 */
function user_security_enable_email_2fa_for_new_contact($contact_id)
{
    $CI = &get_instance();

    $CI->db->where('id', (int) $contact_id);
    $CI->db->where('two_factor_auth_enabled', 0);
    $CI->db->update(db_prefix() . 'contacts', ['two_factor_auth_enabled' => 1]);

    if ($CI->db->affected_rows() > 0) {
        $contact = $CI->db->select('email')->where('id', (int) $contact_id)->get(db_prefix() . 'contacts')->row();
        user_security_log(
            'contact_2fa_enabled',
            'Email Two-Factor Authentication Enabled by Default for New Contact',
            null,
            $contact_id,
            $contact ? $contact->email : null
        );
    }
}

/**
 * Hook: failed_login_attempt - user exists but the password is wrong.
 */
function user_security_log_failed_login_attempt($data)
{
    $user     = $data['user'];
    $is_staff = !empty($data['is_staff_member']);
    $attempt  = (int) ($user->failed_login_attempts ?? 0) + 1;

    user_security_log(
        $is_staff ? 'staff_failed_login' : 'contact_failed_login',
        'Failed Login Attempt - Wrong Password (Attempt ' . $attempt . ' of 3)',
        $is_staff ? $user->staffid : null,
        $is_staff ? null : $user->id,
        $user->email
    );
}

/**
 * Hook: non_existent_user_login_attempt - no account with this email.
 */
function user_security_log_non_existent_user_login_attempt($data)
{
    $is_staff = !empty($data['is_staff_member']);

    user_security_log(
        $is_staff ? 'staff_non_existing_login' : 'contact_non_existing_login',
        'Non Existing User Tried to Login (' . ($is_staff ? 'Staff' : 'Customer') . ' Login Page)',
        null,
        null,
        $data['email']
    );
}

/**
 * Hooks: failed_login_attempt / inactive_user_login_attempt - show the "account locked" alert
 * on the staff and contact login pages while a failed-login lockout is active.
 */
function user_security_block_locked_login($data)
{
    $user = $data['user'] ?? null;

    // Only accounts locked by the failed-login lockout (inactive + lockout still running)
    if (!$user || (int) $user->active !== 0 || empty($user->lockout_until) || strtotime($user->lockout_until) <= time()) {
        return;
    }

    set_alert('danger', _l('user_security_account_locked_message'));

    // Redirecting here (before the controller sets its own alert / counts another failed attempt)
    redirect(!empty($data['is_staff_member']) ? admin_url('authentication') : site_url('authentication/login'));
}

/**
 * Hook: inactive_user_login_attempt - correct password but the account is inactive / locked.
 */
function user_security_log_inactive_user_login_attempt($data)
{
    $user     = $data['user'];
    $is_staff = !empty($data['is_staff_member']);

    $description = 'Inactive User Tried to Login';
    if (!empty($user->lockout_until)) {
        $description .= ' (Account Locked Until ' . $user->lockout_until . ')';
    }

    user_security_log(
        $is_staff ? 'staff_inactive_login' : 'contact_inactive_login',
        $description,
        $is_staff ? $user->staffid : null,
        $is_staff ? null : $user->id,
        $user->email
    );
}
