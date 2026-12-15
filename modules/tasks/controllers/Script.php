<?php defined('BASEPATH') or exit('No direct script access allowed');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class Script extends App_Controller
{
    public function __construct()
    {
        parent::__construct();
    }

    public function iso_report()
    {
        ini_set('max_execution_time', -1);
        ini_set('memory_limit', -1);
        set_time_limit(0);

        require module_dir_path(TASKS_MODULE_NAME) . 'vendor/autoload.php';

        $CI = &get_instance();

        $CI->db->where('status', 0);
        $report_data = $CI->db->get(db_prefix() . 'tasks_report')->result_array();

        if (!empty($report_data)) {
            foreach ($report_data as $key => $report_value) {
                $filter_data = $report_value['filter_data'];

                $filter_array = unserialize($filter_data);

                $data_table_array = get_export_task_table_fields();

                $table_field_list = $data_table_array['export_task_report'];

                $aColumns = [];

                $CI->load->helper('tasks');

                $additionalSelect = [
                    get_sql_select_task_total_finished_checklist_items()
                ];

                foreach ($table_field_list as $key => $value) {
                    if ($value['field'] != '') {
                        array_push($aColumns, $value['field']);
                    } else {
                        array_push($aColumns, '2');
                    }
                }

                $sIndexColumn = 'id';

                $sTable = db_prefix() . 'tasks';

                $join = [
                    'LEFT JOIN ' . db_prefix() . 'iso_category ON ' . db_prefix() . 'iso_category.id = ' . db_prefix() . 'tasks.iso_category',
                    'LEFT JOIN ' . db_prefix() . 'iso_classification ON ' . db_prefix() . 'iso_classification.id = ' . db_prefix() . 'tasks.iso_classification',
                    'LEFT JOIN ' . db_prefix() . 'tickets ON ' . db_prefix() . 'tickets.ticketid = ' . db_prefix() . 'tasks.rel_id AND ' . db_prefix() . 'tasks.rel_type = "ticket"',
                    'LEFT JOIN ' . db_prefix() . 'clients ON ' . db_prefix() . 'clients.userid = IF(' . db_prefix() . 'tickets.userid > 0 ,  ' . db_prefix() . 'tickets.userid,-1 ) ',
                ];

                $where = [];

                $filter = [];

                $statusIds = [];

                if (isset($filter_array['view_assigned']) && $filter_array['view_assigned'] != '') {
                    array_push($where, 'AND (' . db_prefix() . 'tasks.id IN (SELECT taskid FROM ' . db_prefix() . 'task_assigned WHERE staffid IN (' . $filter_array['view_assigned'] . ')))');
                }

                if (isset($filter_array['view_status']) && ($filter_array['view_status']) > 0) {
                    array_push($where, 'AND ' . db_prefix() . 'tasks.status IN (' . $filter_array['view_status'] . ')');
                }

                if (isset($filter_array['iso_categories']) && $filter_array['iso_categories'] != "") {
                    array_push($where, 'AND ' . db_prefix() . 'tasks.iso_category IN (' . $filter_array['iso_categories'] . ')');
                } else {
                    array_push($where, 'AND ' . db_prefix() . 'tasks.iso_category > 0');
                }

                if (isset($filter_array['iso_classification']) && $filter_array['iso_classification'] != "") {
                    array_push($where, 'AND ' . db_prefix() . 'tasks.iso_classification IN (' . $filter_array['iso_classification'] . ')');
                }

                if (isset($filter_array['view_start_date']) && $filter_array['view_start_date'] != '') {
                    array_push($where, 'AND DATE(' . db_prefix() . 'tasks.dateadded) >= "' . to_sql_date($filter_array['view_start_date']) . '"');
                }

                if (isset($filter_array['view_end_date']) && $filter_array['view_end_date'] != '') {
                    array_push($where, 'AND DATE(' . db_prefix() . 'tasks.dateadded) <= "' . to_sql_date($filter_array['view_end_date']) . '"');
                }

                $result = get_data_init($aColumns, $sIndexColumn, $sTable, $join, $where, $additionalSelect, 'GROUP BY ' . db_prefix() . 'tasks.id');

                $spreadsheet = new Spreadsheet();

                $spreadsheet->setActiveSheetIndex(0);

                $table_columns = array();

                foreach ($table_field_list as $key => $value) {
                    if ($value['title'] != '') {
                        array_push($table_columns, $value['title']);
                    }
                }

                $column = 1;

                foreach ($table_columns as $field) {
                    $spreadsheet->getActiveSheet()->setCellValue([$column, 1], $field);
                    $column++;
                }

                $spreadsheet->getActiveSheet()->fromArray($table_columns);

                $excel_row = 2;

                foreach ($result as $row) {
                    $columns = array_keys($row);
                    if (count($columns)) {
                        foreach ($columns as $key => $column) {
                            if ($column != "" && $key < count($table_columns)) {
                                if ($column == 'status') {
                                    $CI->load->helper('tasks');

                                    $row[$column] = format_task_status($row[$column], true, true);
                                }

                                if ($column == 'total_checklist_items') {
                                    $row[$column] = $row['total_finished_checklist_items'] . '/' . $row[$column];
                                }
                                
                                $spreadsheet->getActiveSheet()->setCellValue([$key + 1, $excel_row], $row[$column]);
                            }
                        }
                    }
                    $excel_row++;
                }

                $file_path = FCPATH . 'uploads/iso_report/';
                $file_name = rand() . '_iso_report_' . date('Y_m_d_H_i_s') . '.xlsx';
                if (!is_dir($file_path)) {
                    mkdir($file_path, 0777, true);
                }
                $object_writer = new Xlsx($spreadsheet);
                $object_writer->save($file_path . $file_name);

                $this->db->where('id', $report_value['id']);
                $this->db->update(db_prefix() . 'tasks_report', array(
                    'file_name' => $file_name,
                    'file_path' => 'uploads/iso_report/' . $file_name,
                    'status' => 1,
                ));

                /******** For Send Email ********/
                if (strlen(get_option('smtp_host')) > 0 && strlen(get_option('smtp_password')) > 0 && strlen(get_option('smtp_username')) > 0) {
                    $this->load->config('email');
                    $this->email->set_newline("\r\n");
                    $this->email->from(trim(get_option('smtp_email')), '');
                    $this->email->to($report_value['user_email']);
                    $this->email->subject('ISO Report');
                    $message_str = '<strong>Dear User,<br /><br /><br /></strong>';
                    $message_str .= '<p>Your Report is ready <a href="' . base_url() . 'tasks/download/report/' . $report_value['id'] . '">Please Click here</a> to download. </p><br />';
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
