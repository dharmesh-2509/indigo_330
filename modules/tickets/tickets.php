<?php defined('BASEPATH') or exit('No direct script access allowed');

/*
  Module Name: EMS Tickets 3.2.x
  Description: Default module for EMS Tickets 3.2.x
  Version: 2.3.0
  Requires at least: 2.3.*
  Author: 119Next
  Author URI: https://119next.com
 */

/**
 * EMS Tickets 3.2.x Module
 */
define('TICKETS_MODULE_NAME', 'tickets');

if (!defined('TICKET_OPEN_STATUS_ID')) {
    define('TICKET_OPEN_STATUS_ID', 1);
}

if (!defined('TICKET_CLOSED_STATUS_ID')) {
    define('TICKET_CLOSED_STATUS_ID', 5);
}

if (!defined('CHANNEL_PORTAL_ID')) {
    define('CHANNEL_PORTAL_ID', 10);
}

define('COMPANY_LOGO_ATTACHMENTS_FOLDER', FCPATH . 'uploads/company_logos/');

define('CSAT_SURVEY_ID', 1);

define('RECENT_EXPERIENCE_SURVEY_QUESTION_ID', 3);

if (!defined('EMAIL_PORTAL_ID')) {
    define('EMAIL_PORTAL_ID', 2);
}

// Register language files, must be registered if the module is using languages
register_language_files(TICKETS_MODULE_NAME, [TICKETS_MODULE_NAME]);

// Register activation module hook
register_activation_hook(TICKETS_MODULE_NAME, 'tickets_module_activation_hook');

// Register deactivation module hook
register_deactivation_hook(TICKETS_MODULE_NAME, 'tickets_module_deactivation_hook');

// Register uninstall module hook
register_uninstall_hook(TICKETS_MODULE_NAME, 'tickets_module_uninstall_hook');

// Register merge fields
register_merge_fields(TICKETS_MODULE_NAME . '/merge_fields/ticket_survey_merge_fields');

hooks()->add_action('admin_init', 'tickets_module_init_menu_items');

hooks()->add_action('after_customer_profile_company_phone', 'add_customer_fields_after_customer_profile_company_phone');

hooks()->add_action('clients_init', 'change_default_tickets_theme_menu', 50);

hooks()->add_action('after_contact_login', 'add_tickets_url_after_contact_login');

hooks()->add_action('ticket_created', 'tickets_module_ticket_created');

hooks()->add_action('ticket_settings_updated', 'tickets_module_ticket_settings_updated');

hooks()->add_action('after_ticket_status_changed', 'tickets_module_after_ticket_status_changed');

hooks()->add_action('custom_new_ticket_admin_page_loaded', 'tickets_module_ticket_message_save_as_predefined_reply_javascript');

hooks()->add_action('custom_ticket_admin_single_page_loaded', 'tickets_module_ticket_message_save_as_predefined_reply_javascript');

hooks()->add_action('after_client_created', 'change_data_after_client_created');

hooks()->add_action('client_updated', 'change_data_after_client_updated');

hooks()->add_action('before_client_deleted', 'delete_data_before_client_deleted');

hooks()->add_action('after_ticket_deleted', 'delete_data_after_ticket_deleted');

hooks()->add_action('after_ticket_status_changed', 'change_data_after_ticket_status_changed');

hooks()->add_action('after_email_templates', 'add_ticket_survey_email_templates');

hooks()->add_filter('other_merge_fields_available_for', 'other_merge_fields_available_for_ticket_survey');

hooks()->add_filter('app_customers_footer', 'tickets_module_app_customers_footer');

hooks()->add_filter('piped_ticket_data', 'tickets_module_mark_imap_piping');

hooks()->add_filter('before_ticket_created', 'tickets_module_set_imap_channel_type');

$CI = &get_instance();
$CI->load->helper(TICKETS_MODULE_NAME . '/custom_tickets');

function tickets_module_activation_hook()
{
    require_once __DIR__ . '/install.php';
}

function tickets_module_deactivation_hook()
{
    require_once(__DIR__ . '/uninstall.php');
}

function tickets_module_uninstall_hook()
{
    require_once(__DIR__ . '/uninstall.php');
}

/**
 * Init tickets module menu items in setup in admin_init hook.
 *
 * @return null
 */
