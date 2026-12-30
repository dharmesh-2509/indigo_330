<?php defined('BASEPATH') or exit('No direct script access allowed');

// services.department_id is a comma separated list, so collect every matching department
$departmentNames = '(SELECT GROUP_CONCAT(' . db_prefix() . 'departments.name ORDER BY ' . db_prefix() . 'departments.departmentid SEPARATOR ", ")'
    . ' FROM ' . db_prefix() . 'departments'
    . ' WHERE FIND_IN_SET(' . db_prefix() . 'departments.departmentid, ' . db_prefix() . 'services.department_id))';

$aColumns = [
    db_prefix() . 'sub_services.id as id',
    db_prefix() . 'sub_services.name as sub_service_name',
    db_prefix() . 'services.name as service_name',
    $departmentNames . ' as department_name',
];

$sIndexColumn = 'id';

$sTable = db_prefix() . 'sub_services';

$join = [
    'LEFT JOIN ' . db_prefix() . 'services ON ' . db_prefix() . 'services.serviceid = ' . db_prefix() . 'sub_services.service_id',
];

$where = [];

$result = data_tables_init($aColumns, $sIndexColumn, $sTable, $join, $where, []);

$output  = $result['output'];

$rResult = $result['rResult'];

foreach ($rResult as $aRow) {
    $row = [];

    $row[] = $aRow['id'];

    $row[] = '<a href="javascript:void(0)" onclick="edit_service(' . $aRow['id'] . '); return false;">' . $aRow['sub_service_name'] . '</a>';

    $row[] = $aRow['service_name'];

    $row[] = $aRow['department_name'];

    $options = '<a href="#" onclick="edit_service(' . $aRow['id'] . '); return false;" class="tw-text-neutral-500 hover:tw-text-neutral-700 focus:tw-text-neutral-700 tw-mr-2">
    <i class="fa-regular fa-pen-to-square fa-lg"></i>
    </a>';

    $options .= '<a href="' . admin_url('tickets/delete_sub_service/' . $aRow['id']) . '" class="tw-text-neutral-500 hover:tw-text-neutral-700 focus:tw-text-neutral-700 _delete">
    <i class="fa-regular fa-trash-can fa-lg"></i>
    </a>';

    $row[] = $options;

    $output['aaData'][] = $row;
}
