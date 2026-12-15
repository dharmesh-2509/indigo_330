<?php

defined('BASEPATH') or exit('No direct script access allowed');

include_once(APPPATH . 'libraries/App_mailer.php');

class App_Email extends App_mailer
{
    // Email Queue Table
    private $email_queue_table;

    // Status (pending, sending, sent, failed)
    private $status;

    /**
     * Constructor
     */
    public function __construct($config = [])
    {
        $this->email_queue_table = db_prefix() . 'mail_queue';

        parent::__construct($config);
    }

    /**
     * Set the mail queue status
     *
     * @param string $status
     */
    public function set_status($status)
    {
        $this->status = $status;

        return $this;
    }

    /**
     * Get
     *
     * Get queue emails.
     * @return  mixed
     */
    public function get_queue_emails($limit = null, $offset = null)
    {
        if ($this->status != false) {
            $this->CI->db->where('q.status', $this->status);
        }

        $query = $this->CI->db->get("{$this->email_queue_table} q", $limit, $offset);

        return $query->result();
    }

    /**
     * Save
     *
     * Add queue email to database.
     * @return  mixed
     */
    public function send($skip_job = false)
    {
        $attachments = $this->mailer_engine == 'codeigniter' ? $this->_attachments : $this->phpmailer->getAttachments();

        $emailQueue          = get_option('email_queue_enabled');
        $queueSkipAttachment = get_option('email_queue_skip_with_attachments');

        if (
            $skip_job === true
            || $emailQueue == '0'
            || ($emailQueue == '1' && $queueSkipAttachment == '1' && count($attachments) > 0)
            || (defined('CRON') && !is_staff_logged_in())
        ) {
            return parent::send();
        }

        if ($this->mailer_engine == 'codeigniter') {
            $to      = is_array($this->_recipients) ? implode(', ', $this->_recipients) : $this->_recipients;
            $cc      = implode(', ', $this->_cc_array);
            $bcc     = implode(', ', $this->_bcc_array);
            $headers = serialize($this->_headers);
        } else {
            $to = $this->phpmailer->getToAddresses();
            $to = array_filter($to[0]);
            $to = is_array($to) ? implode(', ', $to) : $to;

            $ccMailer = $this->phpmailer->getCcAddresses();
            $cc       = '';
            foreach ($ccMailer as $ccAddress) {
                $cc .= $ccAddress[0] . ', ';
            }
            if ($cc != '') {
                $cc = rtrim($cc, ', ');
            }

            $bccMailer = $this->phpmailer->getBccAddresses();
            $bcc       = '';
            foreach ($bccMailer as $ccAddress) {
                $bcc .= $ccAddress[0] . ', ';
            }
            if ($bcc != '') {
                $bcc = rtrim($bcc, ', ');
            }

            $headers = $this->_headers;
            $substring = $this->string_between_two_string($this->phpmailer->Subject, '[', ']');
            if ($substring != '') {
                $ticket_details = explode(':', $substring);
                if (isset($ticket_details[1])) {
                    $ticket_id = trim($ticket_details[1]);

                    if ($ticket_id > 0) {
                        $this->CI->db->where('ticket_id', $ticket_id);
                        $this->CI->db->from(db_prefix() . 'ticket_department_email');
                        $query = $this->CI->db->get();
                        $department_details = $query->row();
                        if ($department_details) {
                            if ($department_details->departmentid) {
                                $department = get_department_details($department_details->departmentid);
                                if (isset($department)) {
                                    $headers['replyTo'] = get_smtp_details($department->smtp_id)->smtp_email;
                                }
                            } else {
                                $headers['replyTo'] = $department_details->department_email;
                            }
                            $headers['from']     = $department_details->department_email;
                            $headers['fromName'] = $department_details->department_email;
                        }
                    }
                }
            } else {
                $ReplyTo       = $this->phpmailer->getReplyToAddresses();
                $ReplyToString = '';
                foreach ($ReplyTo as $replyToEmail => $array) {
                    $ReplyToString .= $replyToEmail . ', ';
                }


                if ($ReplyToString != '') {
                    $ReplyToString = rtrim($ReplyToString, ', ');

                    $headers['replyTo'] = $ReplyToString;
                }

                //This is update to overrite from name and email as system default 
                $headers['from']     = get_option('smtp_email') != '' ? get_option('smtp_email') : '';
                $headers['fromName'] = get_option('companyname') != '' ? get_option('companyname') : 'TEST';
            }

            $headers['subject']  = $this->phpmailer->Subject;

            $headers = serialize($headers);
        }

        $attachments = base64_encode(serialize($attachments));

        $dbdata = [
            'engine'      => $this->mailer_engine,
            'email'       => $to,
            'cc'          => $cc,
            'bcc'         => $bcc,
            'message'     => $this->_body,
            'alt_message' => $this->_get_alt_message(),
            'headers'     => $headers,
            'attachments' => $attachments,
            'status'      => 'pending',
            'date'        => date('Y-m-d H:i:s'),
        ];

        return $this->CI->db->insert($this->email_queue_table, $dbdata);
    }

