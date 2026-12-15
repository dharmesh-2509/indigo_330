<?php defined('BASEPATH') or exit('No direct script access allowed');

/**
 * @property Custom_tasks_model $custom_tasks_model
 */
class Report extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('custom_tasks_model');
        $this->load->model('tasks_model');
    }

    public function index()
    {
        if (staff_cant('view_iso_report', 'tasks')) {
            access_denied('ISO Report');
        }
        $data['title'] = _l('iso_report');
        $data['iso_categories'] = $this->custom_tasks_model->get_iso_category();
        $data['iso_classification'] = $this->custom_tasks_model->get_iso_classification();
        $data['staff'] = $this->staff_model->get('', ['active' => 1]);
        $this->load->view('report/manage', $data);
    }

    public function insert_report()
    {
        if (staff_cant('create_iso_report', 'tasks')) {
            access_denied('ISO Report');
        }
        if ($this->input->post()) {
            $data = $this->input->post();
            $insert_id = $this->custom_tasks_model->insert_report($data);
            if (is_numeric($insert_id)) {
                set_alert('success', _l('report_generate_successfully'));
            } else {
                set_alert('warning', _l('report_generate_failed'));
            }
            redirect(admin_url('tasks/report'));
        }
    }

    public function iso_report_table()
    {
        if ($this->input->is_ajax_request()) {
            $this->app->get_table_data(module_views_path(TASKS_MODULE_NAME, 'includes/table_iso_report_table'));
        }
    }

    public function mass_delete_iso_report()
    {
        $response['status'] = 0;
        $response['message'] = 'Please Try Again..!';
        $count = 0;

        if ($this->input->post()) {
            $selected = $this->input->post('selected');
            foreach ($selected as $id) {
                if ($id > 0) {
                    $iso_report = $this->custom_tasks_model->get_iso_report($id);
                    if (!empty($iso_report)) {
                        $file = FCPATH . 'uploads/iso_report/' . $iso_report['file_name'];

                        if (file_exists($file) && is_file($file)) {
                            unlink($file);
                        }

                        $deleted = $this->custom_tasks_model->delete_iso_report($id);
                        if ($deleted) {
                            $count++;
                        }
                    }
                }
            }

            $response['status'] = 1;
            $response['message'] = $count . ' Records Deleted';
        }

        echo json_encode($response);
        die();
    }
}
