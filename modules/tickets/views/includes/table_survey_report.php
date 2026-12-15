<?php defined('BASEPATH') or exit('No direct script access allowed');

$aColumns = [
    db_prefix() . 'ticket_surveys.id as id',
    db_prefix() . 'surveys.subject as survey_subject',
    db_prefix() . 'tickets.subject as ticket_subject',
    db_prefix() . 'clients.company as company',
    db_prefix() . 'departments.name as department_name',
    db_prefix() . 'ticket_surveys.survey_status as survey_status',
    db_prefix() . 'ticket_surveys.complete_date as complete_date',
    db_prefix() . 'ticket_surveys.created_at as created_at'
];

$sIndexColumn = 'id';

$sTable = db_prefix() . 'ticket_surveys';

$join = [
    'LEFT JOIN ' . db_prefix() . 'surveys ON ' . db_prefix() . 'surveys.surveyid = ' . db_prefix() . 'ticket_surveys.survey_id',
    'LEFT JOIN ' . db_prefix() . 'tickets ON ' . db_prefix() . 'tickets.ticketid = ' . db_prefix() . 'ticket_surveys.ticket_id',
    'LEFT JOIN ' . db_prefix() . 'clients ON ' . db_prefix() . 'clients.userid = ' . db_prefix() . 'tickets.userid',
    'LEFT JOIN ' . db_prefix() . 'departments ON ' . db_prefix() . 'departments.departmentid = ' . db_prefix() . 'tickets.department',
];

$where = [];

if ($this->ci->input->post('survey')) {
    array_push($where, ' AND ' . db_prefix() . 'ticket_surveys.survey_id = ' . $this->ci->input->post('survey'));
}

if ($this->ci->input->post('client')) {
    array_push($where, ' AND ' . db_prefix() . 'tickets.userid = ' . $this->ci->input->post('client'));
}

if ($this->ci->input->post('department')) {
    array_push($where, ' AND ' . db_prefix() . 'tickets.department = ' . $this->ci->input->post('department'));
}

if ($this->ci->input->post('survey_status') != '') {
    array_push($where, ' AND ' . db_prefix() . 'ticket_surveys.survey_status = ' . $this->ci->input->post('survey_status'));
}

$filter = [];

$result = data_tables_init($aColumns, $sIndexColumn, $sTable, $join, $where, [
    db_prefix() . 'tickets.userid as userid',
    db_prefix() . 'tickets.ticketid as ticketid',
    db_prefix() . 'ticket_surveys.survey_result_id as survey_result_id',
]);

$output  = $result['output'];

$rResult = $result['rResult'];

foreach ($rResult as $aRow) {
    $row = [];

    $row[] = $aRow['id'];

    if ($aRow['survey_result_id'] > 0) {
        $row[] = '<a href="' . admin_url('tickets/view_survey_result/' . $aRow['id']) . '">' . $aRow['survey_subject'] . '</a>';
    } else {
        $row[] = $aRow['survey_subject'];
    }

    $row[] = '<a href="' . admin_url('tickets/ticket/' . $aRow['ticketid']) . '">' . '#' . $aRow['ticketid'] . ' - ' . $aRow['ticket_subject'] . '</a>';

    $row[] = '<a href="' . admin_url('clients/client/' . $aRow['userid']) . '">' . $aRow['company'] . '</a>';

    $row[] = $aRow['department_name'];

    if ($aRow['survey_status'] == 0) {
        $row[] = '<span class="label" style="border:1px solid ' . adjust_hex_brightness('#dc3545', 0.4) . '; color: #dc3545;background: ' . adjust_hex_brightness('#dc3545', 0.04) . ';">' . _l('pending') . '</span>';
    } elseif ($aRow['survey_status'] == 1) {
        $row[] = '<span class="label" style="border:1px solid ' . adjust_hex_brightness('#e0a800', 0.4) . '; color: #e0a800;background: ' . adjust_hex_brightness('#e0a800', 0.04) . ';">' . _l('waiting') . '</span>';
    } elseif ($aRow['survey_status'] == 2) {
        $row[] = '<span class="label" style="border:1px solid ' . adjust_hex_brightness('#218838', 0.4) . '; color: #218838;background: ' . adjust_hex_brightness('#218838', 0.04) . ';">' . _l('completed') . '</span>';
    }

    $row[] = $aRow['complete_date'];

    $row[] = $aRow['created_at'];

    $output['aaData'][] = $row;
}
