<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * @property Next_utilities_model $next_utilities_model 
 */

class Next_utilities extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('next_utilities_model');
        $this->load->model('tickets_model');
        $this->load->model('clients_model');
        $this->load->model('departments_model');
    }

    public function index()
    {
        redirect('/');
    }

    public function notes()
    {
        if (!has_permission('notes', '', 'view')) {
            access_denied('Notes View');
        }

        $data['title'] = _l('notes');

        $rel_id = '';
        $clients_data_options = get_relation_data('customer', '', []);
        $data['clients'] = init_relation_options($clients_data_options, 'customer', $rel_id);

        $this->load->view('manage', $data);
    }

    public function table_notes()
    {
        if ($this->input->is_ajax_request()) {
            $this->app->get_table_data(module_views_path(NEXT_UTILITIES_MODULE_NAME, 'includes/table_notes'));
        }
    }

    public function add_note()
    {
        if (!has_permission('notes', '', 'create')) {
            access_denied('Notes View');
        }

        if ($this->input->post()) {
            $data = $this->input->post();

            $insert_data['rel_id'] = $data['clientid'];
            $insert_data['rel_type'] = 'customer';
            $insert_data['description'] = nl2br($data['description']);
            $insert_data['addedfrom'] = get_staff_user_id();
            $insert_data['dateadded'] = date("Y-m-d H:i:s");

            $insert = $this->next_utilities_model->add_note($insert_data);

            if ($insert) {
                $response['status'] = 1;
                $response['message'] = _l('note_added_successfully');
            } else {
                $response['message'] = _l('note_not_added');
            }
        }
        echo json_encode($response);
        die();
    }

    public function custom_theme()
    {
        $data['title'] = _l('next_utilities');

        $this->load->view('custom_theme', $data);
    }

    public function save_custom_theme()
    {
        update_option('custom_theme_style', $this->input->post('data'));
        update_option('custom_theme_system_font', $this->input->post('custom_theme_system_font'));
    }

    public function reset_custom_theme()
    {
        update_option('custom_theme_style', '[]');
        update_option('custom_theme_system_font', '');
        redirect(admin_url('next_utilities/custom_theme'));
    }

    public function bulk_tickets_delete()
    {
        if (!has_permission('bulk_tickets_delete', '', 'delete')) {
            access_denied('Bulk Tickets Delete');
        }

        $this->load->view('bulk_tickets_delete');
    }

    public function delete_tickets()
    {
        ini_set('max_execution_time', -1);
        ini_set('memory_limit', -1);
        set_time_limit(0);

        $delete_count = 0;
        if ($this->input->post()) {
            $date = $this->input->post('date');

            $this->db->where('date <', to_sql_date($date));
            $this->db->where('status', 5);
            $tickets = $this->db->get(db_prefix() . 'tickets')->result_array();
            if (!empty($tickets)) {
                foreach ($tickets as $ticket) {
                    $delete =  $this->tickets_model->delete($ticket['ticketid']);
                    if ($delete) {
                        $delete_count++;
                    }
                }
            }
        }

        set_alert('success', $delete_count . ' - ' . _l('ticket_deleted'));
        redirect(admin_url('next_utilities/bulk_tickets_delete'));
    }

    public function chatgpt()
    {
        $data['title'] = _l('chatgpt');

        if ($this->input->post()) {
            $chatgpt_api_key = $this->input->post('chatgpt_api_key');
            update_option('chatgpt_api_key', $chatgpt_api_key);
            set_alert('success', _l('chatgpt_api_key_updated_successfully'));
            redirect(admin_url('next_utilities/chatgpt'));
        }

        $this->load->view('chatgpt', $data);
    }
}
