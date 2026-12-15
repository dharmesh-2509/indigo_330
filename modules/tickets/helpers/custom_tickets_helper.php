<?php defined('BASEPATH') or exit('No direct script access allowed');

function custom_get_clients_area_tickets_summary($statuses)
{
    foreach ($statuses as $key => $status) {
        $where = ['userid' => get_client_user_id(), 'status' => $status['ticketstatusid']];
        if (!can_logged_in_contact_view_all_tickets()) {
            $where[db_prefix() . 'tickets.contactid'] = get_contact_user_id();
        }
        $statuses[$key]['total_tickets']   = total_rows(db_prefix() . 'tickets', $where);
        $statuses[$key]['translated_name'] = ticket_status_translate($status['ticketstatusid']);
        $statuses[$key]['url']             = site_url('tickets/clients/tickets/' . $status['ticketstatusid']);
    }

    return hooks()->apply_filters('clients_area_tickets_summary', $statuses);
}

function get_client_department_id($client_id)
{
    if (is_numeric($client_id)) {
        $CI = &get_instance();
        $CI->db->where('userid', $client_id);
        $client = $CI->db->get(db_prefix() . 'clients')->row_array();
        if (!empty($client)) {
            return $client['department_id'];
        }
    }

    return 0;
}

function get_sub_service_name_by_id($sub_service)
{
    if (is_numeric($sub_service)) {
        $CI = &get_instance();
        $CI->db->where('id', $sub_service);
        $sub_service = $CI->db->get(db_prefix() . 'sub_services')->row_array();
        if (!empty($sub_service)) {
            return $sub_service['name'];
        }
    }

    return '';
}

function CustomAdminTicketsTableStructure($name = '', $bulk_action = false)
{
    $table = '<table class="table customizable-table number-index-' . ($bulk_action ? '2' : '1') . ' dt-table-loading ' . ($name == '' ? 'tickets-table' : $name) . ' table-tickets" id="tickets" data-last-order-identifier="tickets" data-default-order="' . get_table_last_order('tickets') . '">';
    $table .= '<thead>';
    $table .= '<tr>';

    $table .= '<th class="' . ($bulk_action == true ? '' : 'not_visible') . '">';
    $table .= '<span class="hide"> - </span><div class="checkbox mass_select_all_wrap"><input type="checkbox" id="mass_select_all" data-to-table="tickets"><label></label></div>';
    $table .= '</th>';

    $table .= '<th class="toggleable" id="th-number">' . _l('the_number_sign') . '</th>';
    $table .= '<th class="toggleable" id="th-subject">' . _l('ticket_dt_subject') . '</th>';
    $table .= '<th class="toggleable" id="th-department">' . _l('ticket_dt_department') . '</th>';
    $table .= '<th class="toggleable" id="th-service">' . _l('ticket_dt_service') . '</th>';
    $table .= '<th class="toggleable" id="th-sub_service">' . _l('ticket_dt_sub_service') . '</th>';
    $table .= '<th class="toggleable" id="th-channel">' . _l('ticket_dt_channel') . '</th>';
    $table .= '<th class="toggleable" id="th-submitter">' . _l('ticket_dt_submitter') . '</th>';
    $table .= '<th class="toggleable" id="th-status">' . _l('ticket_dt_status') . '</th>';
    $table .= '<th class="toggleable" id="th-priority">' . _l('ticket_dt_priority') . '</th>';
    $table .= '<th class="toggleable" id="th-last-reply">' . _l('ticket_dt_last_reply') . '</th>';
    $table .= '<th class="toggleable ticket_created_column" id="th-created">' . _l('ticket_date_created') . '</th>';

    $custom_fields = get_table_custom_fields('tickets');

    foreach ($custom_fields as $field) {
        $table .= '<th>' . $field['name'] . '</th>';
    }

    $table .= '</tr>';
    $table .= '</thead>';
    $table .= '<tbody></tbody>';
    $table .= '</table>';

    $table .= '<script id="hidden-columns-table-tickets" type="text/json">';
    $table .= get_staff_meta(get_staff_user_id(), 'hidden-columns-table-tickets');
    $table .= '</script>';

    return $table;
}

