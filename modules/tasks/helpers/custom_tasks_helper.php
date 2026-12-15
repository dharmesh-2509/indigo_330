<?php defined('BASEPATH') or exit('No direct script access allowed');

function get_iso_category_name($id)
{
    $CI = &get_instance();
    $CI->db->select('iso_category');
    $CI->db->where('id', $id);
    $task = $CI->db->get(db_prefix() . 'iso_category')->row();
    if ($task) {
        return $task->iso_category;
    }

    return '--';
}

function get_iso_classification_name($id)
{
    $CI = &get_instance();
    $CI->db->select('iso_classification');
    $CI->db->where('id', $id);
    $task = $CI->db->get(db_prefix() . 'iso_classification')->row();
    if ($task) {
        return $task->iso_classification;
    }

    return '--';
}

function filter_string_for_task_report($data)
{
    $string = '';

    $CI = &get_instance();

    if ($data['assigned'] != '') {
        $CI->db->where('staffid', $data['assigned']);
        $Assigned = $CI->db->get(db_prefix() . 'staff')->row();

        $string .= '<b>Assigned</b> = ';

        if (!empty($Assigned)) {
            $string .= $Assigned->firstname . ' ' . $Assigned->lastname;
        }

        $string .= '<br/>';
    }

    if ($data['status'] != '') {
        $string .= '<b>Status</b> = ';

        $string .= format_task_status($data['status'], true, true);

        $string .= '<br/>';
    }

    if (isset($data['iso_category']) && $data['iso_category'] != '') {
        $string .= '<b>ISO Categories</b> = ';

        $CI->db->where('id', $data['iso_category']);

        $iso_Cate = $CI->db->get(db_prefix() . 'iso_category')->row();

        if (!empty($iso_Cate)) {
            $string .= $iso_Cate->iso_category;
        }

        $string .= '<br/>';
    }

    if (isset($data['iso_classification']) && $data['iso_classification'] != '') {

        $string .= '<b>ISO Classification</b> = ';

        $CI->db->where('id', $data['iso_classification']);

        $iso_Cate = $CI->db->get(db_prefix() . 'iso_classification')->row();

        if (!empty($iso_Cate)) {
            $string .= $iso_Cate->iso_classification;
        }

        $string .= '<br/>';
    }

    if ($data['start_date'] != '') {

        $string .= '<b>Start date</b> = ';

        $string .= _d($data['start_date']);

        $string .= '<br/>';
    }

    if ($data['end_date'] != '') {

        $string .= '<b>End date</b> = ';

        $string .= _d($data['end_date']);
    }
    return $string;
}

function get_export_task_table_fields()
{
    $data = array();

    $data['export_task_report'] = array(
        array('title' => '#', 'field' => db_prefix() . 'tasks.id as id'),
        array('title' => 'ISO Classification', 'field' => db_prefix() . 'iso_classification.iso_classification as iso_classification'),
        array('title' => 'ISO Category', 'field' => db_prefix() . 'iso_category.iso_category as iso_category'),
        array('title' => 'Date Raised', 'field' => 'dateadded'),
        array('title' => 'Event Details', 'field' => db_prefix() . 'tasks.name as task_name'),
        array('title' => 'Company', 'field' => db_prefix() . 'clients.company as company_name'),
        array('title' => 'Root Cause', 'field' => get_sql_select_task_last_root_cause()),
        array('title' => 'Corrective Action', 'field' => get_sql_select_task_last_corrective_action()),
        array('title' => 'Preventive Action', 'field' => get_sql_select_task_last_preventive_action()),
        array('title' => 'Repsonsibility', 'field' => get_sql_select_task_asignees_full_names() . ' as assignees'),
        array('title' => 'Date Closed', 'field' => 'datefinished'),
        array('title' => 'Verified Effective?', 'field' => "IF(verified = 1,'Yes',IF(verified = 2,'No','')) as verified"),
        array('title' => 'Further Action Required?', 'field' => get_sql_select_task_total_checklist_items()),
    );

    return $data;
}

function get_sql_select_task_last_root_cause()
{
    return '(SELECT content FROM ' . db_prefix() . 'task_root_cause WHERE taskid=' . db_prefix() . 'tasks.id order by id limit 1) as last_root_cause';
}

function get_sql_select_task_last_corrective_action()
{
    return '(SELECT content FROM ' . db_prefix() . 'task_corrective WHERE taskid=' . db_prefix() . 'tasks.id order by id limit 1) as latest_corrective_action';
}

function get_sql_select_task_last_preventive_action()
{
    return '(SELECT content FROM ' . db_prefix() . 'task_preventive WHERE taskid=' . db_prefix() . 'tasks.id order by id limit 1) as latest_preventive_action';
}

