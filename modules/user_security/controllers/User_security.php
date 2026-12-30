<?php defined('BASEPATH') or exit('No direct script access allowed');

class User_security extends AdminController
{
    public function __construct()
    {
        parent::__construct();
    }

    public function security_protocol()
    {
        if (!is_admin()) {
            access_denied('Security Protocol');
        }

        $data['title'] = _l('security_protocol');

        // Non-admin staff for the "selected users" 2FA section
        $data['tfa_staff'] = $this->db->select('staffid, firstname, lastname, email, two_factor_auth_enabled')
            ->where('admin', 0)
            ->where('active', 1)
            ->order_by('firstname', 'ASC')
            ->get(db_prefix() . 'staff')
            ->result_array();

        $this->load->view('security_protocol', $data);
    }

    /**
     * Ajax search for the contacts dropdown (init_ajax_search format: id, name, subtext).
     */
    public function search_2fa_contacts()
    {
        if (!$this->input->is_ajax_request() || !is_admin()) {
            ajax_access_denied();
        }

        $q = trim((string) ($this->input->post('q') ?: $this->input->get('q')));

        $contacts = db_prefix() . 'contacts';
        $clients  = db_prefix() . 'clients';

        $this->db->select($contacts . '.id, ' . $contacts . '.firstname, ' . $contacts . '.lastname, ' . $contacts . '.email, '
            . $contacts . '.two_factor_auth_enabled, ' . $clients . '.company');
        $this->db->join($clients, $clients . '.userid = ' . $contacts . '.userid', 'left');

        if ($q !== '') {
            $this->db->group_start();
            $this->db->like($contacts . '.firstname', $q);
            $this->db->or_like($contacts . '.lastname', $q);
            $this->db->or_like($contacts . '.email', $q);
            $this->db->or_like('CONCAT(' . $contacts . '.firstname, " ", ' . $contacts . '.lastname)', $q, 'both', false);
            $this->db->or_like($clients . '.company', $q);
            $this->db->group_end();
        }

        $this->db->order_by($contacts . '.firstname', 'ASC');
        $this->db->limit(50);
        $rows = $this->db->get($contacts)->result_array();

        $result = [];
        foreach ($rows as $row) {
            $result[] = [
                'id'      => $row['id'],
                'name'    => trim($row['firstname'] . ' ' . $row['lastname']),
                'subtext' => $row['email']
                    . ($row['company'] ? ' | ' . $row['company'] : '')
                    . ' | ' . user_security_2fa_status_label($row['two_factor_auth_enabled']),
            ];
        }

        echo json_encode($result);
    }

    /**
     * Enable / disable Email 2FA for the selected staff users and contacts only.
     * Enable  -> only accounts with 2FA off are changed (Email / Google 2FA users are ignored).
     * Disable -> 2FA is turned off for the selected accounts.
     * Admin staff are never changed.
     */
    public function save_selected_two_factor()
    {
        if (!$this->input->is_ajax_request() || !is_admin()) {
            show_404();
        }

        $action      = $this->input->post('tfa_action');
        $staff_ids   = array_filter(array_map('intval', (array) $this->input->post('staff_ids')));
        $contact_ids = array_filter(array_map('intval', (array) $this->input->post('contact_ids')));

        if (!in_array($action, ['1', '0'], true)) {
            echo json_encode(['success' => false, 'message' => _l('user_security_selected_2fa_select_action')]);
            return;
        }

        if (empty($staff_ids) && empty($contact_ids)) {
            echo json_encode(['success' => false, 'message' => _l('user_security_selected_2fa_select_users')]);
            return;
        }

        if ($action === '1') {
            $smtp_ready = strlen(get_option('smtp_host')) > 0
                && strlen(get_option('smtp_username')) > 0
                && strlen(get_option('smtp_password')) > 0;

            if (!$smtp_ready) {
                echo json_encode(['success' => false, 'message' => _l('user_security_2fa_smtp_required')]);
                return;
            }

            if (!empty($staff_ids) && !is_email_template_active('two-factor-authentication')) {
                echo json_encode(['success' => false, 'message' => _l('user_security_2fa_staff_template_inactive')]);
                return;
            }
        }

        $enable  = $action === '1';
        $updated = 0;

        $targets = [
            'staff'   => ['ids' => $staff_ids, 'table' => db_prefix() . 'staff', 'pk' => 'staffid', 'label' => 'Staff Member'],
            'contact' => ['ids' => $contact_ids, 'table' => db_prefix() . 'contacts', 'pk' => 'id', 'label' => 'Contact'],
        ];

        foreach ($targets as $type => $target) {
            if (empty($target['ids'])) {
                continue;
            }

            // Find the accounts that will actually change, so each one can be logged
            $this->db->select($target['pk'] . ' as id, email');
            $this->db->where_in($target['pk'], $target['ids']);
            if ($type === 'staff') {
                $this->db->where('admin', 0);
            }
            $this->db->where('two_factor_auth_enabled ' . ($enable ? '=' : '!='), 0);
            $accounts = $this->db->get($target['table'])->result_array();

            if (empty($accounts)) {
                continue;
            }

            $this->db->where_in($target['pk'], array_column($accounts, 'id'));
            $this->db->update($target['table'], ['two_factor_auth_enabled' => $enable ? 1 : 0]);
            $updated += count($accounts);

            foreach ($accounts as $account) {
                user_security_log(
                    $type . '_2fa_' . ($enable ? 'enabled' : 'disabled'),
                    ($enable ? 'Email Two-Factor Authentication Enabled' : 'Two-Factor Authentication Disabled')
                        . ' for ' . $target['label'] . ' by ' . get_staff_full_name(),
                    $type === 'staff' ? $account['id'] : null,
                    $type === 'contact' ? $account['id'] : null,
                    $account['email']
                );
            }
        }

        // Page reloads after save to refresh the 2FA status shown in the dropdowns
        set_alert('success', _l('user_security_selected_2fa_saved', $updated));

        echo json_encode(['success' => true]);
    }