function get_department_names_by_ids($ids)
{
    $CI = &get_instance();
    if ($ids != '') {
        $ids = explode(',', $ids);
        if (!empty($ids)) {
            $CI->db->where_in('departmentid', $ids);
            $departments = $CI->db->get(db_prefix() . 'departments')->result_array();
            $names = [];
            if (!empty($departments)) {
                foreach ($departments as $department) {
                    array_push($names, $department['name']);
                }
            }
            if (!empty($names)) {
                return implode(', ', $names);
            }
        }
    }

    return '';
}

function get_channel_name_by_id($channel)
{
    if (is_numeric($channel)) {
        $CI = &get_instance();
        $CI->db->where('id', $channel);
        $channel = $CI->db->get(db_prefix() . 'tickets_channel_type')->row_array();
        if (!empty($channel)) {
            return $channel['name'];
        }
    }

    return '';
}

function get_ticket_activity_log($ticket_id)
{
    $CI = &get_instance();
    $CI->db->select(db_prefix() . 'tickets_activity_log.*');
    $CI->db->where('ticket_id', $ticket_id);
    $CI->db->order_by('id', 'desc');
    $log = $CI->db->get(db_prefix() . 'tickets_activity_log')->result_array();
    return $log;
}

function ticket_activity_log($data)
{
    $CI = &get_instance();
    $CI->db->insert(db_prefix() . 'tickets_activity_log', $data);
    $insert_id = $CI->db->insert_id();
    return $insert_id;
}

