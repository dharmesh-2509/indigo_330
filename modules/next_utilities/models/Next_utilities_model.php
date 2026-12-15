<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Next_utilities_model extends App_Model
{
    public function __construct()
    {
        parent::__construct();
    }

    public function add_note($data)
    {
        if (isset($data)) {
            $this->db->insert(db_prefix() . 'notes', $data);
            $insert_id = $this->db->insert_id();

            if ($insert_id) {
                return true;
            } else {
                return false;
            }
        } else {
            return false;
        }
    }
}
