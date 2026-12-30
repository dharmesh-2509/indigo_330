<?php defined('BASEPATH') or exit('No direct script access allowed');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class Script extends App_Controller
{
    public function __construct()
    {
        parent::__construct();
    }

    public function support_report()
    {
        ini_set('max_execution_time', -1);
        ini_set('memory_limit', -1);
        set_time_limit(0);

        require module_dir_path(TICKETS_MODULE_NAME) . 'vendor/autoload.php';

        $this->db->where('status', 0);
        $report_data = $this->db->get(db_prefix() . 'tickets_report')->result_array();

        if (!empty($report_data)) {
            foreach ($report_data as $key => $report_value) {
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
                            echo 'Mail Sent';
                        } else {
                            echo 'Mail Sending Failed';
                            echo $this->email->print_debugger();
                        }
                    }
                }
            }
        }
    }

    /**
     * Imports services and sub services from "nucleus services.xlsx" in the tickets module.
     * Preview: tickets/script/import_services
     * Save:    tickets/script/import_services?commit=1
     * Safe to run again: existing services and sub services are reused.
     */
    public function import_services()
    {
        if (!is_admin()) {
            show_404();
        }

        require module_dir_path(TICKETS_MODULE_NAME) . 'vendor/autoload.php';

        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
        $reader->setReadDataOnly(true);
        $rows = $reader->load(module_dir_path(TICKETS_MODULE_NAME) . 'nucleus services.xlsx')
            ->getActiveSheet()
            ->toArray();
        array_shift($rows); // header row

        // Names are compared ignoring case and repeated spaces
        $clean = function ($value) {
            return trim(preg_replace('/\s+/u', ' ', (string) $value));
        };
        $key = function ($value) use ($clean) {
            return mb_strtolower($clean($value));
        };

        $departments      = [];
        $department_names = [];
        foreach ($this->db->get(db_prefix() . 'departments')->result_array() as $department) {
            $departments[$key($department['name'])]             = $department['departmentid'];
            $department_names[$department['departmentid']]      = $department['name'];
        }

        // Collapse the repeated rows into unique services, departments and sub services
        $services            = [];
        $missing_departments = [];
        foreach ($rows as $row) {
            list($name, $parent, $department, $active) = array_map($clean, array_pad($row, 4, ''));
            if ($name === '' || $key($active) !== 'yes') {
                continue;
            }

            $is_service   = $key($parent) === 'parent category';
            $service_name = $is_service ? $name : $parent;
            $service_key  = $key($service_name);

            if (!isset($services[$service_key])) {
                $services[$service_key] = ['name' => $service_name, 'departments' => [], 'sub_services' => []];
            }

            if (isset($departments[$key($department)])) {
                $department_id = $departments[$key($department)];

                $services[$service_key]['departments'][$department_id] = $department_id;
            } else {
                $missing_departments[$key($department)] = $department;
            }

            if (!$is_service) {
                $services[$service_key]['sub_services'][$key($name)] = $name;
            }
        }

        if (!empty($missing_departments)) {
            echo 'Nothing was saved. Create these departments first:<br>' . implode('<br>', array_map('html_escape', $missing_departments));

            return;
        }

        $existing_services = [];
        foreach ($this->db->get(db_prefix() . 'services')->result_array() as $service) {
            $existing_services[$key($service['name'])] = $service;
        }

        $existing_sub_services = [];
        foreach ($this->db->get(db_prefix() . 'sub_services')->result_array() as $sub_service) {
            $existing_sub_services[$sub_service['service_id']][$key($sub_service['name'])] = true;
        }

        $commit           = $this->input->get('commit') === '1';
        $new_services     = 0;
        $updated_services = 0;
        $new_sub_services = 0;
        $report           = '';

        ksort($services);
        foreach ($services as $service_key => $service) {
            $existing       = isset($existing_services[$service_key]) ? $existing_services[$service_key] : null;
            $current_ids    = $existing ? array_filter(explode(',', (string) $existing['department_id'])) : [];
            $department_ids = array_unique(array_merge($current_ids, $service['departments']));
            $service_id     = $existing ? $existing['serviceid'] : null;
            $status         = 'exists';

            if (!$existing) {
                $status = 'new';
                $new_services++;
                if ($commit) {
                    $this->db->insert(db_prefix() . 'services', [
                        'name'          => $service['name'],
                        'department_id' => implode(',', $department_ids),
                    ]);
                    $service_id = $this->db->insert_id();
                }
            } elseif (count($department_ids) > count($current_ids)) {
                $status = 'departments added';
                $updated_services++;
                if ($commit) {
                    $this->db->where('serviceid', $service_id);
                    $this->db->update(db_prefix() . 'services', ['department_id' => implode(',', $department_ids)]);
                }
            }

            $names = array_intersect_key($department_names, array_flip($department_ids));
            $report .= "\n" . $service['name'] . ' [' . $status . '] - ' . implode(', ', $names) . "\n";

            foreach ($service['sub_services'] as $sub_key => $sub_name) {
                $exists = isset($existing_sub_services[$service_id][$sub_key]);
                if (!$exists) {
                    $new_sub_services++;
                    if ($commit) {
                        $this->db->insert(db_prefix() . 'sub_services', [
                            'service_id' => $service_id,
                            'name'       => $sub_name,
                        ]);
                    }
                }
                $report .= '    ' . $sub_name . ($exists ? ' [exists]' : ' [new]') . "\n";
            }
        }

        echo $commit ? '<h3>Saved</h3>' : '<h3>Preview only, nothing saved. Add ?commit=1 to save.</h3>';
        echo 'New services: ' . $new_services . '<br>';
        echo 'Services given more departments: ' . $updated_services . '<br>';
        echo 'New sub services: ' . $new_sub_services . '<br>';
        echo '<pre>' . html_escape($report) . '</pre>';
    }

    /**
     * Imports customers from "Customers.xlsx" in the tickets module into the
     * "Local Authority" group. Companies that already exist are ignored.
     * Preview: tickets/script/import_customers
     * Save:    tickets/script/import_customers?commit=1
     */
    public function import_customers()
    {
        if (!is_admin()) {
            show_404();
        }

        $this->db->where('name', 'Local Authority');
        $group = $this->db->get(db_prefix() . 'customers_groups')->row_array();
        if (empty($group)) {
            echo 'Nothing was saved. Create the "Local Authority" customer group first.';

            return;
        }

        require module_dir_path(TICKETS_MODULE_NAME) . 'vendor/autoload.php';

        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
        $reader->setReadDataOnly(true);
        $rows = $reader->load(module_dir_path(TICKETS_MODULE_NAME) . 'Customers.xlsx')
            ->getActiveSheet()
            ->toArray();
        $rows = array_slice($rows, 2); // title row and header row

        // Company names are compared ignoring case and repeated spaces
        $clean = function ($value) {
            return trim(preg_replace('/\s+/u', ' ', (string) $value));
        };
        $key = function ($value) use ($clean) {
            return mb_strtolower($clean(html_entity_decode((string) $value, ENT_QUOTES, 'UTF-8')));
        };

        $known = [];
        foreach ($this->db->select('company')->get(db_prefix() . 'clients')->result_array() as $client) {
            $known[$key($client['company'])] = true;
        }

        $this->load->model('clients_model');

        $commit  = $this->input->get('commit') === '1';
        $created = 0;
        $ignored = 0;
        $report  = '';

        foreach ($rows as $row) {
            $row     = array_map($clean, array_pad($row, 8, ''));
            $company = $row[1];
            if ($company === '') {
                continue;
            }

            // Also covers a company that is repeated within the file
            if (isset($known[$key($company)])) {
                $ignored++;
                $report .= '[ignored] ' . $company . "\n";

                continue;
            }

            if ($commit) {
                $client_id = $this->clients_model->add([
                    'company'   => $company,
                    'active'    => strtolower($row[6]) === 'yes' ? 1 : 0,
                    'groups_in' => [$group['id']],
                ]);
                if (!$client_id) {
                    $report .= '[failed] ' . $company . "\n";

                    continue;
                }
            }

            $known[$key($company)] = true;
            $created++;
            $report .= '[new] ' . $company . "\n";
        }

        echo $commit ? '<h3>Saved</h3>' : '<h3>Preview only, nothing saved. Add ?commit=1 to save.</h3>';
        echo 'New customers: ' . $created . '<br>';
        echo 'Ignored (already exists): ' . $ignored . '<br>';
        echo '<pre>' . html_escape($report) . '</pre>';
    }

    public function replace_knowledge_bases()
    {
        // Bulk update of article content, so only admins may run it
        if (!is_admin()) {
            show_404();
        }

        $old_url = $this->db->escape('https://nucleus-ems.com/');
        $new_url = $this->db->escape('https://indigo.nucleus-ems.com/');

        $this->db->set('description', 'REPLACE(description, ' . $old_url . ', ' . $new_url . ')', false);
        $this->db->where('INSTR(description, ' . $old_url . ') >', 0, false);
        $this->db->update(db_prefix() . 'knowledge_base');

        echo $this->db->affected_rows() . ' knowledge base article(s) updated.';
    }
}