function ticket_change_activity_log($data)
{
    $CI = &get_instance();
    if (!empty($data)) {
        if ($data['ticket_id']) {
            $ticket_id = $data['ticket_id'];

            $old_data = $data['original_ticket'];

            $CI->load->model('tickets_model');

            $ticket_data = $CI->tickets_model->get_ticket_by_id($ticket_id);

            $ticket_activity = [];
            $ticket_activity['ticket_id'] = $ticket_id;
            if (get_staff_user_id()) {
                $ticket_activity['staff_id'] = get_staff_user_id();
            } else {
                $ticket_activity['staff_id'] = 0;
            }
            if (get_contact_user_id()) {
                $ticket_activity['contact_id'] = get_contact_user_id();
            } else {
                $ticket_activity['contact_id'] = 0;
            }
            $ticket_activity['status_id'] = $ticket_data->status;
            $ticket_activity['date'] = date('Y-m-d H:i:s');

            if ($old_data->subject != $ticket_data->subject) {
                $ticket_activity['description'] = 'Change Old Subject: ' . $old_data->subject . ' To New Subject: ' . $ticket_data->subject;
                ticket_activity_log($ticket_activity);
            }

            if ($old_data->userid != $ticket_data->userid) {
                $ticket_activity['description'] = 'Change Old Customer: ' . get_company_name($old_data->userid) . ' To New Customer: ' . get_company_name($ticket_data->userid);
                ticket_activity_log($ticket_activity);
            }

            if ($old_data->contactid != $ticket_data->contactid) {
                $ticket_activity['description'] = 'Change Old Contact: ' . get_contact_full_name($old_data->contactid) . ' To New Contact: ' . get_contact_full_name($ticket_data->contactid);
                ticket_activity_log($ticket_activity);
            }

            if ($old_data->department_name != $ticket_data->department_name) {
                $ticket_activity['description'] = 'Change Old Department: ' . $old_data->department_name . ' To New Department: ' . $ticket_data->department_name;
                ticket_activity_log($ticket_activity);
            }

            if ($old_data->service_name != $ticket_data->service_name) {
                $ticket_activity['description'] = 'Change Old Service: ' . $old_data->service_name . ' To New Service: ' . $ticket_data->service_name;
                ticket_activity_log($ticket_activity);
            }

            if ($old_data->sub_service != $ticket_data->sub_service) {
                $ticket_activity['description'] = 'Change Old Sub Service: ' . get_sub_service_name_by_id($old_data->sub_service) . ' To New Sub Service: ' . get_sub_service_name_by_id($ticket_data->sub_service);
                ticket_activity_log($ticket_activity);
            }

            if ($old_data->channel_type_id != $ticket_data->channel_type_id) {
                $ticket_activity['description'] = 'Change Old Channel: ' . get_channel_name_by_id($old_data->channel_type_id) . ' To New Channel: ' . get_channel_name_by_id($ticket_data->channel_type_id);
                ticket_activity_log($ticket_activity);
            }

            if ($old_data->assigned != $ticket_data->assigned) {
                $ticket_activity['description'] = 'Change Old Assigned: ' . get_staff_full_name($old_data->assigned) . ' To New Assigned: ' . get_staff_full_name($ticket_data->assigned);
                ticket_activity_log($ticket_activity);
            }

            if ($old_data->priority != $ticket_data->priority) {
                $ticket_activity['description'] = 'Change Old Priority: ' . ticket_priority_translate($old_data->priority) . ' To New Priority: ' . ticket_priority_translate($ticket_data->priority);
                ticket_activity_log($ticket_activity);
            }

            if ($old_data->reference != $ticket_data->reference) {
                $ticket_activity['description'] = 'Change Old Reference: ' . $old_data->reference . ' To New Reference: ' . $ticket_data->reference;
                ticket_activity_log($ticket_activity);
            }

            if (
                $old_data->landline != $ticket_data->landline ||
                $old_data->mobile != $ticket_data->mobile ||
                $old_data->contact_id != $ticket_data->contact_id ||
                $old_data->passport != $ticket_data->passport ||
                $old_data->alternativecontact_name != $ticket_data->alternativecontact_name ||
                $old_data->alternativecontact_number != $ticket_data->alternativecontact_number ||
                $old_data->booking_date != $ticket_data->booking_date ||
                $old_data->primary_address != $ticket_data->primary_address ||
                $old_data->alternative_address != $ticket_data->alternative_address ||
                $old_data->city != $ticket_data->city ||
                $old_data->province != $ticket_data->province ||
                $old_data->postal_code != $ticket_data->postal_code ||
                $old_data->country != $ticket_data->country
            ) {
                $ticket_activity['description'] = 'Customer Contact Information section records updated.';
                ticket_activity_log($ticket_activity);
            }
        }
    }
}

function get_ticket_department_name($id)
{
    $CI = &get_instance();
    if (is_numeric($id)) {
        $CI->db->where('departmentid', $id);
        $department = $CI->db->get(db_prefix() . 'departments')->row_array();
        if (!empty($department)) {
            return $department['name'];
        }
    }

    return '';
}

function get_service_name($id)
{
    $CI = &get_instance();
    if (is_numeric($id)) {
        $CI->db->where('serviceid', $id);
        $service = $CI->db->get(db_prefix() . 'services')->row_array();
        if (!empty($service)) {
            return $service['name'];
        }
    }

    return '';
}

function get_sub_service_name($id)
{
    $CI = &get_instance();
    if (is_numeric($id)) {
        $CI->db->where('id', $id);
        $sub_service = $CI->db->get(db_prefix() . 'sub_services')->row_array();
        if (!empty($sub_service)) {
            return $sub_service['name'];
        }
    }

    return '';
}

function get_channel_name($id)
{
    $CI = &get_instance();
    if (is_numeric($id)) {
        $CI->db->where('id', $id);
        $sub_service = $CI->db->get(db_prefix() . 'tickets_channel_type')->row_array();
        if (!empty($sub_service)) {
            return $sub_service['name'];
        }
    }

    return '';
}