    public function table_user_security_logs()
    {
        if (!$this->input->is_ajax_request() || !is_admin()) {
            ajax_access_denied();
        }

        $this->app->get_table_data(module_views_path(USER_SECURITY_MODULE_NAME, 'includes/table_user_security_logs'));
    }

    public function save_lockout_notification()
    {
        if (!$this->input->is_ajax_request() || !is_admin()) {
            show_404();
        }

        $email = trim((string) $this->input->post('lockout_notification'));

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode([
                'success' => false,
                'message' => _l('lockout_notification_invalid_email'),
            ]);
            return;
        }

        update_option('lockout_notification', $email);

        echo json_encode([
            'success' => true,
            'message' => _l('lockout_notification_saved'),
        ]);
    }

    /**
     * Globally enable / disable Email Two-Factor Authentication for all staff users and all contacts.
     * Enable  -> every account without 2FA gets Email 2FA (two_factor_auth_enabled = 1).
     *            Accounts already using Google Authenticator (2) are left as they are.
     * Disable -> 2FA is turned off for every account (two_factor_auth_enabled = 0).
     */
    public function save_two_factor_settings()
    {
        if (!$this->input->is_ajax_request() || !is_admin()) {
            show_404();
        }

        // Each group is optional: only '1' / '0' are applied, anything else (not selected) is skipped
        $staff_2fa   = in_array($this->input->post('staff_2fa'), ['0', '1'], true) ? $this->input->post('staff_2fa') : null;
        $contact_2fa = in_array($this->input->post('contact_2fa'), ['0', '1'], true) ? $this->input->post('contact_2fa') : null;

        if ($staff_2fa === null && $contact_2fa === null) {
            echo json_encode(['success' => false, 'message' => _l('user_security_2fa_select_option')]);
            return;
        }

        // Email 2FA can't work without SMTP - enabling it would lock everyone out.
        $smtp_ready = strlen(get_option('smtp_host')) > 0
            && strlen(get_option('smtp_username')) > 0
            && strlen(get_option('smtp_password')) > 0;

        if (($staff_2fa === '1' || $contact_2fa === '1') && !$smtp_ready) {
            echo json_encode(['success' => false, 'message' => _l('user_security_2fa_smtp_required')]);
            return;
        }

        if ($staff_2fa === '1' && !is_email_template_active('two-factor-authentication')) {
            echo json_encode(['success' => false, 'message' => _l('user_security_2fa_staff_template_inactive')]);
            return;
        }

        $admin = get_staff(get_staff_user_id());

        $targets = [
            'staff'   => ['table' => db_prefix() . 'staff', 'value' => $staff_2fa, 'option' => 'user_security_staff_2fa', 'label' => 'All Staff Users (Non-Admin)'],
            'contact' => ['table' => db_prefix() . 'contacts', 'value' => $contact_2fa, 'option' => 'user_security_contact_2fa', 'label' => 'All Contacts'],
        ];

        foreach ($targets as $type => $target) {
            if ($target['value'] === null) {
                continue; // not selected on the form
            }

            // Admin staff are never touched by the global switch
            if ($type === 'staff') {
                $this->db->where('admin', 0);
            }

            if ($target['value'] === '1') {
                // Only accounts with 2FA off: users who already have Email 2FA (1)
                // or Google Authenticator (2) are ignored
                $this->db->where('two_factor_auth_enabled', 0);
                $this->db->update($target['table'], ['two_factor_auth_enabled' => 1]);
            } else {
                $this->db->where('two_factor_auth_enabled !=', 0);
                $this->db->update($target['table'], ['two_factor_auth_enabled' => 0]);
            }
            $affected = $this->db->affected_rows();

            $previous = get_option($target['option']);
            update_option($target['option'], $target['value']);

            // Log only real changes (setting switched, or accounts were updated)
            if ($previous !== $target['value'] || $affected > 0) {
                user_security_log(
                    $type . '_2fa_' . ($target['value'] === '1' ? 'enabled' : 'disabled'),
                    'Email Two-Factor Authentication ' . ($target['value'] === '1' ? 'Enabled' : 'Disabled')
                        . ' for ' . $target['label'] . ' (' . $affected . ' accounts updated)',
                    get_staff_user_id(),
                    null,
                    $admin ? $admin->email : null
                );
            }
        }

        echo json_encode(['success' => true, 'message' => _l('user_security_2fa_saved')]);
    }
}