    /**
     * Send queue
     *
     * Send queue emails.
     * @return  void
     */
    public function send_queue()
    {
        $this->CI->load->config('email');

        $this->clean_up_old_queue();

        $this->set_status('pending');
        $emails = $this->get_queue_emails();

        $this->CI->db->where('status', 'pending');
        $this->CI->db->set('status', 'sending');
        $this->CI->db->set('date', date('Y-m-d H:i:s'));

        $this->CI->db->update($this->email_queue_table);

        foreach ($emails as $email) {
            $this->set_mailer_engine($email->engine);

            $recipients = explode(', ', $email->email);
            $cc         = !empty($email->cc) ? explode(', ', $email->cc) : [];

            $bcc     = !empty($email->bcc) ? explode(', ', $email->bcc) : [];
            $headers = unserialize($email->headers);

            $substring = $this->string_between_two_string($headers['subject'], '[', ']');

            if ($substring != '') {
                $ticket_details = explode(':', $substring);

                if (isset($ticket_details[1])) {
                    $ticket_id = trim($ticket_details[1]);

                    $this->CI->load->model('tickets_model');
                    $ticket_info = $this->CI->tickets_model->get_ticket_by_id($ticket_id);
                    if (!empty($ticket_info)) {
                        if ($ticket_info->department) {
                            $this->CI->load->model('departments_model');
                            $department = $this->CI->departments_model->get($ticket_info->department);
                            if (!empty($department)) {
                                if ($department->smtp_id) {
                                    $this->CI->db->where('id', $department->smtp_id);
                                    $smtp = $this->CI->db->get(db_prefix() . 'smtps')->row();
                                    if (!empty($smtp)) {
                                        if ($smtp->email_protocol != '' && $smtp->smtp_host != '' && $smtp->smtp_port != '') {
                                            $config['protocol'] = $smtp->email_protocol;
                                            $config['smtp_host'] = trim($smtp->smtp_host);
                                            $config['smtp_port'] = trim($smtp->smtp_port);
                                            if ($smtp->smtp_username) {
                                                $config['smtp_user'] = trim($smtp->smtp_username);
                                            } else {
                                                $config['smtp_user'] = trim($smtp->smtp_email);
                                            }
                                            $config['smtp_pass'] = get_instance()->encryption->decrypt($smtp->smtp_password);
                                            $config['smtp_crypto'] = $smtp->smtp_encryption;
                                            $charset = strtoupper($smtp->smtp_email_charset);
                                            $charset = trim($charset);
                                            if ($charset == '' || strcasecmp($charset, 'utf8') == 'utf8') {
                                                $charset = 'utf-8';
                                            }
                                            $config['charset']  = $charset;
                                            $config['wordwrap'] = true;

                                            $microsoftClientId = $smtp->microsoft_mail_client_id;
                                            $microsoftClientSecret = $smtp->microsoft_mail_client_secret;
                                            $tenantId = $smtp->microsoft_mail_azure_tenant_id;

                                            $googleClientId = $smtp->google_mail_client_id;
                                            $googleClientSecret = $smtp->google_mail_client_secret;

                                            if (!empty($microsoftClientId) && !empty($microsoftClientSecret) && $smtp->email_protocol == 'microsoft') {
                                                $config['client_id']     = $microsoftClientId;
                                                $config['client_secret'] = get_instance()->encryption->decrypt($microsoftClientSecret);
                                                $config['tenant_id']     = $tenantId;
                                                $config['refresh_token'] = isset($smtp) && $smtp->microsoft_mail_refresh_token != '' ? $smtp->microsoft_mail_refresh_token : '';
                                            }

                                            if (!empty($googleClientId) && !empty($googleClientSecret) && $smtp->email_protocol == 'google') {
                                                $config['client_id']     = $googleClientId;
                                                $config['client_secret'] = get_instance()->encryption->decrypt($googleClientSecret);
                                                $config['refresh_token'] = isset($smtp) && $smtp->google_mail_refresh_token != '' ? $smtp->google_mail_refresh_token : '';
                                            }

                                            //This is to overrite from name and email not exist
                                            if ($ticket_info->department == 5 || $ticket_info->department == 4) {
                                                if (!isset($headers['from']) || $headers['from'] == '') {
                                                    $headers['from'] = $smtp->smtp_email;
                                                    $headers['fromName'] = $smtp->smtp_email;
                                                }
                                            } else {
                                                $headers['from'] = $smtp->smtp_email;
                                                $headers['fromName'] = $smtp->smtp_email;
                                            }

                                            //This is to overrite from name and email not exist end
                                            $this->CI->email->initialize($config);
                                        } else {
                                            $config['protocol'] = $this->CI->config->item('protocol');
                                            $config['smtp_host'] = $this->CI->config->item('smtp_host');
                                            $config['smtp_port'] = $this->CI->config->item('smtp_port');
                                            $config['smtp_user'] = $this->CI->config->item('smtp_user');
                                            $config['smtp_pass'] = $this->CI->config->item('smtp_pass');
                                            $config['smtp_crypto'] = $this->CI->config->item('smtp_crypto');
                                            $config['charset']  = $this->CI->config->item('smtp_crypto');
                                            $config['wordwrap'] = true;

                                            $microsoftClientId     = get_option('microsoft_mail_client_id');
                                            $microsoftClientSecret = get_instance()->encryption->decrypt(get_option('microsoft_mail_client_secret'));
                                            $tenantId              = get_option('microsoft_mail_azure_tenant_id');

                                            $googleClientId     = get_option('google_mail_client_id');
                                            $googleClientSecret = get_instance()->encryption->decrypt(get_option('google_mail_client_secret'));

                                            if (!empty($microsoftClientId) && !empty($microsoftClientSecret) && $this->CI->config->item('protocol') == 'microsoft') {
                                                $config['client_id']     = $microsoftClientId;
                                                $config['client_secret'] = $microsoftClientSecret;
                                                $config['tenant_id']     = $tenantId;
                                                $config['refresh_token'] = get_option('microsoft_mail_refresh_token');
                                            }

                                            if (!empty($googleClientId) && !empty($googleClientSecret) && $this->CI->config->item('protocol') == 'google') {
                                                $config['client_id']     = $googleClientId;
                                                $config['client_secret'] = $googleClientSecret;
                                                $config['refresh_token'] = get_option('google_mail_refresh_token');
                                            }

                                            $this->CI->email->initialize($config);
                                        }
                                    } else {
                                        $config['protocol'] = $this->CI->config->item('protocol');
                                        $config['smtp_host'] = $this->CI->config->item('smtp_host');
                                        $config['smtp_port'] = $this->CI->config->item('smtp_port');
                                        $config['smtp_user'] = $this->CI->config->item('smtp_user');
                                        $config['smtp_pass'] = $this->CI->config->item('smtp_pass');
                                        $config['smtp_crypto'] = $this->CI->config->item('smtp_crypto');
                                        $config['charset']  = $this->CI->config->item('smtp_crypto');
                                        $config['wordwrap'] = true;

                                        $microsoftClientId     = get_option('microsoft_mail_client_id');
                                        $microsoftClientSecret = get_instance()->encryption->decrypt(get_option('microsoft_mail_client_secret'));
                                        $tenantId              = get_option('microsoft_mail_azure_tenant_id');

                                        $googleClientId     = get_option('google_mail_client_id');
                                        $googleClientSecret = get_instance()->encryption->decrypt(get_option('google_mail_client_secret'));

                                        if (!empty($microsoftClientId) && !empty($microsoftClientSecret) && $this->CI->config->item('protocol') == 'microsoft') {
                                            $config['client_id']     = $microsoftClientId;
                                            $config['client_secret'] = $microsoftClientSecret;
                                            $config['tenant_id']     = $tenantId;
                                            $config['refresh_token'] = get_option('microsoft_mail_refresh_token');
                                        }

                                        if (!empty($googleClientId) && !empty($googleClientSecret) && $this->CI->config->item('protocol') == 'google') {
                                            $config['client_id']     = $googleClientId;
                                            $config['client_secret'] = $googleClientSecret;
                                            $config['refresh_token'] = get_option('google_mail_refresh_token');
                                        }

                                        $this->CI->email->initialize($config);
                                    }
                                } else {
                                    $config['protocol'] = $this->CI->config->item('protocol');
                                    $config['smtp_host'] = $this->CI->config->item('smtp_host');
                                    $config['smtp_port'] = $this->CI->config->item('smtp_port');
                                    $config['smtp_user'] = $this->CI->config->item('smtp_user');
                                    $config['smtp_pass'] = $this->CI->config->item('smtp_pass');
                                    $config['smtp_crypto'] = $this->CI->config->item('smtp_crypto');
                                    $config['charset']  = $this->CI->config->item('smtp_crypto');
                                    $config['wordwrap'] = true;

                                    $microsoftClientId     = get_option('microsoft_mail_client_id');
                                    $microsoftClientSecret = get_instance()->encryption->decrypt(get_option('microsoft_mail_client_secret'));
                                    $tenantId              = get_option('microsoft_mail_azure_tenant_id');

                                    $googleClientId     = get_option('google_mail_client_id');
                                    $googleClientSecret = get_instance()->encryption->decrypt(get_option('google_mail_client_secret'));

                                    if (!empty($microsoftClientId) && !empty($microsoftClientSecret) && $this->CI->config->item('protocol') == 'microsoft') {
                                        $config['client_id']     = $microsoftClientId;
                                        $config['client_secret'] = $microsoftClientSecret;
                                        $config['tenant_id']     = $tenantId;
                                        $config['refresh_token'] = get_option('microsoft_mail_refresh_token');
                                    }

                                    if (!empty($googleClientId) && !empty($googleClientSecret) && $this->CI->config->item('protocol') == 'google') {
                                        $config['client_id']     = $googleClientId;
                                        $config['client_secret'] = $googleClientSecret;
                                        $config['refresh_token'] = get_option('google_mail_refresh_token');
                                    }

                                    $this->CI->email->initialize($config);
                                }
                            } else {
                                $config['protocol'] = $this->CI->config->item('protocol');
                                $config['smtp_host'] = $this->CI->config->item('smtp_host');
                                $config['smtp_port'] = $this->CI->config->item('smtp_port');
                                $config['smtp_user'] = $this->CI->config->item('smtp_user');
                                $config['smtp_pass'] = $this->CI->config->item('smtp_pass');
                                $config['smtp_crypto'] = $this->CI->config->item('smtp_crypto');
                                $config['charset']  = $this->CI->config->item('smtp_crypto');
                                $config['wordwrap'] = true;

                                $microsoftClientId     = get_option('microsoft_mail_client_id');
                                $microsoftClientSecret = get_instance()->encryption->decrypt(get_option('microsoft_mail_client_secret'));
                                $tenantId              = get_option('microsoft_mail_azure_tenant_id');

                                $googleClientId     = get_option('google_mail_client_id');
                                $googleClientSecret = get_instance()->encryption->decrypt(get_option('google_mail_client_secret'));

                                if (!empty($microsoftClientId) && !empty($microsoftClientSecret) && $this->CI->config->item('protocol') == 'microsoft') {
                                    $config['client_id']     = $microsoftClientId;
                                    $config['client_secret'] = $microsoftClientSecret;
                                    $config['tenant_id']     = $tenantId;
                                    $config['refresh_token'] = get_option('microsoft_mail_refresh_token');
                                }

                                if (!empty($googleClientId) && !empty($googleClientSecret) && $this->CI->config->item('protocol') == 'google') {
                                    $config['client_id']     = $googleClientId;
                                    $config['client_secret'] = $googleClientSecret;
                                    $config['refresh_token'] = get_option('google_mail_refresh_token');
                                }

                                $this->CI->email->initialize($config);
                            }
                        } else {
                            $config['protocol'] = $this->CI->config->item('protocol');
                            $config['smtp_host'] = $this->CI->config->item('smtp_host');
                            $config['smtp_port'] = $this->CI->config->item('smtp_port');
                            $config['smtp_user'] = $this->CI->config->item('smtp_user');
                            $config['smtp_pass'] = $this->CI->config->item('smtp_pass');
                            $config['smtp_crypto'] = $this->CI->config->item('smtp_crypto');
                            $config['charset']  = $this->CI->config->item('smtp_crypto');
                            $config['wordwrap'] = true;

                            $microsoftClientId     = get_option('microsoft_mail_client_id');
                            $microsoftClientSecret = get_instance()->encryption->decrypt(get_option('microsoft_mail_client_secret'));
                            $tenantId              = get_option('microsoft_mail_azure_tenant_id');

                            $googleClientId     = get_option('google_mail_client_id');
                            $googleClientSecret = get_instance()->encryption->decrypt(get_option('google_mail_client_secret'));

                            if (!empty($microsoftClientId) && !empty($microsoftClientSecret) && $this->CI->config->item('protocol') == 'microsoft') {
                                $config['client_id']     = $microsoftClientId;
                                $config['client_secret'] = $microsoftClientSecret;
                                $config['tenant_id']     = $tenantId;
                                $config['refresh_token'] = get_option('microsoft_mail_refresh_token');
                            }

                            if (!empty($googleClientId) && !empty($googleClientSecret) && $this->CI->config->item('protocol') == 'google') {
                                $config['client_id']     = $googleClientId;
                                $config['client_secret'] = $googleClientSecret;
                                $config['refresh_token'] = get_option('google_mail_refresh_token');
                            }

                            $this->CI->email->initialize($config);
                        }
                    } else {
                        $config['protocol'] = $this->CI->config->item('protocol');
                        $config['smtp_host'] = $this->CI->config->item('smtp_host');
                        $config['smtp_port'] = $this->CI->config->item('smtp_port');
                        $config['smtp_user'] = $this->CI->config->item('smtp_user');
                        $config['smtp_pass'] = $this->CI->config->item('smtp_pass');
                        $config['smtp_crypto'] = $this->CI->config->item('smtp_crypto');
                        $config['charset']  = $this->CI->config->item('smtp_crypto');
                        $config['wordwrap'] = true;

                        $microsoftClientId     = get_option('microsoft_mail_client_id');
                        $microsoftClientSecret = get_instance()->encryption->decrypt(get_option('microsoft_mail_client_secret'));
                        $tenantId              = get_option('microsoft_mail_azure_tenant_id');

                        $googleClientId     = get_option('google_mail_client_id');
                        $googleClientSecret = get_instance()->encryption->decrypt(get_option('google_mail_client_secret'));

                        if (!empty($microsoftClientId) && !empty($microsoftClientSecret) && $this->CI->config->item('protocol') == 'microsoft') {
                            $config['client_id']     = $microsoftClientId;
                            $config['client_secret'] = $microsoftClientSecret;
                            $config['tenant_id']     = $tenantId;
                            $config['refresh_token'] = get_option('microsoft_mail_refresh_token');
                        }

                        if (!empty($googleClientId) && !empty($googleClientSecret) && $this->CI->config->item('protocol') == 'google') {
                            $config['client_id']     = $googleClientId;
                            $config['client_secret'] = $googleClientSecret;
                            $config['refresh_token'] = get_option('google_mail_refresh_token');
                        }

                        $this->CI->email->initialize($config);
                    }
                } else {
                    $config['protocol'] = $this->CI->config->item('protocol');
                    $config['smtp_host'] = $this->CI->config->item('smtp_host');
                    $config['smtp_port'] = $this->CI->config->item('smtp_port');
                    $config['smtp_user'] = $this->CI->config->item('smtp_user');
                    $config['smtp_pass'] = $this->CI->config->item('smtp_pass');
                    $config['smtp_crypto'] = $this->CI->config->item('smtp_crypto');
                    $config['charset']  = $this->CI->config->item('smtp_crypto');
                    $config['wordwrap'] = true;

                    $microsoftClientId     = get_option('microsoft_mail_client_id');
                    $microsoftClientSecret = get_instance()->encryption->decrypt(get_option('microsoft_mail_client_secret'));
                    $tenantId              = get_option('microsoft_mail_azure_tenant_id');

                    $googleClientId     = get_option('google_mail_client_id');
                    $googleClientSecret = get_instance()->encryption->decrypt(get_option('google_mail_client_secret'));

                    if (!empty($microsoftClientId) && !empty($microsoftClientSecret) && $this->CI->config->item('protocol') == 'microsoft') {
                        $config['client_id']     = $microsoftClientId;
                        $config['client_secret'] = $microsoftClientSecret;
                        $config['tenant_id']     = $tenantId;
                        $config['refresh_token'] = get_option('microsoft_mail_refresh_token');
                    }

                    if (!empty($googleClientId) && !empty($googleClientSecret) && $this->CI->config->item('protocol') == 'google') {
                        $config['client_id']     = $googleClientId;
                        $config['client_secret'] = $googleClientSecret;
                        $config['refresh_token'] = get_option('google_mail_refresh_token');
                    }

                    $this->CI->email->initialize($config);
                }
            } else {
                $config['protocol'] = $this->CI->config->item('protocol');
                $config['smtp_host'] = $this->CI->config->item('smtp_host');
                $config['smtp_port'] = $this->CI->config->item('smtp_port');
                $config['smtp_user'] = $this->CI->config->item('smtp_user');
                $config['smtp_pass'] = $this->CI->config->item('smtp_pass');
                $config['smtp_crypto'] = $this->CI->config->item('smtp_crypto');
                $config['charset']  = $this->CI->config->item('smtp_crypto');
                $config['wordwrap'] = true;

                $microsoftClientId     = get_option('microsoft_mail_client_id');
                $microsoftClientSecret = get_instance()->encryption->decrypt(get_option('microsoft_mail_client_secret'));
                $tenantId              = get_option('microsoft_mail_azure_tenant_id');

                $googleClientId     = get_option('google_mail_client_id');
                $googleClientSecret = get_instance()->encryption->decrypt(get_option('google_mail_client_secret'));

                if (!empty($microsoftClientId) && !empty($microsoftClientSecret) && $this->CI->config->item('protocol') == 'microsoft') {
                    $config['client_id']     = $microsoftClientId;
                    $config['client_secret'] = $microsoftClientSecret;
                    $config['tenant_id']     = $tenantId;
                    $config['refresh_token'] = get_option('microsoft_mail_refresh_token');
                }

                if (!empty($googleClientId) && !empty($googleClientSecret) && $this->CI->config->item('protocol') == 'google') {
                    $config['client_id']     = $googleClientId;
                    $config['client_secret'] = $googleClientSecret;
                    $config['refresh_token'] = get_option('google_mail_refresh_token');
                }

                $this->CI->email->initialize($config);
            }

            if ($email->engine == 'codeigniter') {
                if ($email->attachments) {
                    $attachments = unserialize(base64_decode($email->attachments));
                    foreach ($attachments as $attachment) {
                        $this->_attachments[] = $attachment;
                    }
                }
                $this->_headers = $headers;

                if (array_key_exists('Reply-To', $this->_headers) && !empty($this->_headers['Reply-To'])) {
                    $this->_replyto_flag = true;
                }
            } else {
                if ($email->attachments) {
                    $attachments = unserialize(base64_decode($email->attachments));
                    foreach ($attachments as $attachment) {
                        $this->phpmailer->addStringAttachment($attachment[0], $attachment[1], 'base64', $attachment[4], $attachment[6]);
                    }
                }
                $this->from($headers['from'], $headers['fromName']);
                $this->subject($headers['subject']);
                if (isset($headers['replyTo'])) {
                    $replyTo = !empty($headers['replyTo']) ? explode(', ', $headers['replyTo']) : [];

                    foreach ($replyTo as $replyToEmail) {
                        $this->reply_to($replyToEmail);
                    }
                }
            }

            $this->set_newline(config_item('newline'));
            $this->set_crlf(config_item('crlf'));

            $this->to($recipients);
            $this->cc($cc);
            $this->bcc($bcc);

            $this->message($email->message);
            $this->set_alt_message($email->alt_message);

            $status = ($this->send(true) ? 'sent' : 'failed');
            $this->clear(true);

            if ($email->engine == 'codeigniter') {
                $this->_attachments = [];
            } else {
                $this->phpmailer->clearAttachments();
            }

            $this->clear(true);

            $this->CI->db->where('id', $email->id);
            $this->CI->db->set('status', $status);
            $this->CI->db->set('date', date('Y-m-d H:i:s'));
            $this->CI->db->update($this->email_queue_table);
        }
    }