function get_status_name($id)
{
    $CI = &get_instance();
    if (is_numeric($id)) {
        $CI->db->where('ticketstatusid', $id);
        $sub_service = $CI->db->get(db_prefix() . 'tickets_status')->row_array();
        if (!empty($sub_service)) {
            return $sub_service['name'];
        }
    }

    return '';
}

function get_client_groups_names($client_id)
{
    $CI = &get_instance();
    if (is_numeric($client_id)) {
        $CI->db->select(db_prefix() . 'customers_groups.name as group_name');
        $CI->db->join(db_prefix() . 'customers_groups', db_prefix() . 'customers_groups.id = ' . db_prefix() . 'customer_groups.groupid', 'left');
        $CI->db->where('customer_id', $client_id);
        $client_groups = $CI->db->get(db_prefix() . 'customer_groups')->result_array();
        if (!empty($client_groups)) {
            $group_names = [];
            foreach ($client_groups as $group) {
                $group_names[] = $group['group_name'];
            }
            return $group_names;
        }
    }

    return [];
}

function get_contact_email($contact_id)
{
    $CI = &get_instance();
    if (is_numeric($contact_id)) {
        $CI->db->where('id', $contact_id);
        $contact = $CI->db->get(db_prefix() . 'contacts')->row_array();
        if (!empty($contact)) {
            return $contact['email'];
        }
    }

    return '';
}

function handle_company_logo_attachment($client_id)
{
    if (is_numeric($client_id)) {
        if (isset($_FILES['company_logo']['name']) && $_FILES['company_logo']['name'] != '') {
            $path = COMPANY_LOGO_ATTACHMENTS_FOLDER . $client_id . '/';

            delete_files($path);

            // Get the temp file path
            $tmpFilePath = $_FILES['company_logo']['tmp_name'];
            // Make sure we have a filepath
            if (!empty($tmpFilePath) && $tmpFilePath != '') {
                if (!is_dir($path)) {
                    mkdir($path, 0777, true);
                }
                $filename = unique_filename($path, $_FILES['company_logo']['name']);

                $newFilePath = $path . $filename;
                // Upload the file into the company uploads dir
                if (move_uploaded_file($tmpFilePath, $newFilePath)) {
                    $CI = &get_instance();
                    $CI->db->where('userid', $client_id);
                    $CI->db->update(db_prefix() . 'clients', ['company_logo' => $filename]);
                    if ($CI->db->affected_rows() > 0) {
                        return true;
                    }
                }
            }
        }
    }
}

function get_survey_names_by_ids($ids)
{
    $CI = &get_instance();
    if ($ids != '') {
        $ids = explode(',', $ids);
        if (!empty($ids)) {
            $CI->db->where_in('surveyid', $ids);
            $surveys = $CI->db->get(db_prefix() . 'surveys')->result_array();
            $subjects = [];
            if (!empty($surveys)) {
                foreach ($surveys as $survey) {
                    array_push($subjects, $survey['subject']);
                }
            }
            if (!empty($subjects)) {
                return implode(', ', $subjects);
            }
        }
    }

    return '';
}

function get_survey_name_by_id($id)
{
    $CI = &get_instance();
    if (is_numeric($id)) {
        $CI->db->where_in('surveyid', $id);
        $survey = $CI->db->get(db_prefix() . 'surveys')->row_array();
        if (!empty($survey)) {
            return $survey['subject'];
        }
    }

    return '';
}

function get_department_name_by_id($id)
{
    $CI = &get_instance();
    if (is_numeric($id)) {
        $CI->db->where_in('departmentid', $id);
        $department = $CI->db->get(db_prefix() . 'departments')->row_array();
        if (!empty($department)) {
            return $department['name'];
        }
    }

    return '';
}

