<?php defined('BASEPATH') or exit('No direct script access allowed');

$aColumns = [
    '1',
    'id',
    'user_email',
    'filter_data',
    'status',
    '1',
];

$sIndexColumn   = 'id';

$sTable         = db_prefix() . 'tickets_report';

$join           = [];

$where          = [];

$filter         = [];

$result = data_tables_init($aColumns, $sIndexColumn, $sTable, $join, $where, ['file_name']);

$output  = $result['output'];

$rResult = $result['rResult'];

foreach ($rResult as $aRow) {
    $row = [];

    $row[] = '<div class="checkbox"><input type="checkbox" name="support_report_selected" value="' . $aRow['id'] . '"><label></label></div>';

    $row[] = $aRow['id'];

    $row[] = $aRow['user_email'];

    if ($aRow['filter_data']) {
        $filter_data_string = '';
        $aRow['filter_data'] = unserialize($aRow['filter_data']);
        if (!empty($aRow['filter_data'])) {
            $departments = $aRow['filter_data']['department'];
            $department_string = '<b>Deaprtment:</b> ';
            if (!empty($departments)) {
                foreach ($departments as $department) {
                    $department = get_ticket_department_name($department);
                    $department_string .= $department . ', ';
                }
            }
            $filter_data_string .= $department_string . '<br>';

            $services = $aRow['filter_data']['service'];
            $service_string = '<b>Service:</b> ';
            if (!empty($services)) {
                foreach ($services as $service) {
                    $service = get_service_name($service);
                    $service_string .= $service . ', ';
                }
            }
            $filter_data_string .= $service_string . '<br>';

            $sub_services = $aRow['filter_data']['sub_service'];
            $sub_service_string = '<b>Sub Service:</b> ';
            if (!empty($sub_services)) {
                foreach ($sub_services as $sub_service) {
                    $sub_service = get_sub_service_name($sub_service);
                    $sub_service_string .= $sub_service . ', ';
                }
            }
            $filter_data_string .= $sub_service_string . '<br>';

            $channels = $aRow['filter_data']['channel'];
            $channel_string = '<b>Channel:</b> ';
            if (!empty($channels)) {
                foreach ($channels as $channel) {
                    $channel = get_channel_name($channel);
                    $channel_string .= $channel . ', ';
                }
            }
            $filter_data_string .= $channel_string . '<br>';

            $statuses = $aRow['filter_data']['status'];
            $status_string = '<b>Status:</b> ';
            if (!empty($statuses)) {
                foreach ($statuses as $status) {
                    $status = get_status_name($status);
                    $status_string .= $status . ', ';
                }
            }
            $filter_data_string .= $status_string . '<br>';

            $start_date = $aRow['filter_data']['start_date'];
            $start_date_string = '<b>Start Date:</b> ';
            if (!empty($start_date)) {
                $start_date_string = '<b>Start Date:</b> ' . $start_date;
            }
            $filter_data_string .= $start_date_string . '<br>';

            $end_date = $aRow['filter_data']['end_date'];
            $end_date_string = '<b>End Date:</b> ';
            if (!empty($end_date)) {
                $end_date_string = '<b>End Date:</b> ' . $end_date;
            }
            $filter_data_string .= $end_date_string;
        }
        $row[] = $filter_data_string;
    } else {
        $row[] = '';
    }

    if ($aRow['status'] == 0) {
        $row[] = '<span class="label inline-block text-danger"><b>' . _l('pending_status') . '</b></span>';
    } else {
        $row[] = '<span class="label inline-block text-success"><b>' . _l('complete_status') . '</b></span>';
    }

    if ($aRow['status'] == 0) {
        $row[] = "<a class='btn btn-danger' href='". admin_url('tickets/support_report/' . $aRow['id']) ."' style='color: white;'>" . _l('pending') . "</a>";
    } else {
        $row[] = "<a class='btn btn-primary' href='" . base_url('tickets/download/report/' . $aRow['id']) . "' style='color: white;'>" . _l('download') . "</a>";
    }

    $output['aaData'][] = $row;
}