function tickets_module_init_menu_items()
{
    $CI = &get_instance();

    $CI->app_menu->add_setup_children_item('support', [
        'slug'     => 'tickets-sub-services',
        'name'     => _l('acs_ticket_sub_services_submenu'),
        'href'     => admin_url('tickets/sub_services'),
        'position' => 25,
        'badge'    => [],
    ]);

    if (staff_can('view', 'services')) {
        $CI->app_menu->add_sidebar_children_item('utilities', [
            'slug'     => 'utilities-services',
            'name'     => _l('acs_ticket_services_submenu'),
            'href'     => admin_url('tickets/services'),
            'position' => 1,
            'badge'    => [],
        ]);

        $CI->app_menu->add_sidebar_children_item('utilities', [
            'slug'     => 'utilities-sub-services',
            'name'     => _l('acs_ticket_sub_services_submenu'),
            'href'     => admin_url('tickets/sub_services'),
            'position' => 2,
            'badge'    => [],
        ]);
    }

    if (staff_can('view_predefined_reply', 'tickets')) {
        $CI->app_menu->add_sidebar_children_item('utilities', [
            'slug'     => 'utilities-predefined-replies',
            'name'     => _l('acs_ticket_predefined_replies_submenu'),
            'href'     => admin_url('tickets/predefined_replies'),
            'position' => 3,
            'badge'    => [],
        ]);
    }

    if (staff_can('view_support_report', 'tickets')) {
        $CI->app_menu->add_sidebar_children_item('reports', [
            'slug' => 'support-report',
            'name' => _l('support'),
            'href' => admin_url('tickets/report'),
            'position' => 0,
        ]);
    }

    if (staff_can('view', 'surveys')) {
        $CI->app_menu->add_sidebar_children_item('reports', [
            'slug'     => 'survey-reports',
            'name'     => _l('survey'),
            'href'     => admin_url('tickets/survey_report'),
            'position' => 2,
            'badge'    => [],
        ]);
    }

    $services_capabilities = [];

    $services_capabilities['capabilities'] = [
        'view'          => _l('permission_view'),
        'create'        => _l('permission_create'),
        'edit'          => _l('permission_edit'),
        'delete'        => _l('permission_delete'),
    ];

    register_staff_capabilities('services', $services_capabilities, _l('services'));

    $capabilities = [];

    $capabilities['capabilities'] = [
        'view_predefined_reply'     => _l('permission_view_predefined_reply'),
        'save_predefined_reply'     => _l('permission_save_predefined_reply'),
        'delete_predefined_reply'     => _l('permission_delete_predefined_reply'),
        'view_support_report'       => _l('permission_view_support_report'),
        'create_support_report'     => _l('permission_create_support_report'),
    ];

    register_staff_capabilities('tickets', $capabilities, _l('tickets'));

    $CI->app->add_settings_section_child('misc', 'ticket_settings', [
        'name'     => _l('ticket_settings'),
        'view'     => TICKETS_MODULE_NAME . '/ticket_settings',
        'position' => 35,
        'icon'     => 'fa fa-cog fa-fw fa-lg',
    ]);

    $CI->app_menu->add_sidebar_children_item('reports', [
        'slug' => 'pmd-report',
        'name' => _l('pmd_report'),
        'href' => admin_url('tickets/pmd_report'),
        'position' => 50,
    ]);
}

function add_customer_fields_after_customer_profile_company_phone($client)
{
    $CI = &get_instance();
    $value = (isset($client) ? $client->department_id : '');
    $departments = $CI->departments_model->get();
    echo render_select('department_id', !empty($departments) ? $departments : [], ['departmentid', 'name'], 'department', $value, ['required' => true]);
}

function change_default_tickets_theme_menu()
{
    if (has_contact_permission('support')) {
        add_theme_menu_item('support', [
            'name'     => _l('clients_nav_support'),
            'href'     => site_url('tickets/clients/tickets'),
            'position' => 45,
        ]);
    }
}

function add_tickets_url_after_contact_login()
{
    if (has_contact_permission('support')) {
        redirect(site_url('tickets/clients/tickets'));
    }
}

