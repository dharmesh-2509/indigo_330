<?php defined('BASEPATH') or exit('No direct script access allowed');

/**
 * @property Custom_tickets_model $custom_tickets_model
 */
class Report extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('departments_model');
        $this->load->model('custom_tickets_model');
        $this->load->model('tickets_model');
    }

    public function index()
    {
        if (staff_cant('view_support_report', 'tickets')) {
            access_denied('Support Report');
        }
        $data['title'] = _l('support_report');
        $data['departments'] = $this->departments_model->get();
        $data['services'] = $this->custom_tickets_model->get_services();
        $data['sub_services'] = $this->custom_tickets_model->get_sub_services();
        $data['channels'] = $this->custom_tickets_model->get_channels();
        $data['statuses'] = $this->tickets_model->get_ticket_status();
        $this->load->view('report/manage', $data);
    }

    public function get_services_and_sub_services_by_departments()
    {
        $response['status'] = 0;
        if ($this->input->post()) {
            $departments = $this->input->post('departments');
            if (!empty($departments)) {
                $services = $this->custom_tickets_model->get_services_by_departments($departments);
                if (!empty($services)) {
                    $response['status'] = 1;
                    $response['services'] = $services;

                    $service_ids = [];
                    foreach ($services as $service) {
                        $service_ids[] = $service['serviceid'];
                    }

                    if (!empty($service_ids)) {
                        $sub_services = $this->custom_tickets_model->get_sub_services_by_services($service_ids);
                        if (!empty($sub_services)) {
                            $response['status'] = 1;
                            $response['sub_services'] = $sub_services;
                        }
                    }
                }
            }
        }

        echo json_encode($response);
        die();
    }

    public function get_sub_services_by_services()
    {
        $response['status'] = 0;
        if ($this->input->post()) {
            $services = $this->input->post('services');
            if (!empty($services)) {
                $sub_services = $this->custom_tickets_model->get_sub_services_by_services($services);
                if (!empty($sub_services)) {
                    $response['status'] = 1;
                    $response['sub_services'] = $sub_services;
                }
            }
        }

        echo json_encode($response);
        die();
    }

    public function insert_report()
    {
        if (staff_cant('create_support_report', 'tickets')) {
            access_denied('Support Report');
        }
        if ($this->input->post()) {
            $data = $this->input->post();
            if (isset($data['disabled_all_filters'])) {
                unset($data['disabled_all_filters']);
            }
            $insert_id = $this->custom_tickets_model->insert_report($data);
            if (is_numeric($insert_id)) {
                set_alert('success', _l('report_generate_successfully'));
            } else {
                set_alert('warning', _l('report_generate_failed'));
            }
            redirect(admin_url('tickets/report'));
        }
    }

    public function support_report_table()
    {
        if ($this->input->is_ajax_request()) {
            $this->app->get_table_data(module_views_path(TICKETS_MODULE_NAME, 'includes/table_support_report_table'));
        }
    }

    public function mass_delete_support_report()
    {
        $response['status'] = 0;
        $response['message'] = 'Please Try Again..!';
        $count = 0;

        if ($this->input->post()) {
            $selected = $this->input->post('selected');
            foreach ($selected as $id) {
                if ($id > 0) {
                    $support_report = $this->custom_tickets_model->get_support_report($id);
                    if (!empty($support_report)) {
                        $file = FCPATH . 'uploads/support_report/' . $support_report['file_name'];

                        if (file_exists($file) && is_file($file)) {
                            unlink($file);
                        }

                        $deleted = $this->custom_tickets_model->delete_support_report($id);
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
