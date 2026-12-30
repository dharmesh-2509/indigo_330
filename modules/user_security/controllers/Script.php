<?php defined('BASEPATH') or exit('No direct script access allowed');

class Script extends App_Controller
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * URL: /user_security/script/process_accounts
     * Reactivates accounts whose 3-hour lockout has expired and deactivates accounts with no
     * login for more than 1 month (staff and contacts). Hit by the server crontab.
     */
    public function process_accounts()
    {
        ini_set('max_execution_time', -1);
        ini_set('memory_limit', -1);
        set_time_limit(0);

        $reactivated_staff    = 0;
        $reactivated_contacts = 0;
        $deactivated_staff    = 0;
        $deactivated_contacts = 0;

        // Reactivate staff whose 3-hour lockout has expired
        $this->db->where('active', 0);
        $this->db->where('lockout_until IS NOT NULL', null, false);
        $this->db->where('lockout_until <=', date('Y-m-d H:i:s'));
        $locked_out_staff = $this->db->get(db_prefix() . 'staff')->result_array();

        foreach ($locked_out_staff as $staff_member) {
            $this->db->where('staffid', $staff_member['staffid']);
            $this->db->update(db_prefix() . 'staff', [
                'active'                => 1,
                'failed_login_attempts' => 0,
                'lockout_until'         => null,
            ]);
            user_security_log('staff_reactivated', 'Staff Account Reactivated After 3-Hour Lockout Expired', $staff_member['staffid'], null, $staff_member['email'], false);
            $reactivated_staff++;
        }

        // Reactivate contacts whose 3-hour lockout has expired
        $this->db->where('active', 0);
        $this->db->where('lockout_until IS NOT NULL', null, false);
        $this->db->where('lockout_until <=', date('Y-m-d H:i:s'));
        $locked_out_contacts = $this->db->get(db_prefix() . 'contacts')->result_array();

        foreach ($locked_out_contacts as $contact) {
            $this->db->where('id', $contact['id']);
            $this->db->update(db_prefix() . 'contacts', [
                'active'                => 1,
                'failed_login_attempts' => 0,
                'lockout_until'         => null,
            ]);
            user_security_log('contact_reactivated', 'Contact Account Reactivated After 3-Hour Lockout Expired', null, $contact['id'], $contact['email'], false);
            $reactivated_contacts++;
        }

        // Deactivate staff who have not logged in for more than 1 month
        $one_month_ago = date('Y-m-d H:i:s', strtotime('-1 month'));
        $this->db->where('active', 1);
        $this->db->where('lockout_until IS NULL', null, false);
        $this->db->group_start();
        $this->db->where('last_login <', $one_month_ago);
        $this->db->or_where('last_login IS NULL', null, false);
        $this->db->group_end();
        $inactive_staff = $this->db->get(db_prefix() . 'staff')->result_array();

        foreach ($inactive_staff as $staff_member) {
            $this->db->where('staffid', $staff_member['staffid']);
            $this->db->update(db_prefix() . 'staff', ['active' => 0]);
            user_security_log('staff_deactivated_inactivity', 'Staff Account Deactivated Due to Inactivity (No Login for 1 Month)', $staff_member['staffid'], null, $staff_member['email'], false);
            $deactivated_staff++;
        }

        // Deactivate contacts who have not logged in for more than 1 month
        $this->db->where('active', 1);
        $this->db->where('lockout_until IS NULL', null, false);
        $this->db->group_start();
        $this->db->where('last_login <', $one_month_ago);
        $this->db->or_where('last_login IS NULL', null, false);
        $this->db->group_end();
        $inactive_contacts = $this->db->get(db_prefix() . 'contacts')->result_array();

        foreach ($inactive_contacts as $contact) {
            $this->db->where('id', $contact['id']);
            $this->db->update(db_prefix() . 'contacts', ['active' => 0]);
            user_security_log('contact_deactivated_inactivity', 'Contact Account Deactivated Due to Inactivity (No Login for 1 Month)', null, $contact['id'], $contact['email'], false);
            $deactivated_contacts++;
        }

        $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode([
                'success'              => true,
                'timestamp'            => date('Y-m-d H:i:s'),
                'reactivated_staff'    => $reactivated_staff,
                'reactivated_contacts' => $reactivated_contacts,
                'deactivated_staff'    => $deactivated_staff,
                'deactivated_contacts' => $deactivated_contacts,
            ], JSON_PRETTY_PRINT));
    }
}