function get_data_init($aColumns, $sIndexColumn, $sTable, $join = [], $where = [], $additionalSelect = [], $sGroupBy = '', $searchAs = [])
{
    $CI          = &get_instance();

    $__post      = $CI->input->post();
    $havingCount = '';

    /*
     * Paging
     */
    $sLimit = '';

    $_aColumns = [];

    foreach ($aColumns as $column) {
        // if found only one dot
        if (substr_count($column, '.') == 1 && strpos($column, ' as ') === false) {
            $_column = explode('.', $column);
            if (isset($_column[1])) {
                if (startsWith($_column[0], db_prefix())) {
                    $_prefix = prefixed_table_fields_wildcard($_column[0], $_column[0], $_column[1]);
                    array_push($_aColumns, $_prefix);
                } else {
                    array_push($_aColumns, $column);
                }
            } else {
                array_push($_aColumns, $_column[0]);
            }
        } else {
            array_push($_aColumns, $column);
        }
    }

    /*
     * Ordering
     */
    $nullColumnsAsLast = get_null_columns_that_should_be_sorted_as_last();

    $sOrder = '';

    $sWhere = '';

    if ((isset($__post['search'])) && $__post['search']['value'] != '') {
        $search_value = $__post['search']['value'];
        $search_value = trim($search_value);

        $sWhere                             = 'WHERE (';

        $sMatchCustomFields                 = [];

        // Not working, do not use it
        $useMatchForCustomFieldsTableSearch = hooks()->apply_filters('use_match_for_custom_fields_table_search', 'false');

        for ($i = 0; $i < count($aColumns); $i++) {
            $columnName = $aColumns[$i];
            if (strpos($columnName, ' as ') !== false) {
                $columnName = strbefore($columnName, ' as');
            }

            if (stripos($columnName, 'AVG(') !== false || stripos($columnName, 'SUM(') !== false || stripos($columnName, 'COUNT(') !== false || stripos($columnName, 'SELECT Sold_premiums') !== false) {
            } else {
                if (($__post['columns'][$i]) && $__post['columns'][$i]['searchable'] == 'true') {
                    if (isset($searchAs[$i])) {
                        $columnName = $searchAs[$i];
                    }

                    // Custom fields values are FULLTEXT and should be searched with MATCH
                    // Not working ATM
                    if ($useMatchForCustomFieldsTableSearch === 'true' && startsWith($columnName, 'ctable_')) {
                        $sMatchCustomFields[] = $columnName;
                    } else {
                        $sWhere .= 'convert(' . $columnName . ' USING utf8)' . " LIKE '%" . $search_value . "%' OR ";
                    }
                }
            }
        }

        if (count($sMatchCustomFields) > 0) {
            foreach ($sMatchCustomFields as $matchCustomField) {
                $sWhere .= "MATCH ({$matchCustomField}) AGAINST (CONVERT(BINARY('{$search_value}') USING utf8)) OR ";
            }
        }

        if (count($additionalSelect) > 0) {
            foreach ($additionalSelect as $searchAdditionalField) {
                if (strpos($searchAdditionalField, ' as ') !== false) {
                    $searchAdditionalField = strbefore($searchAdditionalField, ' as');
                }

                if (stripos($columnName, 'AVG(') !== false || stripos($columnName, 'SUM(') !== false) {
                } else {
                    // Use index
                    $sWhere .= 'convert(' . $searchAdditionalField . ' USING utf8)' . " LIKE '%" . $search_value . "%' OR ";
                }
            }
        }

        $sWhere = substr_replace($sWhere, '', -3);

        $sWhere .= ')';
    } else {
        // Check for custom filtering
        $searchFound = 0;

        $sWhere      = 'WHERE (';

        if ($searchFound > 0) {
            $sWhere = substr_replace($sWhere, '', -3);
            $sWhere .= ')';
        } else {
            $sWhere = '';
        }
    }

    /*
     * SQL queries
     * Get data to display
     */
    $_additionalSelect = '';
    if (count($additionalSelect) > 0) {
        $_additionalSelect = ',' . implode(',', $additionalSelect);
    }

    $where = implode(' ', $where);
    if ($sWhere == '') {
        $where = trim($where);
        if (startsWith($where, 'AND') || startsWith($where, 'OR')) {
            if (startsWith($where, 'OR')) {
                $where = substr($where, 2);
            } else {
                $where = substr($where, 3);
            }
            $where = 'WHERE ' . $where;
        }
    }

    $join = implode(' ', $join);

    $sQuery = '
    SELECT SQL_CALC_FOUND_ROWS ' . str_replace(' , ', ' ', implode(', ', $_aColumns)) . ' ' . $_additionalSelect . "
    FROM $sTable
    " . $join . "
    $sWhere
    " . $where . "
    $sGroupBy
    $sOrder
    $sLimit
    ";
    
    $rResult = $CI->db->query($sQuery)->result_array();

    $rResult = hooks()->apply_filters('datatables_sql_query_results', $rResult, [
        'table' => $sTable,
        'limit' => $sLimit,
        'order' => $sOrder,
    ]);

    /* Data set length after filtering */
    $sQuery = '
    SELECT FOUND_ROWS()
    ';

    $_query         = $CI->db->query($sQuery)->result_array();

    $iFilteredTotal = $_query[0]['FOUND_ROWS()'];

    if (startsWith($where, 'AND')) {
        $where = 'WHERE ' . substr($where, 3);
    }

    /* Total data set length */
    $sQuery = '
    SELECT COUNT(' . $sTable . '.' . $sIndexColumn . ")
    FROM $sTable " . $join . ' ' . $where;

    $_query = $CI->db->query($sQuery)->result_array();

    $iTotal = $_query[0]['COUNT(' . $sTable . '.' . $sIndexColumn . ')'];
    /*
     * Output
     */
    return $rResult;
}
