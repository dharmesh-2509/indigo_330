<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
  Module Name: Departments SMTP & IMAP
  Description: Default module for Departments SMTP & IMAP
  Version: 2.3.0
  Requires at least: 2.3.*
  Author: 119Next
  Author URI: https://119next.com
 */

/**
 * Departments Module
 */
define('DEPARTMENTS_MODULE_NAME', 'departments');

// Register language files, must be registered if the module is using languages
register_language_files(DEPARTMENTS_MODULE_NAME, [DEPARTMENTS_MODULE_NAME]);

// Register activation module hook
register_activation_hook(DEPARTMENTS_MODULE_NAME, 'departments_module_activation_hook');

hooks()->add_action('admin_init', 'departments_module_init_menu_items');
hooks()->add_filter('ticket_merge_fields', 'set_departments_smtp_in_ticket_merge_fields', 10, 2);
hooks()->add_filter('email_template_from_headers', 'set_departments_smtp_in_email_template_from_headers', 10, 2);
hooks()->add_action('before_cron_run', 'call_cron_run_for_departments_imap');
hooks()->add_filter('before_email_template_send', 'set_reply_to_email_for_departments_before_email_template_send', 10, 2);

$CI = &get_instance();
$CI->load->helper(DEPARTMENTS_MODULE_NAME . '/departments');

function departments_module_activation_hook()
{
  require_once __DIR__ . '/install.php';
}

function departments_module_init_menu_items()
{
  $CI = &get_instance();

  $CI->app_menu->add_setup_children_item('support', [
    'slug'     => 'smtps',
    'name'     => _l('menu_smtps'),
    'href'     => admin_url('departments/smtps'),
    'position' => 30,
    'badge'    => [],
  ]);
}

