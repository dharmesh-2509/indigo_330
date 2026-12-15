<?php defined('BASEPATH') or exit('No direct script access allowed');

$aColumns = [
    db_prefix() . 'services.name as service_name',
    db_prefix() . 'clients.company as company',
    'tbltickets.date as created_data',
    'tbltickets.ticketid as ticketid',
    'tbltickets.name as name',
    'tbltickets.primary_address as primary_address',
    'tbltickets.landline as landline',
    'tbltickets.mobile as mobile',
    'tbltickets.province as province',
    'tbltickets.message as message',
    db_prefix() . 'sub_services.name as sub_service_name',
    'tbltickets.subject as subject',
];

$sIndexColumn = 'ticketid';

$sTable       = db_prefix() . 'tickets';

$join = [
    'LEFT JOIN ' . db_prefix() . 'clients ON ' . db_prefix() . 'clients.userid = ' . db_prefix() . 'tickets.userid ',
    'LEFT JOIN ' . db_prefix() . 'services ON ' . db_prefix() . 'services.serviceid = ' . db_prefix() . 'tickets.service',
    'LEFT JOIN ' . db_prefix() . 'sub_services ON ' . db_prefix() . 'sub_services.id = ' . db_prefix() . 'tickets.sub_service',
];

$where  = [];
if ($this->ci->input->post('client_id')) {
    array_push($where, 'AND ' . db_prefix() . 'tickets.userid = ' . $this->ci->input->post('client_id')  . '');
}

if ($this->ci->input->post('custome_date')) {
    array_push($where, 'AND ' . db_prefix() . 'tickets.date BETWEEN "' . to_sql_date($this->ci->input->post('start_date')) . ' 00:00:00" AND "' . to_sql_date($this->ci->input->post('end_date')) . ' 23:59:59"');
} elseif ($this->ci->input->post('ytd')) {
    array_push($where, 'AND YEAR(' . db_prefix() . 'tickets.date) = YEAR(CURRENT_DATE())');
} elseif ($this->ci->input->post('this_month')) {
    array_push($where, 'AND (MONTH(' . db_prefix() . 'tickets.date) = MONTH(CURRENT_DATE()) AND YEAR(' . db_prefix() . 'tickets.date) = YEAR(CURRENT_DATE()))');
} elseif ($this->ci->input->post('this_week')) {
    array_push($where, 'AND YEARWEEK(' . db_prefix() . 'tickets.date,1) = YEARWEEK(CURRENT_DATE(),1)');
} elseif ($this->ci->input->post('today')) {
    array_push($where, 'AND DATE(' . db_prefix() . 'tickets.date) = CURRENT_DATE()');
}

$result = data_tables_init($aColumns, $sIndexColumn, $sTable, $join, $where, []);

$output  = $result['output'];

$rResult = $result['rResult'];

foreach ($rResult as $aRow) {
    $row = [];

    $row[] = $aRow['service_name'];

    $row[] = $aRow['company'];

    $row[] = $aRow['created_data'];

    $row[] = $aRow['ticketid'];

    $row[] = $aRow['name'];

    $row[] = $aRow['primary_address'];

    $row[] = $aRow['landline'];

    $row[] = $aRow['mobile'];

    $row[] = $aRow['province'];

    $row[] = $aRow['message'];

    $row[] = $aRow['sub_service_name'];

    $row[] = $aRow['subject'];

    $output['aaData'][] = $row;
}