    function string_between_two_string($str, $starting_word, $ending_word)
    {
        $subtring_start = strpos($str, $starting_word);
        if ($subtring_start > -1) {
            //Adding the strating index of the strating word to  
            //its length would give its ending index 
            $subtring_start += strlen($starting_word);
            //Length of our required sub string 
            $size = strpos($str, $ending_word, $subtring_start) - $subtring_start;
            // Return the substring from the index substring_start of length size  
            return substr($str, $subtring_start, $size);
        } else {
            return '';
        }
    }

    /**
     * Retry failed emails
     *
     * Resend failed or expired emails
     * @return void
     */
    public function retry_queue()
    {
        $expire      = (time() - (60 * 5));
        $date_expire = date('Y-m-d H:i:s', $expire);
        $this->CI->db->set('status', 'pending');
        $this->CI->db->where("(date < '{$date_expire}' AND status = 'sending')");
        $this->CI->db->or_where("status = 'failed'");
        $this->CI->db->update($this->email_queue_table);
        log_message('debug', 'Email queue retrying...');
    }

    /**
     * Will remove queue rows from database that are sent and are older then 1 week
     * This function will remove also pending rows that are not sent for 3 days, probably the user cron job is not working properly or the email is not
     * working properly, removing these rows will help hundreds of stuck emails to be sent at once when user configure cron job or email.
     * @return null
     */
    public function clean_up_old_queue()
    {
        $this->CI->db->query('DELETE FROM ' . $this->email_queue_table . ' WHERE (status = "sent" AND date < "' . date('Y-m-d H:i:s', strtotime('-1 week')) . '") OR (status="pending" AND date < "' . date('Y-m-d H:i:s', strtotime('-3 day')) . '")');
    }

    /**
     * Delete the given queued email
     *
     * @param  int $id
     *
     * @return void
     */
    public function delete_queued_email($id)
    {
        $this->CI->db->query('DELETE FROM ' . $this->email_queue_table . ' WHERE id=' . $id);
    }
}
