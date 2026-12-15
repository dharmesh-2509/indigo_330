<?php defined('BASEPATH') or exit('No direct script access allowed');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * @property Tickets_model $tickets_model
 */
class Tickets extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        if (get_option('access_tickets_to_none_staff_members') == 0 && ! is_staff_member()) {
            redirect(admin_url());
        }
        $this->load->model('tickets_model');
        $this->load->model('custom_tickets_model');
    }

    public function index($status = '', $userid = '')
    {
        close_setup_menu();

        if (! is_numeric($status)) {
            $status = '';
        }

        $data['table'] = App_table::find('tickets');

        if ($this->input->is_ajax_request()) {
            if (! $this->input->post('via_ticket')) {
                $tableParams = [
                    'status' => $status,
                    'userid' => $userid,
                ];
            } else {
                // request for othes tickets when single ticket is opened
                $tableParams = [
                    'userid'     => $this->input->post('via_ticket_userid'),
                    'via_ticket' => $this->input->post('via_ticket'),
                ];

                if ($tableParams['userid'] == 0) {
                    unset($tableParams['userid']);
                    $tableParams['by_email'] = $this->input->post('via_ticket_email');
                }
            }
            $data['table']->output($tableParams);
        }

        $data['chosen_ticket_status']              = $status;
        $data['weekly_tickets_opening_statistics'] = json_encode($this->tickets_model->get_weekly_tickets_opening_statistics());
        $data['title']                             = _l('support_tickets');
        $this->load->model('departments_model');
        $data['statuses']             = $this->tickets_model->get_ticket_status();
        $data['staff_deparments_ids'] = $this->departments_model->get_staff_departments(get_staff_user_id(), true);
        $data['departments']          = $this->departments_model->get();
        $data['priorities']           = $this->tickets_model->get_priority();
        $data['services']             = $this->tickets_model->get_service();
        $data['ticket_assignees']     = $this->tickets_model->get_tickets_assignes_disctinct();
        $data['bodyclass']            = 'tickets-page';
        add_admin_tickets_js_assets();
        $data['default_tickets_list_statuses'] = hooks()->apply_filters('default_tickets_list_statuses', [1, 2, 4]);
        $this->load->view('list', $data);
    }

    public function add($userid = false)
    {
        if ($this->input->post()) {
            $data            = $this->input->post();
            $data['message'] = html_purify($this->input->post('message', false));
            $id              = $this->tickets_model->add($data, get_staff_user_id());
            if ($id) {
                set_alert('success', _l('new_ticket_added_successfully', $id));
                redirect(admin_url('tickets/ticket/' . $id));
            }
        }
        if ($userid !== false) {
            $data['userid'] = $userid;
            $data['client'] = $this->clients_model->get($userid);
        }
        // Load necessary models
        $this->load->model('knowledge_base_model');
        $this->load->model('departments_model');

        $data['departments']        = $this->departments_model->get();
        $data['predefined_replies'] = $this->tickets_model->get_predefined_reply();
        $data['priorities']         = $this->tickets_model->get_priority();
        $data['services']           = $this->tickets_model->get_service();
        $data['channels']           = $this->custom_tickets_model->get_channels();
        $whereStaff                 = ['active' => 1];
        if (get_option('access_tickets_to_none_staff_members') == 0) {
            $whereStaff['is_not_staff'] = 0;
        }
        $data['staff']     = $this->staff_model->get('', $whereStaff);
        $data['articles']  = $this->knowledge_base_model->get();
        $data['bodyclass'] = 'ticket';
        $data['title']     = _l('new_ticket');

        if ($this->input->get('project_id') && $this->input->get('project_id') > 0) {
            // request from project area to create new ticket
            $data['project_id'] = $this->input->get('project_id');
            $data['userid']     = get_client_id_by_project_id($data['project_id']);
            if (total_rows(db_prefix() . 'contacts', ['active' => 1, 'userid' => $data['userid']]) == 1) {
                $contact = $this->clients_model->get_contacts($data['userid']);
                if (isset($contact[0])) {
                    $data['contact'] = $contact[0];
                }
            }
        } elseif ($this->input->get('contact_id') && $this->input->get('contact_id') > 0 && $this->input->get('userid')) {
            $contact_id = $this->input->get('contact_id');
            if (total_rows(db_prefix() . 'contacts', ['active' => 1, 'id' => $contact_id]) == 1) {
                $contact = $this->clients_model->get_contact($contact_id);
                if ($contact) {
                    $data['contact'] = (array) $contact;
                }
            }
        }
        add_admin_tickets_js_assets();
        $this->load->view('add', $data);
    }

    public function delete($ticketid)
    {
        if (! $ticketid) {
            redirect(admin_url('tickets'));
        }

        if (! can_staff_delete_ticket()) {
            access_denied('delete ticket');
        }

        $response = $this->tickets_model->delete($ticketid);

        if ($response == true) {
            set_alert('success', _l('deleted', _l('ticket')));
        } else {
            set_alert('warning', _l('problem_deleting', _l('ticket_lowercase')));
        }

        // ensure if deleted from single ticket page, user is redirected to index
        if (str_contains(previous_url(), 'ticket/' . $ticketid)) {
            redirect(admin_url('tickets'));

            return;
        }
        redirect(previous_url() ?: $_SERVER['HTTP_REFERER']);
    }

    public function delete_attachment($id)
    {
        if (is_admin() || (! is_admin() && get_option('allow_non_admin_staff_to_delete_ticket_attachments') == '1')) {
            if (get_option('staff_access_only_assigned_departments') == 1 && ! is_admin()) {
                $attachment = $this->tickets_model->get_ticket_attachment($id);
                $ticket     = $this->tickets_model->get_ticket_by_id($attachment->ticketid);

                $this->load->model('departments_model');
                $staff_departments = $this->departments_model->get_staff_departments(get_staff_user_id(), true);
                if (! in_array($ticket->department, $staff_departments)) {
                    set_alert('danger', _l('ticket_access_by_department_denied'));
                    redirect(admin_url('access_denied'));
                }
            }

            $this->tickets_model->delete_ticket_attachment($id);
        }

        redirect(previous_url() ?: $_SERVER['HTTP_REFERER']);
    }

    public function update_staff_replying($ticketId, $userId = '')
    {
        if ($this->input->is_ajax_request()) {
            echo json_encode(['success' => $this->tickets_model->update_staff_replying($ticketId, $userId)]);

            exit;
        }
    }

    public function check_staff_replying($ticketId)
    {
        if ($this->input->is_ajax_request()) {
            $ticket            = $this->tickets_model->get_staff_replying($ticketId);
            $isAnotherReplying = $ticket->staff_id_replying !== null && $ticket->staff_id_replying !== get_staff_user_id();
            echo json_encode([
                'is_other_staff_replying' => $isAnotherReplying,
                'message'                 => $isAnotherReplying ? e(_l('staff_is_currently_replying', get_staff_full_name($ticket->staff_id_replying))) : '',
            ]);

            exit;
        }
    }

    public function ticket($id)
    {
        if (! $id) {
            redirect(admin_url('tickets/add'));
        }

        $data['ticket']         = $this->tickets_model->get_ticket_by_id($id);
        $data['merged_tickets'] = $this->tickets_model->get_merged_tickets_by_primary_id($id);

        if (! $data['ticket']) {
            blank_page(_l('ticket_not_found'));
        }

        if (get_option('staff_access_only_assigned_departments') == 1) {
            if (! is_admin()) {
                $this->load->model('departments_model');
                $staff_departments = $this->departments_model->get_staff_departments(get_staff_user_id(), true);
                if (! in_array($data['ticket']->department, $staff_departments)) {
                    set_alert('danger', _l('ticket_access_by_department_denied'));
                    redirect(admin_url('access_denied'));
                }
            }
        }

        if ($this->input->post()) {
            $returnToTicketList = false;
            $data               = $this->input->post();

            if (isset($data['ticket_add_response_and_back_to_list'])) {
                $returnToTicketList = true;
                unset($data['ticket_add_response_and_back_to_list']);
            }

            $data['message'] = html_purify($this->input->post('message', false));
            $replyid         = $this->tickets_model->add_reply($data, $id, get_staff_user_id());

            if ($replyid) {
                set_alert('success', _l('replied_to_ticket_successfully', $id));
            }
            if (! $returnToTicketList) {
                redirect(admin_url('tickets/ticket/' . $id));
            } else {
                set_ticket_open(0, $id);
                redirect(admin_url('tickets'));
            }
        }
        // Load necessary models
        $this->load->model('knowledge_base_model');
        $this->load->model('departments_model');

        $data['statuses']                       = $this->tickets_model->get_ticket_status();
        $data['statuses']['callback_translate'] = 'ticket_status_translate';

        $data['departments']        = $this->departments_model->get();
        $data['predefined_replies'] = $this->tickets_model->get_predefined_reply();
        $data['priorities']         = $this->tickets_model->get_priority();
        if ($data['ticket']->department) {
            $data['services'] = $this->custom_tickets_model->get_services_by_department_id($data['ticket']->department);
        } else {
            $data['services'] = [];
        }
        if ($data['ticket']->service) {
            $data['sub_services'] = $this->custom_tickets_model->get_sub_services_by_service_id($data['ticket']->service);
        } else {
            $data['sub_services'] = [];
        }
        $data['channels']           = $this->custom_tickets_model->get_channels();
        if ($data['ticket']->ticketid) {
            $data['surveys'] = $this->custom_tickets_model->get_surveys_by_ticket_id($data['ticket']->ticketid);
        }
        $whereStaff                 = ['active' => 1];
        if (get_option('access_tickets_to_none_staff_members') == 0) {
            $whereStaff['is_not_staff'] = 0;
        }
        $data['staff']          = $this->staff_model->get('', $whereStaff);
        $data['articles']       = $this->knowledge_base_model->get();
        $data['ticket_replies'] = $this->tickets_model->get_ticket_replies($id);
        $data['bodyclass']      = 'top-tabs ticket single-ticket';
        $data['title']          = $data['ticket']->subject;
        $data['sender_blocked'] = total_rows(db_prefix() . 'spam_filters', [
            'type' => 'sender',
            'value' => $data['ticket']->ticket_email,
            'rel_type' => 'tickets',
        ]) > 0;
        $data['ticket']->ticket_notes = $this->misc_model->get_notes($id, 'ticket');
        add_admin_tickets_js_assets();
        $this->load->view('single', $data);
    }

    public function edit_message()
    {
        if (! can_staff_edit_ticket_message()) {
            access_denied();
        }

        if ($this->input->post()) {
            $data         = $this->input->post();
            $data['data'] = html_purify($this->input->post('data', false));

            if ($data['type'] == 'reply') {
                $this->db->where('id', $data['id']);
                $this->db->update(db_prefix() . 'ticket_replies', [
                    'message' => $data['data'],
                ]);
            } elseif ($data['type'] == 'ticket') {
                $this->db->where('ticketid', $data['id']);
                $this->db->update(db_prefix() . 'tickets', [
                    'message' => $data['data'],
                ]);
            }
            if ($this->db->affected_rows() > 0) {
                set_alert('success', _l('ticket_message_updated_successfully'));
            }
            redirect(admin_url('tickets/ticket/' . $data['main_ticket']));
        }
    }

    public function delete_ticket_reply($ticket_id, $reply_id)
    {
        if (! $reply_id) {
            redirect(admin_url('tickets'));
        }

        if (! can_staff_delete_ticket_reply()) {
            access_denied('delete ticket');
        }

        $response = $this->tickets_model->delete_ticket_reply($ticket_id, $reply_id);
        if ($response == true) {
            set_alert('success', _l('deleted', _l('ticket_reply')));
        } else {
            set_alert('warning', _l('problem_deleting', _l('ticket_reply')));
        }
        redirect(admin_url('tickets/ticket/' . $ticket_id));
    }

    public function change_status_ajax($id, $status)
    {
        if ($this->input->is_ajax_request()) {
            echo json_encode($this->tickets_model->change_ticket_status($id, $status));
        }
    }

    public function update_single_ticket_settings()
    {
        if ($this->input->post()) {
            if ($this->input->post('merge_ticket_ids') !== 0) {
                $ticketsToMerge = explode(',', $this->input->post('merge_ticket_ids') ?: '');

                $alreadyMergedTickets = $this->tickets_model->get_already_merged_tickets($ticketsToMerge);
                if (count($alreadyMergedTickets) > 0) {
                    echo json_encode([
                        'success' => false,
                        'message' => _l('cannot_merge_tickets_with_ids', implode(',', $alreadyMergedTickets)),
                    ]);

                    exit();
                }
            }

            $data   = $this->input->post();
            $email  = $data['email'] ?? '';
            $userid = (int) ($data['userid'] ?? 0);
            $dept   = $data['department'] ?? '';

            if (get_option('customer_contact_department') > 0
                && $dept == get_option('customer_contact_department')
                && !empty($email)
            ) {
                $this->db->where('email', $email);
                if ($userid > 0) {
                    $this->db->where('userid !=', $userid);
                }
                $existingContact = $this->db->get(db_prefix() . 'contacts')->row();
                if ($existingContact) {
                    $data['userid']    = $existingContact->userid;
                    $data['contactid'] = $existingContact->id;
                    $data['name']      = '';
                    $data['email']     = '';
                }
            }

            $success = $this->tickets_model->update_single_ticket_settings($data);
            if ($success) {
                if (get_option('staff_access_only_assigned_departments') == 1) {
                    $ticket = $this->tickets_model->get_ticket_by_id($this->input->post('ticketid'));
                    $this->load->model('departments_model');
                    $staff_departments = $this->departments_model->get_staff_departments(get_staff_user_id(), true);
                    if (! in_array($ticket->department, $staff_departments) && ! is_admin()) {
                        set_alert('success', _l('ticket_settings_updated_successfully_and_reassigned', $ticket->department_name));
                        echo json_encode([
                            'success'               => $success,
                            'department_reassigned' => true,
                        ]);

                        exit();
                    }
                }
                set_alert('success', _l('ticket_settings_updated_successfully'));
            }
            echo json_encode([
                'success' => $success,
            ]);

            exit();
        }
    }

    public function check_customer_contact_email()
    {
        if ($this->input->post()) {
            $email  = $this->input->post('email');
            $userid = (int) $this->input->post('userid');
            $exists = false;
            if (!empty($email)) {
                $this->db->where('email', $email);
                if ($userid > 0) {
                    $this->db->where('userid !=', $userid);
                }
                $exists = (bool) $this->db->get(db_prefix() . 'contacts')->row();
            }
            echo json_encode(['exists' => $exists]);
            exit();
        }
    }

    // Priorities
    // Get all ticket priorities
    public function priorities()
    {
        if (! is_admin()) {
            access_denied('Ticket Priorities');
        }
        $data['priorities'] = $this->tickets_model->get_priority();
        $data['title']      = _l('ticket_priorities');
        $this->load->view('admin/tickets/priorities/manage', $data);
    }

    // Add new priority od update existing
    public function priority()
    {
        if (! is_admin()) {
            access_denied('Ticket Priorities');
        }
        if ($this->input->post()) {
            if (! $this->input->post('id')) {
                $id = $this->tickets_model->add_priority($this->input->post());
                if ($id) {
                    set_alert('success', _l('added_successfully', _l('ticket_priority')));
                }
            } else {
                $data = $this->input->post();
                $id   = $data['id'];
                unset($data['id']);
                $success = $this->tickets_model->update_priority($data, $id);
                if ($success) {
                    set_alert('success', _l('updated_successfully', _l('ticket_priority')));
                }
            }

            exit;
        }
    }

    // Delete ticket priority
    public function delete_priority($id)
    {
        if (! is_admin()) {
            access_denied('Ticket Priorities');
        }
        if (! $id) {
            redirect(admin_url('tickets/priorities'));
        }
        $response = $this->tickets_model->delete_priority($id);
        if (is_array($response) && isset($response['referenced'])) {
            set_alert('warning', _l('is_referenced', _l('ticket_priority_lowercase')));
        } elseif ($response == true) {
            set_alert('success', _l('deleted', _l('ticket_priority')));
        } else {
            set_alert('warning', _l('problem_deleting', _l('ticket_priority_lowercase')));
        }
        redirect(admin_url('tickets/priorities'));
    }

    // List all ticket predefined replies
    public function predefined_replies()
    {
        if (staff_cant('view_predefined_reply', 'tickets')) {
            access_denied('Predefined Replies');
        }
        if ($this->input->is_ajax_request()) {
            $aColumns = [
                'name',
            ];
            $sIndexColumn = 'id';
            $sTable       = db_prefix() . 'tickets_predefined_replies';
            $result       = data_tables_init($aColumns, $sIndexColumn, $sTable, [], [], [
                'id',
            ]);
            $output  = $result['output'];
            $rResult = $result['rResult'];

            foreach ($rResult as $aRow) {
                $row = [];

                for ($i = 0; $i < count($aColumns); $i++) {
                    $_data = $aRow[$aColumns[$i]];
                    if ($aColumns[$i] == 'name') {
                        $_data = '<a href="' . admin_url('tickets/predefined_reply/' . $aRow['id']) . '" class="tw-font-medium">' . e($_data) . '</a>';
                    }
                    $row[] = $_data;
                }

                $options = '<div class="tw-flex tw-items-center tw-space-x-2">';
                if (staff_can('save_predefined_reply', 'tickets')) {
                    $options .= '<a href="' . admin_url('tickets/predefined_reply/' . $aRow['id']) . '" class="tw-text-neutral-500 hover:tw-text-neutral-700 focus:tw-text-neutral-700">
                    <i class="fa-regular fa-pen-to-square fa-lg"></i>
                    </a>';
                }
                if (staff_can('delete_predefined_reply', 'tickets')) {
                    $options .= '<a href="' . admin_url('tickets/delete_predefined_reply/' . $aRow['id']) . '"
                    class="tw-text-neutral-500 hover:tw-text-neutral-700 focus:tw-text-neutral-700 _delete">
                        <i class="fa-regular fa-trash-can fa-lg"></i>
                    </a>';
                }
                $options .= '</div>';
                $row[]              = $options;
                $output['aaData'][] = $row;
            }
            echo json_encode($output);

            exit();
        }
        $data['title'] = _l('predefined_replies');
        $this->load->view('predefined_replies/manage', $data);
    }

    public function get_predefined_reply_ajax($id)
    {
        echo json_encode($this->tickets_model->get_predefined_reply($id));
    }

    public function ticket_change_data()
    {
        if ($this->input->is_ajax_request()) {
            $contact_id = $this->input->post('contact_id');
            echo json_encode([
                'contact_data'          => $this->clients_model->get_contact($contact_id),
                'customer_has_projects' => customer_has_projects(get_user_id_by_contact_id($contact_id)),
            ]);
        }
    }

    // Add new reply or edit existing
    public function predefined_reply($id = '')
    {
        if (staff_cant('save_predefined_reply', 'tickets')) {
            access_denied('Predefined Reply');
        }
        if ($this->input->post()) {
            $data              = $this->input->post();
            $data['message']   = html_purify($this->input->post('message', false));
            $ticketAreaRequest = isset($data['ticket_area']);

            if (isset($data['ticket_area'])) {
                unset($data['ticket_area']);
            }

            if ($id == '') {
                $id = $this->tickets_model->add_predefined_reply($data);
                if (! $ticketAreaRequest) {
                    if ($id) {
                        set_alert('success', _l('added_successfully', _l('predefined_reply')));
                        redirect(admin_url('tickets/predefined_reply/' . $id));
                    }
                } else {
                    echo json_encode(['success' => $id ? true : false, 'id' => $id]);

                    exit;
                }
            } else {
                $success = $this->tickets_model->update_predefined_reply($data, $id);
                if ($success) {
                    set_alert('success', _l('updated_successfully', _l('predefined_reply')));
                }
                redirect(admin_url('tickets/predefined_reply/' . $id));
            }
        }
        if ($id == '') {
            $title = _l('add_new', _l('predefined_reply'));
        } else {
            $predefined_reply         = $this->tickets_model->get_predefined_reply($id);
            $data['predefined_reply'] = $predefined_reply;
            $title                    = _l('edit', _l('predefined_reply')) . ' ' . $predefined_reply->name;
        }
        $data['title'] = $title;
        $this->load->view('predefined_replies/reply', $data);
    }

    // Delete ticket reply from database
    public function delete_predefined_reply($id)
    {
        if (staff_cant('delete_predefined_reply', 'tickets')) {
            access_denied('Delete Predefined Reply');
        }
        if (! $id) {
            redirect(admin_url('tickets/predefined_replies'));
        }
        $response = $this->tickets_model->delete_predefined_reply($id);
        if ($response == true) {
            set_alert('success', _l('deleted', _l('predefined_reply')));
        } else {
            set_alert('warning', _l('problem_deleting', _l('predefined_reply_lowercase')));
        }
        redirect(admin_url('tickets/predefined_replies'));
    }

    // Ticket statuses
    // Get all ticket statuses
    public function statuses()
    {
        if (! is_admin()) {
            access_denied('Ticket Statuses');
        }
        $data['statuses'] = $this->tickets_model->get_ticket_status();
        $data['title']    = 'Ticket statuses';
        $this->load->view('admin/tickets/tickets_statuses/manage', $data);
    }

    // Add new or edit existing status
    public function status()
    {
        if (! is_admin()) {
            access_denied('Ticket Statuses');
        }
        if ($this->input->post()) {
            if (! $this->input->post('id')) {
                $id = $this->tickets_model->add_ticket_status($this->input->post());
                if ($id) {
                    set_alert('success', _l('added_successfully', _l('ticket_status')));
                }
            } else {
                $data = $this->input->post();
                $id   = $data['id'];
                unset($data['id']);
                $success = $this->tickets_model->update_ticket_status($data, $id);
                if ($success) {
                    set_alert('success', _l('updated_successfully', _l('ticket_status')));
                }
            }

            exit;
        }
    }

    // Delete ticket status from database
    public function delete_ticket_status($id)
    {
        if (! is_admin()) {
            access_denied('Ticket Statuses');
        }
        if (! $id) {
            redirect(admin_url('tickets/statuses'));
        }
        $response = $this->tickets_model->delete_ticket_status($id);
        if (is_array($response) && isset($response['default'])) {
            set_alert('warning', _l('cant_delete_default', _l('ticket_status_lowercase')));
        } elseif (is_array($response) && isset($response['referenced'])) {
            set_alert('danger', _l('is_referenced', _l('ticket_status_lowercase')));
        } elseif ($response == true) {
            set_alert('success', _l('deleted', _l('ticket_status')));
        } else {
            set_alert('warning', _l('problem_deleting', _l('ticket_status_lowercase')));
        }
        redirect(admin_url('tickets/statuses'));
    }

    // List all ticket services
    public function services()
    {
        if (staff_cant('view', 'services')) {
            access_denied('Services');
        }
        if ($this->input->is_ajax_request()) {
            $aColumns = [
                'serviceid',
                db_prefix() . 'services.name as name',
                'department_id',
                'survey'
            ];
            $sIndexColumn = 'serviceid';
            $sTable       = db_prefix() . 'services';
            $join         = [];
            $result       = data_tables_init($aColumns, $sIndexColumn, $sTable, $join, [], [
                'serviceid',
            ]);
            $output  = $result['output'];
            $rResult = $result['rResult'];

            foreach ($rResult as $aRow) {
                $row = [];

                $row[] = $aRow['serviceid'];

                $row[] = '<a href="#" class="tw-font-medium" onclick="edit_service(this,' . $aRow['serviceid'] . ');return false" data-name="' . $aRow['name'] . '" data-department_id="' . $aRow['department_id'] . '" data-survey="' . $aRow['survey'] . '">' . $aRow['name'] . '</a>';

                if ($aRow['department_id'] != '') {
                    $row[] = get_department_names_by_ids($aRow['department_id']);
                } else {
                    $row[] = '';
                }

                if ($aRow['survey'] != '') {
                    $row[] = get_survey_names_by_ids($aRow['survey']);
                } else {
                    $row[] = '';
                }

                $options = '';
                if (staff_can('edit', 'services')) {
                    $options .= '<a href="#" onclick="edit_service(this,' . $aRow['serviceid'] . '); return false;" data-name="' . $aRow['name'] . '" data-department_id="' . $aRow['department_id'] . '" data-survey="' . $aRow['survey'] . '" class="tw-text-neutral-500 hover:tw-text-neutral-700 focus:tw-text-neutral-700 tw-mr-2">
                    <i class="fa-regular fa-pen-to-square fa-lg"></i>
                    </a>';
                }
                if (staff_can('delete', 'services')) {
                    $options .= '<a href="' . admin_url('tickets/delete_service/' . $aRow['serviceid']) . '" class="tw-text-neutral-500 hover:tw-text-neutral-700 focus:tw-text-neutral-700 _delete">
                    <i class="fa-regular fa-trash-can fa-lg"></i>
                    </a>';
                }

                $row[]              = $options;
                $output['aaData'][] = $row;
            }
            echo json_encode($output);

            exit();
        }
        $data['title'] = _l('services');
        $data['departments'] = $this->departments_model->get();
        $data['surveys'] = $this->custom_tickets_model->get_surveys();
        $this->load->view('services/manage', $data);
    }

    // Add new service od delete existing one
    public function service($id = '')
    {
        if (staff_cant('create', 'services') || staff_cant('edit', 'services')) {
            access_denied('Services');
        }

        if ($this->input->post()) {
            $post_data = $this->input->post();
            if (!empty($post_data['department_id'])) {
                $post_data['department_id'] = implode(',', $post_data['department_id']);
            }
            if (!empty($post_data['survey'])) {
                $post_data['survey'] = implode(',', $post_data['survey']);
            }
            if (!$this->input->post('id')) {
                $requestFromTicketArea = isset($post_data['ticket_area']);
                if (isset($post_data['ticket_area'])) {
                    unset($post_data['ticket_area']);
                }
                if (staff_cant('create', 'services')) {
                    access_denied('Services');
                }
                $id = $this->tickets_model->add_service($post_data);
                if (!$requestFromTicketArea) {
                    if ($id) {
                        set_alert('success', _l('added_successfully', _l('service')));
                    }
                } else {
                    echo json_encode(['success' => $id ? true : false, 'id' => $id, 'name' => $post_data['name']]);
                }
            } else {
                $id = $post_data['id'];
                unset($post_data['id']);
                if (staff_cant('edit', 'services')) {
                    access_denied('Services');
                }
                $success = $this->tickets_model->update_service($post_data, $id);
                if ($success) {
                    set_alert('success', _l('updated_successfully', _l('service')));
                }
            }

            exit;
        }
    }

    // Delete ticket service from database
    public function delete_service($id)
    {
        if (staff_cant('delete', 'services')) {
            access_denied('Services');
        }
        if (!$id) {
            redirect(admin_url('tickets/services'));
        }
        $response = $this->tickets_model->delete_service($id);
        if (is_array($response) && isset($response['referenced'])) {
            set_alert('warning', _l('is_referenced', _l('service_lowercase')));
        } elseif ($response == true) {
            set_alert('success', _l('deleted', _l('service')));
        } else {
            set_alert('warning', _l('problem_deleting', _l('service_lowercase')));
        }
        redirect(admin_url('tickets/services'));
    }

    public function block_sender()
    {
        if ($this->input->post()) {
            $this->load->model('spam_filters_model');
            $sender  = $this->input->post('sender');
            $success = $this->spam_filters_model->add(['type' => 'sender', 'value' => $sender], 'tickets');
            if ($success) {
                set_alert('success', _l('sender_blocked_successfully'));
            }
        }
    }

    public function bulk_action()
    {
        hooks()->do_action('before_do_bulk_action_for_tickets');
        if ($this->input->post()) {
            $ids                  = $this->input->post('ids');
            $is_admin             = is_admin();
            $staffCanDeleteTicket = can_staff_delete_ticket();

            if (! is_array($ids)) {
                return;
            }

            if ($this->input->post('merge_tickets')) {
                $primary_ticket = $this->input->post('primary_ticket');
                $status         = $this->input->post('primary_ticket_status');

                if ($this->tickets_model->is_merged($primary_ticket)) {
                    set_alert('warning', _l('cannot_merge_into_merged_ticket'));

                    return;
                }

                $total_merged = $this->tickets_model->merge($primary_ticket, $status, $ids);
            } elseif ($this->input->post('mass_delete')) {
                $total_deleted = 0;
                if ($is_admin || $staffCanDeleteTicket) {
                    foreach ($ids as $id) {
                        if ($this->tickets_model->delete($id)) {
                            $total_deleted++;
                        }
                    }
                } else {
                    ajax_access_denied();

                    return;
                }
            } else {
                $status     = $this->input->post('status');
                $department = $this->input->post('department');
                $service    = $this->input->post('service');
                $priority   = $this->input->post('priority');
                $tags       = $this->input->post('tags');

                foreach ($ids as $id) {
                    if ($status) {
                        $this->db->where('ticketid', $id);
                        $this->db->update(db_prefix() . 'tickets', [
                            'status' => $status,
                        ]);
                    }
                    if ($department) {
                        $this->db->where('ticketid', $id);
                        $this->db->update(db_prefix() . 'tickets', [
                            'department' => $department,
                        ]);
                    }
                    if ($priority) {
                        $this->db->where('ticketid', $id);
                        $this->db->update(db_prefix() . 'tickets', [
                            'priority' => $priority,
                        ]);
                    }

                    if ($service) {
                        $this->db->where('ticketid', $id);
                        $this->db->update(db_prefix() . 'tickets', [
                            'service' => $service,
                        ]);
                    }
                    if ($tags) {
                        handle_tags_save($tags, $id, 'ticket');
                    }
                }
            }

            if ($this->input->post('mass_delete')) {
                set_alert('success', _l('total_tickets_deleted', $total_deleted));
            } elseif ($this->input->post('merge_tickets') && $total_merged > 0) {
                set_alert('success', _l('tickets_merged'));
            }
        }
    }

    public function sub_services()
    {
        if (staff_cant('view', 'services')) {
            access_denied('Services');
        }

        $data['title'] = _l('sub_services');

        $data['services'] = $this->custom_tickets_model->get_services_with_department();

        $this->load->view('sub_services/manage', $data);
    }

    public function table_sub_services()
    {
        if ($this->input->is_ajax_request()) {
            $this->app->get_table_data(module_views_path(TICKETS_MODULE_NAME, 'includes/table_sub_services'));
        }
    }

    public function sub_service()
    {
        if (staff_cant('create', 'services') || staff_cant('edit', 'services')) {
            access_denied('Services');
        }

        if ($this->input->post()) {
            $data = $this->input->post();

            if ($data['id'] == '') {
                unset($data['id']);
                if (staff_cant('create', 'services')) {
                    access_denied('Services');
                }
                $id = $this->tickets_model->add_sub_service($data);
                if (is_numeric($id)) {
                    set_alert('success', _l('sub_service_added_successfully'));
                } else {
                    set_alert('danger', _l('sub_service_not_added'));
                }
            } else {
                $id = $data['id'];
                unset($data['id']);
                if (staff_cant('edit', 'services')) {
                    access_denied('Services');
                }
                $success = $this->tickets_model->update_sub_service($data, $id);
                if ($success) {
                    set_alert('success', _l('sub_service_updated_successfully'));
                } else {
                    set_alert('danger', _l('sub_service_not_updated'));
                }
            }
        }

        redirect(admin_url('tickets/sub_services'));
    }

    public function get_sub_service_by_id($id)
    {
        $response['status'] = 0;
        if (is_numeric($id)) {
            $sub_service = $this->tickets_model->get_sub_service_by_id($id);
            if (!empty($sub_service)) {
                $response['status'] = 1;
                $response['sub_service'] = $sub_service;
            }
        }

        echo json_encode($response);
        die();
    }

    public function delete_sub_service($id)
    {
        if (staff_cant('delete', 'services')) {
            access_denied('Services');
        }
        if (!$id) {
            redirect(admin_url('tickets/sub_services'));
        }
        $response = $this->tickets_model->delete_sub_service($id);
        if (is_array($response) && isset($response['referenced'])) {
            set_alert('warning', _l('is_referenced', _l('sub_service_lowercase')));
        } elseif ($response == true) {
            set_alert('success', _l('deleted', _l('sub_service')));
        } else {
            set_alert('warning', _l('problem_deleting', _l('sub_service_lowercase')));
        }
        redirect(admin_url('tickets/sub_services'));
    }

    public function get_department_and_services_by_contact_id()
    {
        $response['status'] = 0;
        if ($this->input->post()) {
            if (is_numeric($this->input->post('contact_id'))) {
                $department = $this->custom_tickets_model->get_department_by_contact_id($this->input->post('contact_id'));
                if (is_numeric($department)) {
                    $response['status'] = 1;
                    $response['department'] = $department;

                    $department_data = $this->custom_tickets_model->get_department_by_id($department);
                    if (!empty($department_data)) {
                        $response['department_reference'] = $department_data['unique_reference'];
                    }

                    $services = $this->custom_tickets_model->get_services_by_department_id($department);
                    if (!empty($services)) {
                        $response['services'] = $services;
                    }
                }
            }
        }

        echo json_encode($response);
        die();
    }

    public function get_services_by_department_id()
    {
        $response['status'] = 0;
        if ($this->input->post()) {
            if (is_numeric($this->input->post('department_id'))) {
                $services = $this->custom_tickets_model->get_services_by_department_id($this->input->post('department_id'));
                if (!empty($services)) {
                    $response['status'] = 1;
                    $response['services'] = $services;
                }
            }
        }

        echo json_encode($response);
        die();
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

    public function remove_company_logo($client_id)
    {
        if (is_numeric($client_id)) {
            $remove = $this->custom_tickets_model->remove_company_logo($client_id);
            if ($remove) {
                set_alert('success', _l('company_logo_removed_successfully'));
            } else {
                set_alert('danger', _l('company_logo_not_removed'));
            }
        }

        redirect(admin_url('clients/client/' . $client_id));
    }

    public function check_uncheck_ticket_survey()
    {
        $response['status'] = 0;
        if ($this->input->post()) {
            $ticket_id = $this->input->post('ticket_id');
            $survey_id = $this->input->post('survey_id');
            $selected = $this->input->post('selected');
            if (is_numeric($survey_id)) {
                $update = $this->custom_tickets_model->check_uncheck_ticket_survey($ticket_id, $survey_id, $selected);
                if ($update) {
                    $response['status'] = 1;
                    $response['message'] = _l('ticket_survey_updated');
                } else {
                    $response['message'] = _l('ticket_survey_not_updated');
                }
            }
        }

        echo json_encode($response);
        die();
    }

    public function resend_survey($survey_id, $ticket_id)
    {
        $this->load->model(SURVEYS_MODULE_NAME . '/surveys_model');
        if (is_numeric($survey_id) && is_numeric($ticket_id)) {
            $survey = $this->surveys_model->get($survey_id);
            $ticket = $this->tickets_model->get_ticket_by_id($ticket_id);

            if (isset($survey) && isset($ticket)) {
                $template_data['ticket_id'] = isset($ticket->ticketid) ? $ticket->ticketid : '';
                $template_data['ticket_subject'] = isset($ticket->subject) ? $ticket->subject : '';
                $template_data['ticket_date'] = isset($ticket->date) ? $ticket->date : '';
                $template_data['ticket_department'] = isset($ticket->department_name) ? $ticket->department_name : '';
                $template_data['ticket_status'] = isset($ticket->status_name) ? $ticket->status_name : '';
                $template_data['ticket_priority'] = isset($ticket->priority_name) ? $ticket->priority_name : '';
                $template_data['ticket_service'] = isset($ticket->service_name) ? $ticket->service_name : '';
                $template_data['ticket_sub_service'] = isset($ticket->sub_service) && $ticket->sub_service > 0 ? get_sub_service_name_by_id($ticket->sub_service) : '';
                $template_data['customer_name'] = isset($ticket->company) ? $ticket->company : '';
                $template_data['contact_name'] = isset($ticket->firstname) || isset($ticket->lastname) ? $ticket->firstname . ' ' . $ticket->lastname : '';
                $template_data['survey_name'] = $survey->subject;
                $template_data['survey_link'] = '<a href="' . site_url('tickets/survey/index/' . $survey_id . '/' . $ticket_id) . '">' . site_url('tickets/survey/index/' . $survey_id . '/' . $ticket_id) . '</a>';

                $template_data['mail_to'] = isset($ticket->email) ? $ticket->email : '';

                $template = mail_template('Ticket_survey_sent_to_contact', 'tickets', array_to_object($template_data));
                if ($template->send()) {
                    $this->db->where('survey_id', $survey_id);
                    $this->db->where('ticket_id', $ticket_id);
                    $this->db->update(db_prefix() . 'ticket_surveys', ['survey_status' => 1]);

                    $ticket_activity = [];
                    $ticket_activity['ticket_id'] = $ticket_id;
                    $ticket_activity['status_id'] = $ticket->status;
                    if (get_staff_user_id()) {
                        $ticket_activity['staff_id'] = get_staff_user_id();
                    } else {
                        $ticket_activity['staff_id'] = 0;
                    }
                    if (get_contact_user_id()) {
                        $ticket_activity['contact_id'] = get_contact_user_id();
                    } else {
                        $ticket_activity['contact_id'] = 0;
                    }
                    $ticket_activity['date'] = date('Y-m-d H:i:s');
                    $ticket_activity['description'] = 'Email Sent To [Email: ' . $ticket->email . ', Survey: ' . $survey->subject . ']';
                    ticket_activity_log($ticket_activity);

                    set_alert('success', _l('survey_resend_successfully'));
                } else {
                    set_alert('danger', _l('survey_not_send'));
                }
            }
        } else {
            set_alert('danger', _l('survey_not_send'));
        }

        redirect(admin_url('tickets/ticket/' . $ticket_id . '?tab=surveys'));
    }

    public function survey_report()
    {
        if (staff_cant('view', 'surveys')) {
            access_denied('surveys');
        }

        $this->load->model(SURVEYS_MODULE_NAME . '/surveys_model');

        $data['title'] = _l('survey_report');

        $data['surveys'] = $this->custom_tickets_model->get_surveys();

        $data['clients'] = $this->clients_model->get();

        $data['departments'] = $this->departments_model->get();

        $this->load->view('report/survey_report', $data);
    }

    public function table_survey_report()
    {
        if ($this->input->is_ajax_request()) {
            $this->app->get_table_data(module_views_path(TICKETS_MODULE_NAME, 'includes/table_survey_report'));
        }
    }

    public function view_survey_result($ticket_survey_id)
    {
        if (staff_cant('view', 'surveys')) {
            access_denied('surveys');
        }

        $this->load->model(SURVEYS_MODULE_NAME . '/surveys_model');

        if (is_numeric($ticket_survey_id)) {
            $this->db->where('id', $ticket_survey_id);
            $this->db->where('survey_status', 2);
            $ticket_survey = $this->db->get(db_prefix() . 'ticket_surveys')->row_array();
            if (!empty($ticket_survey)) {
                $this->db->where('resultsetid', $ticket_survey['survey_result_id']);
                $survey_result = $this->db->get(db_prefix() . 'surveyresultsets')->row_array();
                if (!empty($survey_result)) {
                    $data['survey_result'] = $survey_result;

                    $survey = $this->surveys_model->get($survey_result['surveyid']);
                    if (isset($survey)) {
                        $data['survey'] = $survey;

                        $data['title'] = $survey->subject;
                    }
                }
            }
        }

        $this->load->view('report/survey_report_result', $data);
    }

    public function get_survey_result_by_ticket_survey_id($ticket_survey_id)
    {
        $response['status'] = 0;
        if (staff_can('view', 'surveys')) {
            $this->load->model(SURVEYS_MODULE_NAME . '/surveys_model');

            if (is_numeric($ticket_survey_id)) {
                $this->db->where('id', $ticket_survey_id);
                $this->db->where('survey_status', 2);
                $ticket_survey = $this->db->get(db_prefix() . 'ticket_surveys')->row_array();
                if (!empty($ticket_survey)) {
                    $this->db->where('resultsetid', $ticket_survey['survey_result_id']);
                    $survey_result = $this->db->get(db_prefix() . 'surveyresultsets')->row_array();
                    if (!empty($survey_result)) {
                        $data['survey_result'] = $survey_result;

                        $survey = $this->surveys_model->get($survey_result['surveyid']);
                        if (isset($survey)) {
                            $data['survey'] = $survey;

                            $data['title'] = $survey->subject;

                            $response['status'] = 1;
                            $response['result'] = $this->load->view('view_survey_result_modal', $data, true);
                        }
                    } else {
                        $response['message'] = _l('survey_result_not_available');
                    }
                } else {
                    $response['message'] = _l('survey_result_not_available');
                }
            } else {
                $response['message'] = _l('survey_result_not_available');
            }
        } else {
            $response['message'] = _l('access_denied');
        }

        echo json_encode($response);
        die();
    }

    public function get_department_by_id()
    {
        $response['status'] = 0;
        if ($this->input->post()) {
            $department_id = $this->input->post('department_id');
            if (is_numeric($department_id)) {
                $department = $this->custom_tickets_model->get_department_by_id($department_id);
                if (!empty($department)) {
                    $response['status'] = 1;
                    $response['department'] = $department;
                }
            }
        }

        echo json_encode($response);
        die();
    }

    public function support_report($id)
    {
        ini_set('max_execution_time', -1);
        ini_set('memory_limit', -1);
        set_time_limit(0);

        require module_dir_path(TICKETS_MODULE_NAME) . 'vendor/autoload.php';

        if (is_numeric($id)) {
            $this->db->where('id', $id);
            $this->db->where('status', 0);
            $report_value = $this->db->get(db_prefix() . 'tickets_report')->row_array();
            if (!empty($report_value)) {
                $filter_data = $report_value['filter_data'];
                $filter_array = unserialize($filter_data);
                if (!empty($filter_array)) {
                    $this->db->select(db_prefix() . 'tickets.ticketid as ticket_number');
                    $this->db->select(db_prefix() . 'departments.name as department');
                    $this->db->select(db_prefix() . 'departments.unique_reference as unique_reference');
                    $this->db->select(db_prefix() . 'tickets.userid as client_id');
                    $this->db->select(db_prefix() . 'tickets.contactid as contact_id');
                    $this->db->select(db_prefix() . 'services.name as service_name');
                    $this->db->select(db_prefix() . 'sub_services.name as sub_service_name');
                    $this->db->select(db_prefix() . 'tickets.subject as subject');
                    $this->db->select(db_prefix() . 'tickets_priorities.name as priority_name');
                    $this->db->select(db_prefix() . 'tickets_channel_type.name as channel_name');
                    $this->db->select(db_prefix() . 'tickets_status.name as status_name');
                    $this->db->select(db_prefix() . 'tickets.name as name');
                    $this->db->select(db_prefix() . 'tickets.email as email');
                    $this->db->select(db_prefix() . 'tickets.date as created_date');
                    $this->db->select(db_prefix() . 'tickets.lastreply as ans_date');
                    $this->db->select('(SELECT date FROM ' . db_prefix() . 'tickets_activity_log as tas WHERE tas.ticket_id = ' . db_prefix() . 'tickets.ticketid AND tas.status_id IN(' . TICKET_CLOSED_STATUS_ID . ') ORDER BY tas.date DESC LIMIT 1) as close_date');
                    $this->db->select(db_prefix() . 'tickets.assigned as assigned');
                    $this->db->select(db_prefix() . 'tickets.message as message');
                    $this->db->select('(SELECT n.description
                    FROM ' . db_prefix() . 'notes n
                    WHERE n.rel_id = ' . db_prefix() . 'tickets.ticketid AND n.rel_type = "ticket"
                    ORDER BY n.dateadded DESC
                    LIMIT 1) as last_note');
                    $this->db->join(db_prefix() . 'departments', db_prefix() . 'departments.departmentid = ' . db_prefix() . 'tickets.department', 'left');
                    $this->db->join(db_prefix() . 'services', db_prefix() . 'services.serviceid = ' . db_prefix() . 'tickets.service', 'left');
                    $this->db->join(db_prefix() . 'sub_services', db_prefix() . 'sub_services.id = ' . db_prefix() . 'tickets.sub_service', 'left');
                    $this->db->join(db_prefix() . 'tickets_priorities', db_prefix() . 'tickets_priorities.priorityid = ' . db_prefix() . 'tickets.priority', 'left');
                    $this->db->join(db_prefix() . 'tickets_channel_type', db_prefix() . 'tickets_channel_type.id = ' . db_prefix() . 'tickets.channel_type_id', 'left');
                    $this->db->join(db_prefix() . 'tickets_status', db_prefix() . 'tickets_status.ticketstatusid = ' . db_prefix() . 'tickets.status', 'left');
                    $departments = $filter_array['department'];
                    if (!empty($departments)) {
                        $this->db->where_in(db_prefix() . 'tickets.department', $departments);
                    }
                    $services = $filter_array['service'];
                    if (!empty($services)) {
                        $this->db->where_in(db_prefix() . 'tickets.service', $services);
                    }
                    $sub_services = $filter_array['sub_service'];
                    if (!empty($sub_services)) {
                        $this->db->where_in(db_prefix() . 'tickets.sub_service', $sub_services);
                    }
                    $channels = $filter_array['channel'];
                    if (!empty($channels)) {
                        $this->db->where_in(db_prefix() . 'tickets.channel_type_id', $channels);
                    }
                    $statuses = $filter_array['status'];
                    if (!empty($statuses)) {
                        $this->db->where_in(db_prefix() . 'tickets.status', $statuses);
                    }
                    if (isset($filter_array['start_date'])) {
                        $convertedStartDate = date('Y-m-d H:i:s', strtotime($filter_array['start_date']));
                        $this->db->where('date >=', $convertedStartDate);
                    }
                    if (isset($filter_array['end_date'])) {
                        $convertedEndDate = date('Y-m-d H:i:s', strtotime($filter_array['end_date']));
                        $this->db->where('date <=', $convertedEndDate);
                    }
                    $this->db->group_by(db_prefix() . 'tickets.ticketid');
                    $this->db->order_by(db_prefix() . 'departments.name', 'desc');
                    $tickets_data = $this->db->get(db_prefix() . 'tickets')->result_array();

                    $spreadsheet = new Spreadsheet();

                    $spreadsheet->setActiveSheetIndex(0);

                    $column = 1;

                    $ticket_table_title_data = [];
                    $ticket_table_title_data['ticketid'] = '#';
                    $ticket_table_title_data['department'] = _l('als_department');
                    $ticket_table_title_data['unique_reference'] = _l('als_unique_reference');
                    $ticket_table_title_data['company'] = _l('als_company');
                    $ticket_table_title_data['service'] = _l('als_service');
                    $ticket_table_title_data['sub_service'] = _l('als_sub_service');
                    $ticket_table_title_data['subject'] = _l('als_subject');
                    $ticket_table_title_data['priority'] = _l('als_priority');
                    $ticket_table_title_data['channel'] = _l('als_channel');
                    $ticket_table_title_data['status'] = _l('als_status');
                    $ticket_table_title_data['company_group'] = _l('als_company_group');
                    $ticket_table_title_data['full_name'] = _l('als_name_of_client');
                    $ticket_table_title_data['contact'] = _l('als_contact_email');
                    $ticket_table_title_data['created_date'] = _l('als_created_date');
                    $ticket_table_title_data['first_answered_date'] = _l('als_first_answered_date');
                    $ticket_table_title_data['closed_date'] = _l('als_closed_date');
                    $ticket_table_title_data['assigned'] = _l('als_assigned');
                    $ticket_table_title_data['description'] = _l('als_description');
                    $ticket_table_title_data['merged_tickets'] = _l('als_merged_tickets');
                    $ticket_table_title_data['csat_score'] = _l('als_csat_score');
                    $ticket_table_title_data['last_note'] = _l('als_last_note');

                    foreach ($ticket_table_title_data as $field) {
                        $spreadsheet->getActiveSheet()->setCellValue([$column, 1], $field);
                        $column++;
                    }

                    $spreadsheet->getActiveSheet()->fromArray($ticket_table_title_data);

                    if (!empty($tickets_data)) {
                        // Bulk-load all lookups (company, groups, contacts, staff, replies, merged, CSAT) in a few queries
                        $report_rows = build_support_report_rows($tickets_data);
                        unset($tickets_data);
                        $spreadsheet->getActiveSheet()->fromArray($report_rows, null, 'A2');
                        unset($report_rows);
                    }

                    $file_path = FCPATH . 'uploads/support_report/';
                    $file_name = rand() . '_support_report_' . date('Y_m_d_H_i_s') . '.xlsx';
                    if (!is_dir($file_path)) {
                        mkdir($file_path, 0777, true);
                    }
                    $object_writer = new Xlsx($spreadsheet);
                    $object_writer->save($file_path . $file_name);
                    $spreadsheet->disconnectWorksheets();
                    unset($object_writer, $spreadsheet);

                    $this->db->where('id', $report_value['id']);
                    $this->db->update(db_prefix() . 'tickets_report', array(
                        'file_name' => $file_name,
                        'file_path' => 'uploads/support_report/' . $file_name,
                        'status' => 1,
                    ));

                    /******** For Send Email ********/
                    if (strlen(get_option('smtp_host')) > 0 && strlen(get_option('smtp_password')) > 0 && strlen(get_option('smtp_username')) > 0) {
                        $this->load->config('email');
                        $this->email->set_newline("\r\n");
                        $this->email->from(trim(get_option('smtp_email')), '');
                        $this->email->to($report_value['user_email']);
                        $this->email->subject('Support Report');
                        $message_str = '<strong>Dear User,<br /><br /><br /></strong>';
                        $message_str .= '<p>Your Report is ready <a href="' . base_url() . 'tickets/download/report/' . $report_value['id'] . '">Please Click here</a> to download. </p><br />';
                        $message_str .= '<br>';
                        $message_str .= '<p>Best Regards</p>';
                        $this->email->message($message_str);
                        if ($this->email->send()) {
                            set_alert('success', 'The support report has been generated successfully and the download link has been emailed to the user.');
                            redirect(admin_url('tickets/report'));
                        } else {
                            set_alert('danger', $this->email->print_debugger());
                            redirect(admin_url('tickets/report'));
                        }
                    }
                    // SMTP not configured: report is generated, just no email
                    set_alert('success', 'The support report has been generated successfully.');
                    redirect(admin_url('tickets/report'));
                }
            } else {
                set_alert('danger', 'The requested support report could not be found or has already been processed.');
                redirect(admin_url('tickets/report'));
            }
        } else {
            set_alert('danger', 'Invalid support report request. Please verify the report ID and try again.');
            redirect(admin_url('tickets/report'));
        }
    }

    public function pmd_report()
    {
        $data['title'] = _l('pmd_report');

        $data['customers'] = $this->clients_model->get();

        $this->load->view('pmd_report', $data);
    }

    public function table_pmd_report()
    {
        $this->app->get_table_data(module_views_path(TICKETS_MODULE_NAME, 'includes/table_pmd_report'));
    }
}
