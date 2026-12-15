<?php defined('BASEPATH') or exit('No direct script access allowed');

class Clients extends ClientsController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('custom_tickets_model');
    }

    public function tickets($status = '')
    {
        if (!has_contact_permission('support')) {
            set_alert('warning', _l('access_denied'));
            redirect(site_url());
        }

        $where = db_prefix() . 'tickets.userid=' . get_client_user_id();
        if (!can_logged_in_contact_view_all_tickets()) {
            $where .= ' AND ' . db_prefix() . 'tickets.contactid=' . get_contact_user_id();
        }

        $data['show_submitter_on_table'] = show_ticket_submitter_on_clients_area_table();

        $defaultStatuses = hooks()->apply_filters('customers_area_list_default_ticket_statuses', [1, 2, 3, 4]);
        // By default only open tickets
        if (!is_numeric($status)) {
            $where .= ' AND status IN (' . implode(', ', $defaultStatuses) . ')';
        } else {
            $where .= ' AND status=' . $this->db->escape_str($status);
        }

        $data['list_statuses'] = is_numeric($status) ? [$status] : $defaultStatuses;
        $data['bodyclass']     = 'tickets';
        $data['tickets']       = $this->tickets_model->get('', $where);
        $data['title']         = _l('clients_tickets_heading');
        $this->data($data);
        $this->view('clients/tickets');
        $this->layout();
    }

    public function open_ticket()
    {
        if (!has_contact_permission('support')) {
            set_alert('warning', _l('access_denied'));
            redirect(site_url());
        }
        if ($this->input->post()) {
            $this->form_validation->set_rules('subject', _l('customer_ticket_subject'), 'required');
            $this->form_validation->set_rules('department', _l('clients_ticket_open_departments'), 'required');
            $this->form_validation->set_rules('channel_type_id', _l('clients_ticket_open_channel'), 'required');
            $this->form_validation->set_rules('service', _l('clients_ticket_open_service'), 'required');
            $this->form_validation->set_rules('sub_service', _l('clients_ticket_open_sub_service'), 'required');
            $this->form_validation->set_rules('priority', _l('priority'), 'required');
            $custom_fields = get_custom_fields('tickets', [
                'show_on_client_portal' => 1,
                'required'              => 1,
            ]);
            foreach ($custom_fields as $field) {
                $field_name = 'custom_fields[' . $field['fieldto'] . '][' . $field['id'] . ']';
                if ($field['type'] == 'checkbox' || $field['type'] == 'multiselect') {
                    $field_name .= '[]';
                }
                $this->form_validation->set_rules($field_name, $field['name'], 'required');
            }
            if ($this->form_validation->run() !== false) {
                $data = $this->input->post();

                $id = $this->tickets_model->add([
                    'subject' => $data['subject'],
                    'department' => $data['department'],
                    'priority' => $data['priority'],
                    'channel_type_id' => isset($data['channel_type_id']) && is_numeric($data['channel_type_id']) ? $data['channel_type_id'] : null,
                    'service' => isset($data['service']) && is_numeric($data['service']) ? $data['service'] : null,
                    'sub_service' => isset($data['sub_service']) && is_numeric($data['sub_service']) ? $data['sub_service'] : null,
                    'project_id' => isset($data['project_id']) && is_numeric($data['project_id']) ? $data['project_id'] : 0,
                    'custom_fields' => isset($data['custom_fields']) && is_array($data['custom_fields']) ? $data['custom_fields'] : [],
                    'message' => $this->input->post('message', false),
                    'contactid' => get_contact_user_id(),
                    'userid' => get_client_user_id(),
                ]);

                if ($id) {
                    set_alert('success', _l('new_ticket_added_successfully', $id));
                    redirect(site_url('tickets/clients/ticket/' . $id));
                }
            }
        }
        $data             = [];
        $data['projects'] = $this->projects_model->get_projects_for_ticket(get_client_user_id());
        $data['services'] = $this->custom_tickets_model->get_services_by_department_id(get_client_department_id(get_client_user_id()));
        $data['channels'] = $this->custom_tickets_model->get_channels();
        $data['title']    = _l('new_ticket');
        $this->data($data);
        $this->view('clients/open_ticket');
        $this->layout();
    }

    public function get_sub_services_by_service_id()
    {
        $response['status'] = 0;
        if ($this->input->post()) {
            if (is_numeric($this->input->post('service_id'))) {
                $sub_services = $this->custom_tickets_model->get_sub_services_by_service_id($this->input->post('service_id'));
                if (!empty($sub_services)) {
                    $response['status'] = 1;
                    $response['sub_services'] = $sub_services;
                }
            }
        }

        echo json_encode($response);
        die();
    }

    public function ticket($id)
    {
        if (!has_contact_permission('support')) {
            set_alert('warning', _l('access_denied'));
            redirect(site_url());
        }

        if (!$id) {
            redirect(site_url());
        }

        $data['ticket'] = $this->tickets_model->get_ticket_by_id($id, get_client_user_id());
        if (!$data['ticket'] || $data['ticket']->userid != get_client_user_id()) {
            show_404();
        }

        if ($data['ticket']->merged_ticket_id != null) {
            redirect(site_url('tickets/clients/ticket/' . $data['ticket']->merged_ticket_id));
        }

        if ($this->input->post()) {
            $this->form_validation->set_rules('message', _l('ticket_reply'), 'required');

            if ($this->form_validation->run() !== false) {
                $replyid = $this->tickets_model->add_reply([
                    'message'   => $this->input->post('message', false),
                    'contactid' => get_contact_user_id(),
                    'userid'    => get_client_user_id(),
                ], $id);

                if ($replyid) {
                    set_alert('success', _l('replied_to_ticket_successfully', $id));
                }

                redirect(site_url('tickets/clients/ticket/' . $id));
            }
        }

        $data['ticket_replies'] = $this->tickets_model->get_ticket_replies($id);
        $data['title']          = $data['ticket']->subject;
        $this->data($data);
        $this->view('clients/single_ticket');
        $this->layout();
    }
}