function get_survey_answer($questionid, $surveyid, $result_id)
{
    $CI = &get_instance();
    $CI->db->select('answer,resultid');
    $CI->db->from(db_prefix() . 'form_results');
    $CI->db->where('questionid', $questionid);
    $CI->db->where('rel_id', $surveyid);
    $CI->db->where('rel_type', 'survey');
    $CI->db->where('resultsetid', $result_id);

    return $CI->db->get()->row_array();
}

function get_survey_statues()
{
    $data = [
        [
            'value' => 0,
            'name' => _l('pending')
        ],
        [
            'value' => 1,
            'name' => _l('waiting')
        ],
        [
            'value' => 2,
            'name' => _l('completed')
        ],
    ];

    return $data;
}

function get_merged_tickets_by_ticket_id($ticket_id)
{
    $CI = &get_instance();
    if (is_numeric($ticket_id)) {
        $CI->db->where('merged_ticket_id', $ticket_id);
        $tickets = $CI->db->get(db_prefix() . 'tickets')->result_array();
        if (!empty($tickets)) {
            $ticket_ids = array_column($tickets, 'ticketid');
            if (!empty($ticket_ids)) {
                return implode(', ', $ticket_ids);
            }
        }
    }

    return '';
}

function get_csat_score_by_ticket_id($ticket_id)
{
    $CI = &get_instance();
    if (is_numeric($ticket_id)) {
        $CI->db->where('ticket_id', $ticket_id);
        $CI->db->where('survey_id', CSAT_SURVEY_ID);
        $CI->db->where('selected', 1);
        $CI->db->where('survey_status', 2);
        $ticket_survey = $CI->db->get(db_prefix() . 'ticket_surveys')->row_array();
        if (!empty($ticket_survey)) {
            $survey_result_id = $ticket_survey['survey_result_id'];
            if (is_numeric($survey_result_id)) {
                $CI->db->where('rel_id', CSAT_SURVEY_ID);
                $CI->db->where('rel_type', 'survey');
                $CI->db->where('questionid', RECENT_EXPERIENCE_SURVEY_QUESTION_ID);
                $CI->db->where('resultsetid', $survey_result_id);
                $form_result = $CI->db->get(db_prefix() . 'form_results')->row_array();
                if (!empty($form_result)) {
                    $box_description_id = $form_result['boxdescriptionid'];
                    if (is_numeric($box_description_id)) {
                        $CI->db->where('questionboxdescriptionid', $box_description_id);
                        $form_question_box_description = $CI->db->get(db_prefix() . 'form_question_box_description')->row_array();
                        if (!empty($form_question_box_description)) {
                            return $form_question_box_description['description'];
                        }
                    }
                }
            }
        }
    }

    return '';
}

function get_staff_first_reply_date($ticket_id)
{
    if (is_numeric($ticket_id)) {
        $CI = &get_instance();
        $CI->db->where('ticketid', $ticket_id);
        $CI->db->where('admin > 0');
        $CI->db->order_by('id', 'asc');
        $ticket_reply = $CI->db->get(db_prefix() . 'ticket_replies')->row_array();
        if (!empty($ticket_reply)) {
            return $ticket_reply['date'];
        }
    }
}

/**
 * Run a "SELECT ... WHERE col IN (ids)" in chunks so a huge report does not build one giant query.
 * $callback receives the CI db object and the chunk of ids and must return a result_array().
 */
function support_report_chunked_fetch(array $ids, callable $callback, $chunk_size = 1000)
{
    $CI = &get_instance();
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    $out = [];
    foreach (array_chunk($ids, $chunk_size) as $chunk) {
        $rows = $callback($CI->db, $chunk);
        if (!empty($rows)) {
            foreach ($rows as $r) {
                $out[] = $r;
            }
        }
    }

    return $out;
}

/**
 * Builds the spreadsheet data rows (starting at column A) for the support report
 * using a fixed number of bulk queries instead of several queries per ticket.
 */