function tickets_module_ticket_created($ticketid)
{
    $CI = &get_instance();
    $CI->load->model('tickets_model');
    $CI->load->model(TICKETS_MODULE_NAME . '/custom_tickets_model');
    if (is_numeric($ticketid)) {
        $ticket_activity = [];
        $ticket_activity['ticket_id'] = $ticketid;
        $ticket_activity['status_id'] = TICKET_OPEN_STATUS_ID;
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
        $ticket_activity['date'] = date('Y-m-d H:i:s');
        $ticket_activity['description'] = 'New Ticket Created [ID: ' . $ticketid . ']';
        ticket_activity_log($ticket_activity);

        $ticket = $CI->tickets_model->get_ticket_by_id($ticketid);
        if (isset($ticket) && $ticket->service > 0) {
            $surveys = $CI->custom_tickets_model->get_surveys_by_service_id($ticket->service);
            if (!empty($surveys)) {
                foreach ($surveys as $survey) {
                    $ticket_survey_data = [];
                    $ticket_survey_data['ticket_id'] = $ticketid;
                    $ticket_survey_data['survey_id'] = $survey['surveyid'];
                    $ticket_survey_data['selected'] = 0;
                    $ticket_survey_data['survey_status'] = 0;
                    $ticket_survey_data['complete_date'] = null;
                    $ticket_survey_data['survey_result_id'] = 0;
                    $ticket_survey_data['created_at'] = date('Y-m-d H:i:s');
                    $CI->db->insert(db_prefix() . 'ticket_surveys', $ticket_survey_data);
                }
            }
        }
    }

    return $ticketid;
}

function tickets_module_ticket_settings_updated($data)
{
    ticket_change_activity_log($data);

    $ticket_id  = $data['ticket_id'];

    if (is_numeric($ticket_id)) {
        $CI = &get_instance();

        $CI->load->model('tickets_model');

        $CI->load->model(TICKETS_MODULE_NAME . '/custom_tickets_model');

        $old_data = $data['original_ticket'];

        $ticket_data = $CI->tickets_model->get_ticket_by_id($ticket_id);

        if ($old_data->status != TICKET_CLOSED_STATUS_ID) {
            if ($old_data->service != $ticket_data->service) {
                $CI->db->where('ticket_id', $ticket_id);
                $CI->db->delete(db_prefix() . 'ticket_surveys');

                $surveys = $CI->custom_tickets_model->get_surveys_by_service_id($ticket_data->service);
                if (!empty($surveys)) {
                    foreach ($surveys as $survey) {
                        $ticket_survey_data = [];
                        $ticket_survey_data['ticket_id'] = $ticket_id;
                        $ticket_survey_data['survey_id'] = $survey['surveyid'];
                        $ticket_survey_data['selected'] = 1;
                        $ticket_survey_data['survey_status'] = 0;
                        $ticket_survey_data['complete_date'] = null;
                        $ticket_survey_data['survey_result_id'] = 0;
                        $ticket_survey_data['created_at'] = date('Y-m-d H:i:s');
                        $CI->db->insert(db_prefix() . 'ticket_surveys', $ticket_survey_data);
                    }
                }
            }
        }
    }
}

function tickets_module_after_ticket_status_changed($data)
{
    $CI = &get_instance();
    if (!empty($data)) {
        $ticket_activity = [];
        $ticket_activity['ticket_id'] = $data['id'];
        $ticket_activity['status_id'] = $data['status'];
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
        $ticket_activity['date'] = date('Y-m-d H:i:s');
        $ticket_activity['description'] = 'Ticket Status Change To ' . ticket_status_translate($data['status']) . ' [ID : ' . $data['id'] . ']';
        ticket_activity_log($ticket_activity);
    }
}

