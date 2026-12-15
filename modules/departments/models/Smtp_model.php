<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Smtp_model extends App_Model
{
    public function __construct()
    {
        parent::__construct();
    }

    public function get($id = false)
    {
        if (is_numeric($id)) {
            $this->db->where('id', $id);
            return $this->db->get(db_prefix() . 'smtps')->row();
        }

        $smtps = $this->db->get(db_prefix() . 'smtps')->result_array();

        return $smtps;
    }

    public function add($data)
    {
        if (isset($data['smtp_password'])) {
            $data['smtp_password'] = $this->encryption->encrypt($data['smtp_password']);
        }
        if (isset($data['microsoft_mail_client_secret'])) {
            $data['microsoft_mail_client_secret'] = $this->encryption->encrypt($data['microsoft_mail_client_secret']);
        }
        if (isset($data['google_mail_client_secret'])) {
            $data['google_mail_client_secret'] = $this->encryption->encrypt($data['google_mail_client_secret']);
        }
        if (isset($data['test_email'])) {
            unset($data['test_email']);
        }

        $this->db->insert(db_prefix() . 'smtps', $data);
        $insert_id = $this->db->insert_id();
        if ($insert_id) {
            log_activity('New SMTP Added [' . $data['smtp_name'] . ', ID: ' . $insert_id . ']');
        }

        return $insert_id;
    }

    /**
     * @param  array $_POST data
     * @param  integer ID
     * @return boolean
     * Update department to database
     */
    public function update($data, $id)
    {
        $dep_original = $this->get($id);
        if (!$dep_original) {
            return false;
        }

        if (isset($data['test_email'])) {
            unset($data['test_email']);
        }

        // Check if not empty $data['password']
        // Get original
        // Decrypt original
        // Compare with $data['password']
        // If equal unset
        // If not encrypt and save
        if (!empty($data['smtp_password'])) {
            $or_decrypted = $this->encryption->decrypt($dep_original->smtp_password);
            if ($or_decrypted == $data['smtp_password']) {
                unset($data['smtp_password']);
            } else {
                $data['smtp_password'] = $this->encryption->encrypt($data['smtp_password']);
            }
        }
        if (!empty($data['microsoft_mail_client_secret'])) {
            $or_decrypted = $this->encryption->decrypt($dep_original->microsoft_mail_client_secret);
            if ($or_decrypted == $data['microsoft_mail_client_secret']) {
                unset($data['microsoft_mail_client_secret']);
            } else {
                $data['microsoft_mail_client_secret'] = $this->encryption->encrypt($data['microsoft_mail_client_secret']);
            }
        }
        if (!empty($data['google_mail_client_secret'])) {
            $or_decrypted = $this->encryption->decrypt($dep_original->google_mail_client_secret);
            if ($or_decrypted == $data['google_mail_client_secret']) {
                unset($data['google_mail_client_secret']);
            } else {
                $data['google_mail_client_secret'] = $this->encryption->encrypt($data['google_mail_client_secret']);
            }
        }

        $this->db->where('id', $id);
        $this->db->update(db_prefix() . 'smtps', $data);
        if ($this->db->affected_rows() > 0) {
            log_activity('SMTP Updated [Name: ' . $data['smtp_name'] . ', ID: ' . $id . ']');

            return true;
        }

        return false;
    }

    public function delete($id)
    {
        if (is_reference_in_table('smtp_id', db_prefix() . 'departments', $id)) {
            return [
                'referenced' => true,
            ];
        }

        $this->db->where('id', $id);
        $this->db->delete(db_prefix() . 'smtps');
        if ($this->db->affected_rows() > 0) {
            log_activity('SMTP Deleted [ID: ' . $id . ']');

            return true;
        }

        return false;
    }

    public function get_imap($id)
    {
        if (is_numeric($id)) {
            $this->db->where('departmentid', $id);
            $imap = $this->db->get(db_prefix() . 'departments')->row();

            if (isset($imap)) {
                return $imap;
            }
        }

        return false;
    }

    public function imap_email_exists_in_smtp($email)
    {
        if ($email) {
            $this->db->where('smtp_email', $email);
            $smtp = $this->db->get(db_prefix() . 'smtps')->row_array();

            if (!empty($smtp)) {
                return $smtp;
            }
        }
    }

    public function smtp_email_exists_in_imap($email)
    {
        if ($email) {
            $this->db->where('email', $email);
            $imap = $this->db->get(db_prefix() . 'departments')->row_array();

            if (!empty($imap)) {
                return $imap;
            }
        }
    }
}
