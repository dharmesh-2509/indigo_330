<?php

use app\services\imap\Imap;
use app\services\imap\ConnectionErrorException;
use Ddeboer\Imap\Exception\MailboxDoesNotExistException;
use League\OAuth2\Client\Provider\Google;

defined('BASEPATH') or exit('No direct script access allowed');

class Departments extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('departments_model');
        $this->load->model('smtp_model');

        if (!is_admin()) {
            access_denied('Departments');
        }
    }

    /* List all departments */
    public function index()
    {
        if ($this->input->is_ajax_request()) {
            $this->app->get_table_data(module_views_path(DEPARTMENTS_MODULE_NAME, 'includes/table_departments'));
        }
        $data['email_exist_as_staff'] = $this->email_exist_as_staff();
        $data['title']                = _l('departments');
        $data['smtps']                = $this->smtp_model->get();
        $this->load->view('manage', $data);
    }

    /* Edit or add new department */
    public function department($id = '')
    {
        if ($this->input->post()) {
            $message          = '';
            $data             = $this->input->post();
            $data             = $this->input->post();
            $data['password'] = $this->input->post('password', false);

            if (isset($data['fakeusernameremembered']) || isset($data['fakepasswordremembered'])) {
                unset($data['fakeusernameremembered']);
                unset($data['fakepasswordremembered']);
            }

            if (!$this->input->post('id')) {
                if (isset($data['microsoft_mail_client_secret'])) {
                    $data['microsoft_mail_client_secret'] = $this->encryption->encrypt($data['microsoft_mail_client_secret']);
                }
                if (isset($data['google_mail_client_secret'])) {
                    $data['google_mail_client_secret'] = $this->encryption->encrypt($data['google_mail_client_secret']);
                }
                $id = $this->departments_model->add($data);
                if ($id) {
                    $success = true;
                    $message = _l('added_successfully', _l('department'));
                }
                echo json_encode([
                    'success'              => $success,
                    'message'              => $message,
                    'email_exist_as_staff' => $this->email_exist_as_staff(),
                ]);
            } else {
                $id = $data['id'];
                unset($data['id']);
                if (isset($data['microsoft_mail_client_secret'])) {
                    $data['microsoft_mail_client_secret'] = $this->encryption->encrypt($data['microsoft_mail_client_secret']);
                }
                if (isset($data['google_mail_client_secret'])) {
                    $data['google_mail_client_secret'] = $this->encryption->encrypt($data['google_mail_client_secret']);
                }
                $success = $this->departments_model->update($data, $id);
                if ($success) {
                    $message = _l('updated_successfully', _l('department'));
                }
                echo json_encode([
                    'success'              => $success,
                    'message'              => $message,
                    'email_exist_as_staff' => $this->email_exist_as_staff(),
                ]);
            }
            die;
        }
    }

    /* Delete department from database */
    public function delete($id)
    {
        if (!$id) {
            redirect(admin_url('departments'));
        }
        $response = $this->departments_model->delete($id);
        if (is_array($response) && isset($response['referenced'])) {
            set_alert('warning', _l('is_referenced', _l('department_lowercase')));
        } elseif ($response == true) {
            set_alert('success', _l('deleted', _l('department')));
        } else {
            set_alert('warning', _l('problem_deleting', _l('department_lowercase')));
        }
        redirect(admin_url('departments'));
    }

    public function email_exists()
    {
        // First we need to check if the email is the same
        $departmentid = $this->input->post('departmentid');
        if ($departmentid) {
            $this->db->where('departmentid', $departmentid);
            $_current_email = $this->db->get(db_prefix() . 'departments')->row();
            if ($_current_email->email == $this->input->post('email')) {
                echo json_encode(true);
                die();
            }
        }
        $exists = total_rows(db_prefix() . 'departments', [
            'email' => $this->input->post('email'),
        ]);
        if ($exists > 0) {
            echo 'false';
        } else {
            echo 'true';
        }
    }

    public function folders()
    {
        app_check_imap_open_function();

        $imap = new Imap(
            $this->input->post('username') ? $this->input->post('username') : $this->input->post('email'),
            $this->input->post('password', false),
            $this->input->post('host'),
            $this->input->post('encryption')
        );

        try {
            echo json_encode($imap->getSelectableFolders());
        } catch (ConnectionErrorException $e) {
            echo json_encode([
                'alert_type' => 'warning',
                'message'    => $e->getMessage(),
            ]);
        }
    }

    public function test_imap_connection()
    {
        require_once APP_MODULES_PATH . DEPARTMENTS_MODULE_NAME . '/third_party/Zend/Mail/Protocol/Imap.php';
        require_once APP_MODULES_PATH . DEPARTMENTS_MODULE_NAME . '/third_party/Zend/Mail/Storage/Imap.php';

        app_check_imap_open_function();

        $data = $this->input->post();

        $imap = $this->smtp_model->get_imap($data['id']);

        if (isset($data['imap_protocol']) && $data['imap_protocol'] == 'google') {
            $client_id = $imap->google_mail_client_id;
            $client_secret = $this->encryption->decrypt($imap->google_mail_client_secret);
            $refresh_token = $imap->google_mail_refresh_token;

            if ($client_id == '' || $client_secret == '') {
                echo json_encode([
                    'alert_type' => 'danger',
                    'message'    => _l('google_client_id_and_secret_not_set'),
                ]);
                die;
            }

            if ($refresh_token != '') {
                $access_token = get_google_oauth_access_token($client_id, $client_secret, $refresh_token);

                $email = $imap->email;

                $imap = new Zend_Mail_Protocol_Imap('imap.gmail.com', '993', true);

                if ($access_token['status'] == 1 && $access_token['access_token']) {
                    if (oauth2Authenticate($imap, $email, $access_token['access_token'])) {
                        echo json_encode([
                            'alert_type' => 'success',
                            'message'    => _l('lead_email_connection_ok'),
                        ]);
                    } else {
                        echo json_encode([
                            'alert_type' => 'danger',
                            'message'    => _l('lead_email_connection_not_ok'),
                        ]);
                    }
                } else {
                    echo json_encode([
                        'alert_type' => 'danger',
                        'message'    => _l('access_token_expired'),
                    ]);
                }
            } else {
                echo json_encode([
                    'alert_type' => 'danger',
                    'message'    => _l('access_token_not_set'),
                ]);
            }
        } elseif (isset($data['imap_protocol']) && $data['imap_protocol'] == 'microsoft') {
            $client_id = $imap->microsoft_mail_client_id;
            $client_secret = $this->encryption->decrypt($imap->microsoft_mail_client_secret);
            $tenant_id = $imap->microsoft_mail_azure_tenant_id;
            $refresh_token = $imap->microsoft_mail_refresh_token;

            if ($client_id == '' || $client_secret == '' || $tenant_id == '') {
                echo json_encode([
                    'alert_type' => 'danger',
                    'message'    => _l('microsoft_client_id_and_secret_not_set'),
                ]);
                die;
            }

            if ($refresh_token != '') {
                $access_token = get_microsoft_oauth_access_token($client_id, $client_secret, $tenant_id, $refresh_token);

                $email = $imap->email;

                $imap = new Zend_Mail_Protocol_Imap('outlook.office365.com', '993', true);
                
                if ($access_token['status'] == 1 && $access_token['access_token']) {
                    if (oauth2Authenticate($imap, $email, $access_token['access_token'])) {
                        echo json_encode([
                            'alert_type' => 'success',
                            'message'    => _l('lead_email_connection_ok'),
                        ]);
                    } else {
                        echo json_encode([
                            'alert_type' => 'warning',
                            'message'    => _l('lead_email_connection_not_ok'),
                        ]);
                    }
                } else {
                    echo json_encode([
                        'alert_type' => 'warning',
                        'message'    => _l('access_token_expired'),
                    ]);
                }
            } else {
                echo json_encode([
                    'alert_type' => 'danger',
                    'message'    => _l('access_token_not_set'),
                ]);
            }
        } else {
            $imap = new Imap(
                $this->input->post('username') ? $this->input->post('username') : $this->input->post('email'),
                $this->input->post('password', false),
                $this->input->post('host'),
                $this->input->post('encryption')
            );

            try {
                $connection = $imap->testConnection();

                try {
                    $folder = $this->input->post('folder');

                    $connection->getMailbox(empty($folder) ? 'INBOX' : $folder);
                } catch (MailboxDoesNotExistException $e) {
                    echo json_encode([
                        'alert_type' => 'warning',
                        'message'    => $e->getMessage(),
                    ]);
                    die;
                }
                echo json_encode([
                    'alert_type' => 'success',
                    'message'    => _l('lead_email_connection_ok'),
                ]);
            } catch (ConnectionErrorException $e) {
                echo json_encode([
                    'alert_type' => 'warning',
                    'message'    => $e->getMessage(),
                ]);
            }
        }
    }

    private function email_exist_as_staff()
    {
        return total_rows(db_prefix() . 'departments', 'email IN (SELECT email FROM ' . db_prefix() . 'staff)') > 0;
    }

    public function sent_smtp_test_email()
    {
        if ($this->input->post()) {
            $id = $this->input->post('id');
            $smtp = $this->smtp_model->get($id);
            if (isset($smtp)) {
                $this->load->config('email');
                $config['protocol'] = $this->input->post('email_protocol');
                $config['smtp_host'] = $this->input->post('smtp_host');
                $config['smtp_port'] = $this->input->post('smtp_port');
                if ($this->input->post('smtp_username') == '') {
                    $config['smtp_user'] = trim($this->input->post('smtp_email'));
                } else {
                    $config['smtp_user'] = trim($this->input->post('smtp_username'));
                }
                $config['smtp_pass'] = $this->input->post('smtp_password');
                $config['smtp_crypto'] = $this->input->post('smtp_encryption');
                $config['charset'] = $this->input->post('smtp_email_charset');
                $config['mailtype'] = 'html';
                $config['smtp_timeout'] = '4';
                $config['wordwrap'] = TRUE;

                $microsoftClientId = $this->input->post('microsoft_mail_client_id');
                $microsoftClientSecret = $this->input->post('microsoft_mail_client_secret');
                $tenantId = $this->input->post('microsoft_mail_azure_tenant_id');

                $googleClientId = $this->input->post('google_mail_client_id');
                $googleClientSecret = $this->input->post('google_mail_client_secret');

                if (!empty($microsoftClientId) && !empty($microsoftClientSecret) && $this->input->post('email_protocol') == 'microsoft') {
                    $config['client_id']     = $microsoftClientId;
                    $config['client_secret'] = $microsoftClientSecret;
                    $config['tenant_id']     = $tenantId;
                    $config['refresh_token'] = isset($smtp) && $smtp->microsoft_mail_refresh_token != '' ? $smtp->microsoft_mail_refresh_token : '';

                    $access_token = get_microsoft_oauth_access_token($microsoftClientId, $microsoftClientSecret, $tenantId, $config['refresh_token']);
                    if ($access_token['status'] == 0) {
                        echo json_encode([
                            'alert_type' => 'warning',
                            'message'    => 'Token Expired. Please Re-Authenticate.',
                        ]);
                        die();
                    }
                }

                if (!empty($googleClientId) && !empty($googleClientSecret) && $this->input->post('email_protocol') == 'google') {
                    $config['client_id']     = $googleClientId;
                    $config['client_secret'] = $googleClientSecret;
                    $config['refresh_token'] = isset($smtp) && $smtp->google_mail_refresh_token != '' ? $smtp->google_mail_refresh_token : '';

                    $access_token = get_google_oauth_access_token($googleClientId, $googleClientSecret, $config['refresh_token']);
                    if ($access_token['status'] == 0) {
                        echo json_encode([
                            'alert_type' => 'warning',
                            'message'    => 'Token Expired. Please Re-Authenticate.',
                        ]);
                        die();
                    }
                }

                $this->email->initialize($config);
                if (get_option('mail_engine') == 'phpmailer') {
                    $this->email->set_debug_output(function ($err) {
                        if (!isset($GLOBALS['debug'])) {
                            $GLOBALS['debug'] = '';
                        }
                        $GLOBALS['debug'] .= $err . '<br />';

                        return $err;
                    });

                    $this->email->set_smtp_debug(3);
                }

                $template           = new StdClass();
                $template->message  = get_option('email_header') . 'This is test SMTP email. <br />If you received this message that means that your SMTP settings is set correctly.' . get_option('email_footer');
                $template->fromname = get_option('companyname') != '' ? get_option('companyname') : 'TEST';
                $template->subject  = 'SMTP Setup Testing';

                $template = parse_email_template($template);

                $this->email->initialize();

                $this->email->set_newline(config_item('newline'));
                $this->email->set_crlf(config_item('crlf'));

                $this->email->from($this->input->post('smtp_email'), $template->fromname);
                $this->email->to($this->input->post('test_email'));

                $this->email->subject($template->subject);
                $this->email->message($template->message);

                if ($this->email->send(true)) {
                    echo json_encode([
                        'alert_type' => 'success',
                        'message'    => 'Seems like your SMTP settings is set correctly. Check your email now.',
                    ]);
                    die();
                } else {
                    echo json_encode([
                        'alert_type' => 'warning',
                        'message'    => '<h1>Your SMTP settings are not set correctly here is the debug log.</h1><br />' . $this->email->print_debugger() . (isset($GLOBALS['debug']) ? $GLOBALS['debug'] : ''),
                    ]);
                    die();
                }
            }
        }
    }

    public function smtps()
    {
        if ($this->input->is_ajax_request()) {
            $this->app->get_table_data(module_views_path(DEPARTMENTS_MODULE_NAME, 'includes/table_smtps'));
        }
        $data['title'] = _l('smtps');
        $this->load->view('manage_smtps', $data);
    }

    public function smtp($id = '')
    {
        if ($this->input->post()) {
            $message = '';
            $data  = $this->input->post();
            $data['smtp_password'] = $this->input->post('smtp_password', false);

            if (isset($data['fakeusernameremembered']) || isset($data['fakepasswordremembered'])) {
                unset($data['fakeusernameremembered']);
                unset($data['fakepasswordremembered']);
            }

            if (!$this->input->post('id')) {
                $id = $this->smtp_model->add($data);
                if ($id) {
                    $success = true;
                    $message = _l('added_successfully', _l('smtp'));
                }
                echo json_encode([
                    'success' => $success,
                    'message' => $message,
                ]);
            } else {
                $id = $data['id'];
                unset($data['id']);
                $success = $this->smtp_model->update($data, $id);
                if ($success) {
                    $message = _l('updated_successfully', _l('smtp'));
                }
                echo json_encode([
                    'success' => $success,
                    'message' => $message,
                ]);
            }
            die;
        }
    }

    public function delete_smtp($id)
    {
        if (!$id) {
            redirect(admin_url('departments/smtps'));
        }
        $response = $this->smtp_model->delete($id);
        if (is_array($response) && isset($response['referenced'])) {
            set_alert('warning', _l('is_referenced', _l('smtp')));
        } elseif ($response == true) {
            set_alert('success', _l('deleted', _l('smtp')));
        } else {
            set_alert('warning', _l('problem_deleting', _l('smtp')));
        }
        redirect(admin_url('departments/smtps'));
    }
}
