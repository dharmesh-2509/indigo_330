<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>

<?php

$aColumns = [
    db_prefix() . 'notes.id as id',
    db_prefix() . 'notes.rel_id as rel_id',
    db_prefix() . 'notes.description as description',
    db_prefix() . 'notes.addedfrom as addedfrom',
    db_prefix() . 'notes.dateadded as dateadded',
    '1'
];

$row_buttons = 5;

$sIndexColumn   = 'id';

$sTable         = db_prefix() . 'notes';

$join = [
    'LEFT JOIN ' . db_prefix() . 'clients ON ' . db_prefix() . 'clients.userid = ' . db_prefix() . 'notes.rel_id',
    'LEFT JOIN ' . db_prefix() . 'staff ON ' . db_prefix() . 'staff.staffid = ' . db_prefix() . 'notes.addedfrom',
];

$where          = [];

array_push($where, 'AND rel_type = "customer"');

if (is_numeric($this->ci->input->post('client_id'))) {
    array_push($where, 'AND rel_id = ' . $this->ci->input->post('client_id'));
}

if (!has_permission('customers', '', 'view')) {
    array_push($where, 'AND ' . db_prefix() . 'clients.userid IN (SELECT customer_id FROM ' . db_prefix() . 'customer_admins WHERE staff_id=' . get_staff_user_id() . ')');
}

if ($this->ci->input->post('client_id') && count($this->ci->input->post('client_id')) > 0) {
    array_push($where, 'AND rel_id IN (' . implode(',', $this->ci->db->escape_str($this->ci->input->post('client_id'))) . ')');
}

$result = data_tables_init($aColumns, $sIndexColumn, $sTable, $join, $where, [
    'company',
    'firstname',
    'lastname',
]);

$output  = $result['output'];

$rResult = $result['rResult'];

foreach ($rResult as $aRow) {
    $row = [];

    $row[] = $aRow['id'];

    $row[] = '<a href="' . admin_url('clients/client/' . $aRow['rel_id']) . '">' . $aRow['company'] . '</a>';

    $description = '';
    $description .= '<div data-note-description="' . $aRow['id'] . '">' . check_for_links($aRow['description']) . '</div>';
    $description .= '<div data-note-edit-textarea="' . $aRow['id'] . '" class="hide">';
    $description .= '<textarea name="description" class="form-control" rows="4">' . clear_textarea_breaks($aRow['description']) . '</textarea>';
    $description .= '<div class="text-right mtop15">';
    $description .= '<button type="button" class="btn btn-default" onclick="toggle_edit_note(' . $aRow['id'] . ');return false;">' . _l('cancel') . '</button>';
    $description .= ' <button type="button" class="btn btn-primary" onclick="edit_note(' . $aRow['id'] . ');">' . _l('update_note') . '</button>';
    $description .= '</div></div>';

    $row[] = $description;

    $row[] = format_members_by_ids_and_names($aRow['addedfrom'], $aRow['firstname'] . " " . $aRow['lastname']);

    $row[] = $aRow['dateadded'];

    $buttons = '';
    if (has_permission('notes', '', 'edit')) {
        $buttons .= '<a href="#" class="_edit" style="color: rgb(100 116 139/var(--tw-text-opacity));" onclick="toggle_edit_note(' . $aRow['id'] . ');return false;"><i class="fa-regular fa-pen-to-square fa-lg"></i></a>';
    }
    if (has_permission('notes', '', 'delete')) {
        $buttons .= ' <a href="' . admin_url('misc/delete_note/' . $aRow['id']) . '" class="_delete" style="color: rgb(100 116 139/var(--tw-text-opacity));margin-left: 5px;"><i class="fa-regular fa-trash-can fa-lg"></i></a>';
    }
    $row[] = $buttons;

    $output['aaData'][] = $row;
}
?>