function tickets_module_ticket_message_save_as_predefined_reply_javascript()
{
    if (staff_cant('save_predefined_reply', 'tickets')) {
        return false;
    } ?>
    <div class="modal fade" id="savePredefinedReplyFromMessageModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span
                            aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title"><?php echo _l('predefined_replies_dt_name'); ?></h4>
                </div>
                <div class="modal-body">
                    <?php echo render_input('name', 'predefined_reply_add_edit_name'); ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo _l('close'); ?></button>
                    <button type="button" class="btn btn-primary"
                        id="saveTicketMessagePredefinedReply"><?php echo _l('submit'); ?></button>
                </div>
            </div><!-- /.modal-content -->
        </div><!-- /.modal-dialog -->
    </div><!-- /.modal -->
    <script>
        $(function() {
            var editorMessage = tinymce.get('message');
            if (typeof(editorMessage) != 'undefined') {
                editorMessage.on('change', function() {
                    if (editorMessage.getContent().trim() != '') {
                        if ($('#savePredefinedReplyFromMessage').length == 0) {
                            $('[app-field-wrapper="message"] [role="menubar"]:first')
                                .append(
                                    "<button id=\"savePredefinedReplyFromMessage\" data-toggle=\"modal\" type=\"button\" data-target=\"#savePredefinedReplyFromMessageModal\" class=\"tox-mbtn save_predefined_reply_from_message pointer\" href=\"#\"><?php echo _l('save_message_as_predefined_reply'); ?></button>"
                                );
                        }
                        // For open is handled on contact select
                        if ($('#single-ticket-form').length > 0) {
                            var contactIDSelect = $('#contactid');
                            if (contactIDSelect.data('no-contact') == undefined && contactIDSelect.data(
                                    'ticket-emails') == '0') {
                                show_ticket_no_contact_email_warning($('input[name="userid"]').val(),
                                    contactIDSelect.val());
                            } else {
                                clear_ticket_no_contact_email_warning();
                            }
                        }
                    } else {
                        $('#savePredefinedReplyFromMessage').remove();
                        clear_ticket_no_contact_email_warning();
                    }
                });
            }
            $('body').on('click', '#saveTicketMessagePredefinedReply', function(e) {
                e.preventDefault();
                var data = {}
                data.message = editorMessage.getContent();
                data.name = $('#savePredefinedReplyFromMessageModal #name').val();
                data.ticket_area = true;
                $.post(admin_url + 'tickets/predefined_reply', data).done(function(response) {
                    response = JSON.parse(response);
                    if (response.success == true) {
                        var predefined_reply_select = $('#insert_predefined_reply');
                        predefined_reply_select.find('option:first').after('<option value="' + response
                            .id + '">' + data.name + '</option>');
                        predefined_reply_select.selectpicker('refresh');
                    }
                    $('#savePredefinedReplyFromMessageModal').modal('hide');
                });
            });
        });
    </script>
<?php
}

function change_data_after_client_created($data)
{
    if (!empty($data)) {
        $client_id = $data['id'];
        if (is_numeric($client_id)) {
            handle_company_logo_attachment($client_id);
        }
    }
}

function change_data_after_client_updated($data)
{
    if (!empty($data)) {
        $client_id = $data['id'];
        if (is_numeric($client_id)) {
            handle_company_logo_attachment($client_id);
        }
    }
}

function delete_data_before_client_deleted($client_id)
{
    if (is_numeric($client_id)) {
        $CI = &get_instance();
        $CI->db->where('userid', $client_id);
        $client = $CI->db->get(db_prefix() . 'clients')->row_array();
        if (!empty($client)) {
            $client_folder = COMPANY_LOGO_ATTACHMENTS_FOLDER . $client['userid'] . '/';

            if ($client['company_logo'] != '') {
                $logo_path = $client_folder . $client['company_logo'];
                if (file_exists($logo_path)) {
                    unlink($logo_path);
                }
            }

            if (is_dir($client_folder) && count(glob($client_folder . '*')) === 0) {
                rmdir($client_folder);
            }
        }
    }
}

function delete_data_after_ticket_deleted($ticketid)
{
    $CI = &get_instance();
    if (is_numeric($ticketid)) {
        $CI->db->where('ticket_id', $ticketid);
        $CI->db->delete(db_prefix() . 'ticket_surveys');
    }
}

