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

$sTable         = db_prefix() . 'tasks_report';

$join           = [];

$where          = [];

$filter         = [];

$result = data_tables_init($aColumns, $sIndexColumn, $sTable, $join, $where, ['file_name']);

$output  = $result['output'];

$rResult = $result['rResult'];

foreach ($rResult as $aRow) {
    $row = [];

    $row[] = '<div class="checkbox"><input type="checkbox" name="iso_report_selected" value="' . $aRow['id'] . '"><label></label></div>';

    $row[] = $aRow['id'];

    $row[] = $aRow['user_email'];

    if ($aRow['filter_data']) {
        $filter_string = filter_string_for_task_report(unserialize($aRow['filter_data']));
        $row[] = $filter_string;
    } else {
        $row[] = '';
    }

    if ($aRow['status'] == 0) {
        $row[] = '<span class="label inline-block text-danger"><b>' . _l('pending_status') . '</b></span>';
    } else {
        $row[] = '<span class="label inline-block text-success"><b>' . _l('complete_status') . '</b></span>';
    }

    if ($aRow['status'] == 0) {
        $row[] = "<button class='btn btn-danger'>" . _l('pending') . "</button>";
    } else {
        $row[] = "<a class='btn btn-primary' href='" . base_url('tasks/download/report/' . $aRow['id']) . "' style='color: white;'>" . _l('download') . "</a>";
    }

    $output['aaData'][] = $row;
}
