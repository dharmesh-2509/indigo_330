<?php defined('BASEPATH') or exit('No direct script access allowed');

class Download extends App_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('download');
    }

    public function report($id)
    {
        if ($id > 0) {
            $this->db->where('id', $id);
            $report_data = $this->db->get(db_prefix() . 'tasks_report')->row();
            $path = FCPATH . 'uploads/iso_report/' . $report_data->file_name;
            $data = file_get_contents($path);
            $name = $report_data->file_name;
            force_download($name, $data);
        }
    }
}
