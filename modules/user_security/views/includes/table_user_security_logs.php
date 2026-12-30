<?php defined('BASEPATH') or exit('No direct script access allowed');

$logsTable     = db_prefix() . 'user_security_logs';
$staffTable    = db_prefix() . 'staff';
$contactsTable = db_prefix() . 'contacts';

$aColumns = [
    $logsTable . '.date as log_date',
    $logsTable . '.action as log_action',
    'COALESCE(CONCAT(' . $staffTable . '.firstname, " ", ' . $staffTable . '.lastname), CONCAT(' . $contactsTable . '.firstname, " ", ' . $contactsTable . '.lastname)) as account_name',
    $logsTable . '.email as log_email',
    $logsTable . '.description as log_description',
    $logsTable . '.ip_address as log_ip',
    'COALESCE(' . $staffTable . '.last_login, ' . $contactsTable . '.last_login) as last_login_date',
];

$join = [
    'LEFT JOIN ' . $staffTable . ' ON ' . $staffTable . '.staffid = ' . $logsTable . '.staffid',
    'LEFT JOIN ' . $contactsTable . ' ON ' . $contactsTable . '.id = ' . $logsTable . '.contactid',
];

$where = [];

$sIndexColumn = 'id';

$sTable = $logsTable;

// Several events can share the same second (e.g. "Failed Login" + "Staff Locked"),
// so sort the Date column by the auto-increment id to keep the real insert order.
hooks()->add_filter('datatables_query_order_column', function ($column, $table) use ($logsTable) {
    if ($table === $logsTable && $column === $logsTable . '.date') {
        return $logsTable . '.id';
    }

    return $column;
}, 10, 2);

$result = data_tables_init($aColumns, $sIndexColumn, $sTable, $join, $where, [
    $logsTable . '.id as id',
    $logsTable . '.staffid as staffid',
    $logsTable . '.contactid as contactid',
    $contactsTable . '.userid as client_id',
    $logsTable . '.user_agent as user_agent',
]);

$output  = $result['output'];
$rResult = $result['rResult'];

foreach ($rResult as $aRow) {
    $row = [];

    // Date
    $row[] = '<span data-toggle="tooltip" data-title="' . html_escape(_dt($aRow['log_date'])) . '">' . html_escape(time_ago($aRow['log_date'])) . '</span>';

    // Action
    $actionKey   = 'user_security_log_action_' . $aRow['log_action'];
    $actionLabel = _l($actionKey);
    if ($actionLabel === $actionKey) {
        $actionLabel = ucwords(str_replace('_', ' ', $aRow['log_action']));
    }
    $action = $aRow['log_action'];
    if (strpos($action, 'reactivated') !== false || strpos($action, '2fa_enabled') !== false) {
        $actionClass = 'label-success';
    } elseif (strpos($action, '2fa_disabled') !== false) {
        $actionClass = 'label-info';
    } elseif (strpos($action, 'failed_login') !== false || strpos($action, 'inactive_login') !== false) {
        $actionClass = 'label-warning';
    } elseif (strpos($action, 'non_existing_login') !== false) {
        $actionClass = 'label-default';
    } else {
        $actionClass = 'label-danger';
    }
    $row[]       = '<span class="label ' . $actionClass . '">' . html_escape($actionLabel) . '</span>';

    // Account (staff / contact) with type
    if (!empty($aRow['staffid'])) {
        $name  = $aRow['account_name'] ?: '#' . $aRow['staffid'];
        $row[] = '<a href="' . admin_url('staff/member/' . $aRow['staffid']) . '">' . html_escape($name) . '</a>'
            . '<br /><small class="text-muted">' . _l('staff') . '</small>';
    } elseif (!empty($aRow['contactid'])) {
        $name = $aRow['account_name'] ?: '#' . $aRow['contactid'];
        $link = !empty($aRow['client_id'])
            ? '<a href="' . admin_url('clients/client/' . $aRow['client_id'] . '?group=contacts&contactid=' . $aRow['contactid']) . '">' . html_escape($name) . '</a>'
            : html_escape($name);
        $row[] = $link . '<br /><small class="text-muted">' . _l('contact') . '</small>';
    } elseif (strpos($action, 'non_existing_login') !== false) {
        $row[] = '<span class="text-muted">' . _l('user_security_log_unknown_user') . '</span>'
            . '<br /><small class="text-muted">' . (strpos($action, 'staff_') === 0 ? _l('staff') : _l('contact')) . '</small>';
    } else {
        $row[] = '-';
    }

    // Email
    $row[] = $aRow['log_email'] ? html_escape($aRow['log_email']) : '-';

    // Description
    $row[] = html_escape($aRow['log_description']);

    // IP Address (user agent on hover)
    if ($aRow['log_ip']) {
        $row[] = '<span data-toggle="tooltip" data-title="' . html_escape($aRow['user_agent']) . '">' . html_escape($aRow['log_ip']) . '</span>';
    } else {
        $row[] = '<span class="text-muted">' . _l('user_security_log_system') . '</span>';
    }

    // Last Login (staff or contact)
    if (!empty($aRow['last_login_date'])) {
        $row[] = '<span data-toggle="tooltip" data-title="' . html_escape(time_ago($aRow['last_login_date'])) . '">' . html_escape(_dt($aRow['last_login_date'])) . '</span>';
    } else {
        $row[] = '<span class="text-muted">-</span>';
    }

    $output['aaData'][] = $row;
}