function set_departments_smtp_in_ticket_merge_fields($merge_fields, $ticket_data)
{
  $CI = &get_instance();
  $CI->load->model('departments_model');
  $CI->load->model(DEPARTMENTS_MODULE_NAME . '/smtp_model');
  $CI->load->library(DEPARTMENTS_MODULE_NAME . '/department_ticket');

  if (!empty($merge_fields) && !empty($ticket_data)) {
    if (isset($ticket_data['ticket'])) {
      $ticket = $ticket_data['ticket'];
      if (isset($ticket->department)) {
        $department = $CI->departments_model->get($ticket->department);
        $CI->department_ticket->setTicket($ticket);
        if ($department->smtp_id) {
          $smtp = $CI->smtp_model->get($department->smtp_id);
          $CI->department_ticket->setTicketSMTP($smtp);
          if ($smtp->smtp_email) {
            $CI->department_ticket->setReplyToEmail($smtp->smtp_email);
          }
          if (isset($smtp)) {
            if (isset($smtp->smtp_host) && isset($smtp->smtp_password) && (isset($smtp->smtp_username) || isset($smtp->smtp_email))) {
              $CI->load->library('email');
              $CI->email->clear(true);
              $config = [];
              $config['protocol'] = $smtp->email_protocol;
              $config['smtp_host'] = trim($smtp->smtp_host);
              $config['smtp_port'] = trim($smtp->smtp_port);
              if ($smtp->smtp_username == '') {
                $config['smtp_user'] = trim($smtp->smtp_email);
              } else {
                $config['smtp_user'] = trim($smtp->smtp_username);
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

              $reply_to_email = $CI->department_ticket->getReplyToEmail();

              if ($reply_to_email) {
                $config['reply_to'] = $reply_to_email;
              }

              $CI->email->initialize($config);
            }
          }
        }
      }
    }
  }

  return $merge_fields;
}

function set_departments_smtp_in_email_template_from_headers($data, $template)
{
  $CI = &get_instance();
  $CI->load->library(DEPARTMENTS_MODULE_NAME . '/department_ticket');
  $smtp = $CI->department_ticket->getTicketSMTP();

  if (isset($smtp) && !empty($smtp)) {
    if ($smtp->smtp_username == '') {
      $CI->email->from(trim($smtp->smtp_email));
      $data['fromemail'] = trim($smtp->smtp_email);
      $data['fromname'] = $smtp->smtp_name ? $smtp->smtp_name : '';
    } else {
      $data['fromemail'] = trim($smtp->smtp_username);
      $data['fromname'] = $smtp->smtp_name ? $smtp->smtp_name : '';
    }
  }

  return $data;
}

function set_reply_to_email_for_departments_before_email_template_send($hook_data)
{
  $CI = &get_instance();
  $CI->load->library(DEPARTMENTS_MODULE_NAME . '/department_ticket');
  $reply_to_email = $CI->department_ticket->getReplyToEmail();

  if ($reply_to_email) {
    $hook_data['template']->reply_to = $reply_to_email;
  }

  return $hook_data;
}

use app\services\imap\Imap;
use Ddeboer\Imap\SearchExpression;
use Ddeboer\Imap\Search\Flag\Unseen;
use app\services\imap\ConnectionErrorException;
use Ddeboer\Imap\Exception\UnexpectedEncodingException;
use Ddeboer\Imap\Exception\UnsupportedCharsetException;
use Ddeboer\Imap\Exception\MessageDoesNotExistException;

function call_cron_run_for_departments_imap()
{
  ini_set('max_execution_time', -1);
  ini_set('memory_limit', -1);
  set_time_limit(0);

  require_once APP_MODULES_PATH . DEPARTMENTS_MODULE_NAME . '/third_party/Zend/Mail/Protocol/Imap.php';
  require_once APP_MODULES_PATH . DEPARTMENTS_MODULE_NAME . '/third_party/Zend/Mail/Storage/Imap.php';

  $CI = &get_instance();

  $CI->db->where('host !=', '');
  $CI->db->where('email !=', '');
  $departments = $CI->db->get(db_prefix() . 'departments')->result_array();

  if (!empty($departments)) {
    foreach ($departments as $department) {
      if ($department['imap_protocol'] == 'google' || $department['imap_protocol'] == 'microsoft') {
        if ($department['imap_protocol'] == 'google') {
          if (empty($department['google_mail_client_id']) || empty($department['google_mail_client_secret']) || empty($department['google_mail_refresh_token'])) {
            continue;
          }

          $google_mail_client_secret = $CI->encryption->decrypt($department['google_mail_client_secret']);

          if (!$google_mail_client_secret) {
            log_activity('Failed to decrypt department client secret, navigate to Setup->Support->Departments and re-add the client secret for ' . $department['email'] . ' department');

            continue;
          }

          $client_id = $department['google_mail_client_id'];
          $client_secret = $CI->encryption->decrypt($department['google_mail_client_secret']);
          $refresh_token = $department['google_mail_refresh_token'];

          $access_token = get_google_oauth_access_token($client_id, $client_secret, $refresh_token);

          if ($access_token['status'] == 0) {
            log_activity('Token expired. Please re-authenticate for ' . $department['email'] . ' department');

            continue;
          }

          $email = $department['email'];

          $imap = new Zend_Mail_Protocol_Imap('imap.gmail.com', '993', true);
        } elseif ($department['imap_protocol'] == 'microsoft') {
          if (empty($department['microsoft_mail_client_id']) || empty($department['microsoft_mail_client_secret']) || empty($department['microsoft_mail_azure_tenant_id']) || empty($department['microsoft_mail_refresh_token'])) {
            continue;
          }

          $microsoft_mail_client_secret = $CI->encryption->decrypt($department['microsoft_mail_client_secret']);

          if (!$microsoft_mail_client_secret) {
            log_activity('Failed to decrypt department client secret, navigate to Setup->Support->Departments and re-add the client secret for ' . $department['email'] . ' department');

            continue;
          }

          $client_id = $department['microsoft_mail_client_id'];
          $client_secret = $CI->encryption->decrypt($department['microsoft_mail_client_secret']);
          $tenant_id = $department['microsoft_mail_azure_tenant_id'];
          $refresh_token = $department['microsoft_mail_refresh_token'];

          $access_token = get_microsoft_oauth_access_token($client_id, $client_secret, $tenant_id, $refresh_token);

          if ($access_token['status'] == 0) {
            log_activity('Token expired. Please re-authenticate for ' . $department['email'] . ' department');

            continue;
          }

          $email = $department['email'];

          $imap = new Zend_Mail_Protocol_Imap('outlook.office365.com', '993', true);
        }

        if (oauth2Authenticate($imap, $email, $access_token['access_token'])) {
          $storage = new Zend_Mail_Storage_Imap($imap);
          $storage->selectFolder(empty($department['folder']) ? 'INBOX' : $department['folder']);

          $messagesIds = $storage->getUnSeenMessagesIds();
          if (!empty($messagesIds)) {
            foreach ($messagesIds as $messagesId) {
              $message = $storage->getMessage($messagesId);

              $from_name_email = utf8_encode($message->getHeader('from'));
              $from_name_email = trim($from_name_email, '<>');
              $email_position = strpos($from_name_email, '<');
              $from_name = trim(substr($from_name_email, 0, $email_position));
              $from_email = trim(substr($from_name_email, $email_position + 1), '<>');

              $to_name = utf8_encode(htmlentities($message->getHeader('to')));
              $date = utf8_encode(htmlentities(date("Y-m-d H:s", strtotime($message->getHeader('date')))));
              $subject = utf8_encode($message->getHeader('subject'));

              if (isset($message->cc)) {
                $cc_emails = $message->getHeader('cc');
              }

              $data['attachments'] = [];

              $count = $message->countParts();

              for ($i = 1; $i <= $count; $i++) {
                if ($message->isMultipart()) {
                  $part = $message->getPart($i);
                  if ($part->headerExists('content-type')) {
                    if ($part->headerExists('content-disposition')) {
                      // Get the attacment file name
                      $fileName = $part->getHeader('content-disposition');

                      // Get the attachement and decode
                      $attachment = base64_decode($part->getContent());

                      $pattern = '/filename="([^"]+)"/';
                      preg_match($pattern, $fileName, $matches);
                      $file_name = $matches[1];

                      $data['attachments'][] = [
                        'filename' => $file_name,
                        'data'     => $attachment,
                      ];
                    } else {
                      $contentType = $part->getHeader('content-type');
                      if (strpos($contentType, 'text/plain') !== false) {
                        // Get the plain text part
                        $message_content = $part->getContent();
                      } elseif (strpos($contentType, 'multipart/alternative') !== false) {
                        // Get the multipart text part
                        $body_text = $part->getContent();
                        preg_match('/Content-Type:.*?[\r\n]+([\s\S]*?)--/', $body_text, $matches);
                        $message_content = $matches[1];
                      }
                    }
                  }
                } else {
                  $part = $message->getPart(1);
                  if ($part->headerExists('content-type')) {
                    $contentType = $part->getHeader('content-type');
                    if (strpos($contentType, 'text/plain') !== false) {
                      // Get the plain text part
                      $message_content = $part->getContent();
                    }
                  }
                }
              }

              $body = prepare_imap_email_body_html($message_content);

              if (empty($body)) {
                $body = 'No message found';
              }

              if (class_exists('EmailReplyParser\EmailReplyParser') && get_option('ticket_import_reply_only') === '1' && (mb_substr_count($subject, 'FWD:') == 0 && mb_substr_count($subject, 'FW:') == 0)) {
                $parsedBody = \EmailReplyParser\EmailReplyParser::parseReply(
                  prepare_imap_email_body_html($body)
                );

                $parsedBody = trim($parsedBody);

                // For some emails this is causing an issue and not returning the email, instead is returning empty string
                // In this case, only use parsed email reply if not empty
                if (!empty($parsedBody)) {
                  $body = $parsedBody;
                }
              }

              $data['subject'] = $subject;
              $data['body']    = $body;
              $data['to'] = [];
              $data['cc'] = [];
              $data['to'][] = $department['email'];

              if (isset($cc_emails)) {
                $cc_array = explode(',', $cc_emails);
                if (!empty($cc_array)) {
                  foreach ($cc_array as $cc) {
                    $data['to'][] = $cc;
                    $data['cc'][] = $cc;
                  }
                }
              }

              $data['to']  = implode(',', $data['to']);
              $fromAddress = null;
              $fromName    = null;

              if ($from_name) {
                $fromName    = $from_name;
              }
              if ($from_email) {
                $fromAddress = $from_email;
              }

              if (hooks()->apply_filters('imap_fetch_from_email_by_reply_to_header', true)) {
                if ($message->headerExists('Reply-To')) {
                  $replyTo = $message->getHeader('Reply-To');
                  if (isset($replyTo)) {
                    $fromAddress = $replyTo;
                    $fromName    = $from_name;
                  }
                }
              }

              if (is_null($fromAddress)) {
                $storage->setFlags($messagesId, array('\Seen'));

                continue;
              }

              $data['email']    = $fromAddress;
              $data['fromname'] = $fromName;

              $data = hooks()->apply_filters('imap_auto_import_ticket_data', $data, $message);

              try {
                $status = $CI->tickets_model->insert_piped_ticket($data);

                if ($status == 'Ticket Imported Successfully' || $status == 'Ticket Reply Imported Successfully') {
                  if ($department['delete_after_import'] == 0) {
                    $storage->setFlags($messagesId, array('\Seen'));
                  } else {
                    $storage->removeMessage($messagesId);
                  }
                } else {
                  // Set unseen message in all cases to prevent looping throught the message again
                  $storage->setFlags($messagesId, array('\Seen'));
                }
              } catch (\Exception $e) {
                // Set unseen message in all cases to prevent looping throught the message again
                $storage->setFlags($messagesId, array('\Seen'));
              }
            }
          }

          $imap->logout();
        } else {
          log_activity('Failed to connect to IMAP auto importing tickets for department ' . $department['email'] . '.');
        }
      } else {
        if (empty($department['password'])) {
          continue;
        }

        $password = $CI->encryption->decrypt($department['password']);

        if (!$password) {
          log_activity('Failed to decrypt department password, navigate to Setup->Support->Departments and re-add the password for ' . $department['email'] . ' department');

          continue;
        }

        $imap = new Imap(
          !empty($department['imap_username']) ? $department['imap_username'] : $department['email'],
          $password,
          $department['host'],
          $department['encryption']
        );

        try {
          $connection = $imap->testConnection();
        } catch (ConnectionErrorException $e) {
          log_activity('Failed to connect to IMAP auto importing tickets for department ' . $department['email'] . '.');

          continue;
        }

        $mailbox = $connection->getMailbox(
          empty($department['folder']) ? 'INBOX' : $department['folder']
        );

        $search = new SearchExpression();
        $search->addCondition(new Unseen);

        $messages = $mailbox->getMessages($search);

        $CI->load->model('tickets_model');

        foreach ($messages as $message) {
          try {
            $body = $message->getBodyHtml() ?? $message->getBodyText();
            // Some mail clients for the text/plain part add only Not set
            // this is bad practice instead of leaving the text/pain part empty
            // In this case, if it's Not set, we will use the HTML of the message
            if ($body == 'Not set') {
              $body = $message->getBodyHtml();
            }

            if (empty($body)) {
              $body = 'No message found';
            }

            if (
              class_exists('EmailReplyParser\EmailReplyParser')
              && get_option('ticket_import_reply_only') === '1'
              && (mb_substr_count($message->getSubject(), 'FWD:') == 0 && mb_substr_count($message->getSubject(), 'FW:') == 0)
            ) {
              $parsedBody = \EmailReplyParser\EmailReplyParser::parseReply(
                prepare_imap_email_body_html_for_department($body)
              );

              $parsedBody = trim($parsedBody);

              // For some emails this is causing an issue and not returning the email, instead is returning empty string
              // In this case, only use parsed email reply if not empty
              if (!empty($parsedBody)) {
                $body = $parsedBody;
              }
            }

            $body                = prepare_imap_email_body_html_for_department($body);
            $data['attachments'] = [];

            foreach ($message->getAttachments() as $attachment) {
              $data['attachments'][] = [
                'filename' => $attachment->getFilename(),
                'data'     => $attachment->getDecodedContent(),
              ];
            }

            $data['subject'] = $message->getSubject();
            $data['body']    = $body;

            $data['to'] = [];
            $data['cc'] = [];
            // To is the department name
            $data['to'][] = $department['email'];

            // Check for CC
            if (count($message->getCc()) > 0) {
              foreach ($message->getCc() as $recipient) {
                $data['to'][] = $recipient->getAddress();
                $data['cc'][] = $recipient->getAddress();
              }
            }

            $data['to']  = implode(',', $data['to']);
            $fromAddress = null;
            $fromName    = null;

            if ($message->getFrom()) {
              $fromAddress = $message->getFrom()->getAddress();
              $fromName    = $message->getFrom()->getName();
            }

            if (hooks()->apply_filters('imap_fetch_from_email_by_reply_to_header', true)) {
              $replyTo = $message->getReplyTo();

              if (count($replyTo) === 1) {
                $fromAddress = $replyTo[0]->getAddress();
                $fromName    = $replyTo[0]->getName() ?? $fromName;
              }
            }

            /**
             * Check the the fromAddress is null, perhaps invalid address?
             * @see https://github.com/ddeboer/imap/issues/370
             */
            if (is_null($fromAddress)) {
              $message->markAsSeen();

              continue;
            }

            $data['email']    = $fromAddress;
            $data['fromname'] = $fromName;

            $data = hooks()->apply_filters('imap_auto_import_ticket_data', $data, $message);

            try {
              $status = $CI->tickets_model->insert_piped_ticket($data);

              if ($status == 'Ticket Imported Successfully' || $status == 'Ticket Reply Imported Successfully') {
                if ($department['delete_after_import'] == 0) {
                  $message->markAsSeen();
                } else {
                  $message->delete();
                  $connection->expunge();
                }
              } else {
                // Set unseen message in all cases to prevent looping throught the message again
                $message->markAsSeen();
              }
            } catch (\Exception $e) {
              // Set unseen message in all cases to prevent looping throught the message again
              $message->markAsSeen();
            }
          } catch (MessageDoesNotExistException $e) {
            continue;
          } catch (UnexpectedEncodingException | UnsupportedCharsetException $e) {
            log_activity('Failed to auto importing tickets for department ' . $department['email'] . '. Error:' . $e->getMessage());
            $message->markAsSeen();

            continue;
          }
        }
      }
    }
  }
}