function change_data_after_ticket_status_changed($data)
{
    $CI = &get_instance();
    $CI->load->model(TICKETS_MODULE_NAME . '/custom_tickets_model');
    $CI->load->model(SURVEYS_MODULE_NAME . '/surveys_model');
    if (!empty($data)) {
        $ticket_id = $data['id'];
        $status = $data['status'];

        $ticket = $CI->tickets_model->get_ticket_by_id($ticket_id);

        if ($status == TICKET_CLOSED_STATUS_ID && isset($ticket)) {
            $surveys = $CI->custom_tickets_model->get_active_surveys_by_ticket_id($ticket_id);
            if (!empty($surveys)) {
                if (strlen(get_option('smtp_host')) > 0 && strlen(get_option('smtp_password')) > 0 && strlen(get_option('smtp_username')) > 0) {
                    foreach ($surveys as $survey) {
                        $survey_details = $CI->surveys_model->get($survey['survey_id']);

                        $template_data['ticket_id'] = isset($ticket->ticketid) ? $ticket->ticketid : '';
                        $template_data['ticket_subject'] = isset($ticket->subject) ? $ticket->subject : '';
                        $template_data['ticket_date'] = isset($ticket->date) ? $ticket->date : '';
                        $template_data['ticket_department'] = isset($ticket->department_name) ? $ticket->department_name : '';
                        $template_data['ticket_status'] = isset($ticket->status_name) ? $ticket->status_name : '';
                        $template_data['ticket_priority'] = isset($ticket->priority_name) ? $ticket->priority_name : '';
                        $template_data['ticket_service'] = isset($ticket->service_name) ? $ticket->service_name : '';
                        $template_data['ticket_sub_service'] = isset($ticket->sub_service) && $ticket->sub_service > 0 ? get_sub_service_name_by_id($ticket->sub_service) : '';
                        $template_data['customer_name'] = isset($ticket->company) ? $ticket->company : '';
                        $template_data['contact_name'] = isset($ticket->firstname) || isset($ticket->lastname) ? $ticket->firstname . ' ' . $ticket->lastname : '';
                        $template_data['survey_name'] = $survey_details->subject;
                        $template_data['survey_link'] = '<a href="' . site_url('tickets/survey/index/' . $survey['survey_id'] . '/' . $survey['ticket_id']) . '">' . site_url('tickets/survey/index/' . $survey['survey_id'] . '/' . $survey['ticket_id']) . '</a>';

                        $template_data['mail_to'] = isset($ticket->email) ? $ticket->email : '';

                        $template = mail_template('Ticket_survey_sent_to_contact', 'tickets', array_to_object($template_data));
                        if ($template->send()) {
                            $CI->db->where('survey_id', $survey['survey_id']);
                            $CI->db->where('ticket_id', $survey['ticket_id']);
                            $CI->db->update(db_prefix() . 'ticket_surveys', ['survey_status' => 1]);

                            $ticket_activity = [];
                            $ticket_activity['ticket_id'] = $survey['ticket_id'];
                            $ticket_activity['status_id'] = $data['status'];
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
                            $ticket_activity['date'] = date('Y-m-d H:i:s');
                            $ticket_activity['description'] = 'Email Sent To [Email: ' . $ticket->email . ', Survey: ' . $survey_details->subject . ']';
                            ticket_activity_log($ticket_activity);
                        }
                    }
                }
            }
        }
    }
}

function add_ticket_survey_email_templates()
{
    $CI = &get_instance();

    $data['ticket_survey_templates'] = $CI->emails_model->get(['type' => 'ticket_survey', 'language' => 'english']);

    $CI->load->view(TICKETS_MODULE_NAME . '/email_templates', $data);
}

function other_merge_fields_available_for_ticket_survey($available_for)
{
    array_push($available_for, 'ticket_survey');

    return $available_for;
}

function tickets_module_app_customers_footer()
{
    echo '<script src="https://livechat-enerlytics.connexone.co.uk/widget?connid=05c5421b-a5dd-4c9a-8f9f-aa44517a20d7" id="livechat-enerlytics" data-socket-uri="https://livechat-enerlytics.connexone.co.uk"></script>';
}

function tickets_module_imap_piping_context($set = null)
{
    static $active = false;
    if ($set !== null) {
        $active = $set;
    }
    return $active;
}

function tickets_module_mark_imap_piping($data)
{
    tickets_module_imap_piping_context(true);
    return $data;
}

function tickets_module_set_imap_channel_type($data)
{
    if (tickets_module_imap_piping_context()) {
        tickets_module_imap_piping_context(false);
        if (empty($data['channel_type_id'])) {
            $data['channel_type_id'] = EMAIL_PORTAL_ID;
        }
    }
    return $data;
}