function build_support_report_rows(array $tickets_data)
{
    $p = db_prefix();

    $ticket_ids = array_column($tickets_data, 'ticket_number');
    $client_ids = array_column($tickets_data, 'client_id');
    $contact_ids = array_column($tickets_data, 'contact_id');
    $staff_ids = array_column($tickets_data, 'assigned');

    // Company names
    $companies = [];
    foreach (support_report_chunked_fetch($client_ids, function ($db, $chunk) use ($p) {
        $db->select($p . 'clients.userid, ' . get_sql_select_client_company());
        $db->where_in($p . 'clients.userid', $chunk);
        return $db->get($p . 'clients')->result_array();
    }) as $r) {
        $companies[$r['userid']] = $r['company'];
    }

    // Client groups
    $groups = [];
    foreach (support_report_chunked_fetch($client_ids, function ($db, $chunk) use ($p) {
        $db->select($p . 'customer_groups.customer_id, ' . $p . 'customers_groups.name as group_name');
        $db->join($p . 'customers_groups', $p . 'customers_groups.id = ' . $p . 'customer_groups.groupid', 'left');
        $db->where_in($p . 'customer_groups.customer_id', $chunk);
        return $db->get($p . 'customer_groups')->result_array();
    }) as $r) {
        $groups[$r['customer_id']][] = $r['group_name'];
    }

    // Contacts
    $contacts = [];
    foreach (support_report_chunked_fetch($contact_ids, function ($db, $chunk) use ($p) {
        $db->select('id, firstname, lastname, email');
        $db->where_in('id', $chunk);
        return $db->get($p . 'contacts')->result_array();
    }) as $r) {
        $contacts[$r['id']] = $r;
    }

    // Assigned staff
    $staff = [];
    foreach (support_report_chunked_fetch($staff_ids, function ($db, $chunk) use ($p) {
        $db->select('staffid, firstname, lastname');
        $db->where_in('staffid', $chunk);
        return $db->get($p . 'staff')->result_array();
    }) as $r) {
        $staff[$r['staffid']] = trim($r['firstname'] . ' ' . $r['lastname']);
    }

    // First staff reply date (earliest reply by an admin)
    $first_reply = [];
    foreach (support_report_chunked_fetch($ticket_ids, function ($db, $chunk) use ($p) {
        $in = implode(',', $chunk);
        return $db->query(
            'SELECT r.ticketid, r.date FROM ' . $p . 'ticket_replies r
             INNER JOIN (SELECT ticketid, MIN(id) AS min_id FROM ' . $p . 'ticket_replies
                         WHERE admin > 0 AND ticketid IN (' . $in . ') GROUP BY ticketid) m
             ON m.min_id = r.id'
        )->result_array();
    }) as $r) {
        $first_reply[$r['ticketid']] = $r['date'];
    }

    // Merged tickets
    $merged = [];
    foreach (support_report_chunked_fetch($ticket_ids, function ($db, $chunk) use ($p) {
        $db->select('ticketid, merged_ticket_id');
        $db->where_in('merged_ticket_id', $chunk);
        return $db->get($p . 'tickets')->result_array();
    }) as $r) {
        $merged[$r['merged_ticket_id']][] = $r['ticketid'];
    }

    // CSAT score: ticket -> survey result -> chosen box -> description
    $survey_result_by_ticket = [];
    foreach (support_report_chunked_fetch($ticket_ids, function ($db, $chunk) use ($p) {
        $db->select('ticket_id, survey_result_id');
        $db->where_in('ticket_id', $chunk);
        $db->where('survey_id', CSAT_SURVEY_ID);
        $db->where('selected', 1);
        $db->where('survey_status', 2);
        return $db->get($p . 'ticket_surveys')->result_array();
    }) as $r) {
        if (!isset($survey_result_by_ticket[$r['ticket_id']])) {
            $survey_result_by_ticket[$r['ticket_id']] = $r['survey_result_id'];
        }
    }

    $box_by_result = [];
    foreach (support_report_chunked_fetch(array_values($survey_result_by_ticket), function ($db, $chunk) use ($p) {
        $db->select('resultsetid, boxdescriptionid');
        $db->where('rel_id', CSAT_SURVEY_ID);
        $db->where('rel_type', 'survey');
        $db->where('questionid', RECENT_EXPERIENCE_SURVEY_QUESTION_ID);
        $db->where_in('resultsetid', $chunk);
        return $db->get($p . 'form_results')->result_array();
    }) as $r) {
        if (!isset($box_by_result[$r['resultsetid']])) {
            $box_by_result[$r['resultsetid']] = $r['boxdescriptionid'];
        }
    }

    $box_descriptions = [];
    foreach (support_report_chunked_fetch(array_values($box_by_result), function ($db, $chunk) use ($p) {
        $db->select('questionboxdescriptionid, description');
        $db->where_in('questionboxdescriptionid', $chunk);
        return $db->get($p . 'form_question_box_description')->result_array();
    }) as $r) {
        $box_descriptions[$r['questionboxdescriptionid']] = $r['description'];
    }

    $rows = [];
    foreach ($tickets_data as $row) {
        $tid = $row['ticket_number'];
        $cid = (int) $row['client_id'];
        $contact_id = (int) $row['contact_id'];

        if ($contact_id > 0) {
            $contact_name = isset($contacts[$contact_id]) ? $contacts[$contact_id]['firstname'] . ' ' . $contacts[$contact_id]['lastname'] : '';
            $contact_email = isset($contacts[$contact_id]) ? $contacts[$contact_id]['email'] : '';
        } else {
            $contact_name = isset($row['name']) ? $row['name'] : '';
            $contact_email = isset($row['email']) ? $row['email'] : '';
        }

        $csat = '';
        if (isset($survey_result_by_ticket[$tid])
            && isset($box_by_result[$survey_result_by_ticket[$tid]])
            && isset($box_descriptions[$box_by_result[$survey_result_by_ticket[$tid]]])) {
            $csat = $box_descriptions[$box_by_result[$survey_result_by_ticket[$tid]]];
        }

        $rows[] = [
            $tid,
            isset($row['department']) ? $row['department'] : '',
            isset($row['unique_reference']) ? $row['unique_reference'] : '',
            ($cid > 0 && isset($companies[$cid])) ? $companies[$cid] : '',
            isset($row['service_name']) ? $row['service_name'] : '',
            isset($row['sub_service_name']) ? $row['sub_service_name'] : '',
            isset($row['subject']) ? $row['subject'] : '',
            isset($row['priority_name']) ? $row['priority_name'] : '',
            isset($row['channel_name']) ? $row['channel_name'] : '',
            isset($row['status_name']) ? $row['status_name'] : '',
            isset($groups[$cid]) ? implode(', ', $groups[$cid]) : '',
            $contact_name,
            $contact_email,
            isset($row['created_date']) ? $row['created_date'] : '',
            isset($first_reply[$tid]) ? $first_reply[$tid] : '',
            isset($row['close_date']) ? $row['close_date'] : '',
            ((int) $row['assigned'] > 0 && isset($staff[$row['assigned']])) ? $staff[$row['assigned']] : '',
            isset($row['message']) ? strip_tags($row['message']) : '',
            isset($merged[$tid]) ? implode(', ', $merged[$tid]) : '',
            $csat,
            isset($row['last_note']) ? strip_tags($row['last_note']) : '',
        ];
    }

    return $rows;
}

function split_name($fullName)
{
    $words = preg_split('/\s+/', trim($fullName));
    $total = count($words);

    $firstCount = ceil($total / 2);

    $firstName = implode(' ', array_slice($words, 0, $firstCount));
    $lastName = implode(' ', array_slice($words, $firstCount));

    return [
        'firstname' => $firstName,
        'lastname' => $lastName
    ];
}
