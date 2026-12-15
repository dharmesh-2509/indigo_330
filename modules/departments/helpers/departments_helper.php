<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Given an open IMAP connection, attempts to authenticate with OAuth2.
 *
 * $imap is an open IMAP connection.
 * $email is a Gmail address.
 * $accessToken is a valid OAuth 2.0 access token for the given email address.
 *
 * Returns true on successful authentication, false otherwise.
 */
function oauth2Authenticate($imap, $email, $accessToken)
{
    $authenticateParams = array(
        'XOAUTH2',
        constructAuthString($email, $accessToken)
    );
    $imap->sendRequest('AUTHENTICATE', $authenticateParams);
    while (true) {
        $response = "";
        $is_plus = $imap->readLine($response, '+', true);
        if ($is_plus) {
            error_log("got an extra server challenge: $response");
            // Send empty client response.
            $imap->sendRequest('');
        } else {
            if (
                preg_match('/^NO /i', $response) ||
                preg_match('/^BAD /i', $response)
            ) {
                error_log("got failure response: $response");
                return false;
            } else if (preg_match("/^OK /i", $response)) {
                return true;
            } else {
                // Some untagged response, such as CAPABILITY
            }
        }
    }
}

/**
 * Builds an OAuth2 authentication string for the given email address and access
 * token.
 */
function constructAuthString($email, $accessToken)
{
    return base64_encode("user=$email\1auth=Bearer $accessToken\1\1");
}

/**
 * Given an open and authenticated IMAP connection, displays some basic info
 * about the INBOX folder.
 */
function showInbox($imap)
{
    /**
     * Print the INBOX message count and the subject of all messages
     * in the INBOX
     */
    $storage = new Zend_Mail_Storage_Imap($imap);

    /**
     * Retrieve first 5 messages.  If retrieving more, you'll want
     * to directly use Zend_Mail_Protocol_Imap and do a batch retrieval,
     * plus retrieve only the headers
     */
    for ($i = 1; $i <= $storage->countMessages() && $i <= 5; $i++) {
        echo htmlentities($storage->getMessage($i)->subject);
    }
}

function get_google_oauth_access_token($client_id, $client_secret, $refresh_token)
{
    $url = 'https://oauth2.googleapis.com/token';

    $post_data = [
        'client_id' => $client_id,
        'client_secret' => $client_secret,
        'refresh_token' => $refresh_token,
        'grant_type' => 'refresh_token',
    ];


    $options = [
        'http' => [
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'method' => 'POST',
            'content' => http_build_query($post_data),
        ],
    ];

    $context = stream_context_create($options);
    $response = file_get_contents($url, false, $context);

    if ($response === false) {
        $__response['status'] = 0;
        // die('Error getting OAuth token');
    }

    $response_data = json_decode($response, true);

    if (json_last_error() != JSON_ERROR_NONE) {
        $__response['status'] = 0;
        // die('Error decoding JSON response');
    }

    if ($response_data['access_token']) {
        $__response['status'] = 1;
        $__response['access_token'] = $response_data['access_token'];
    }

    return $__response;
}

function get_microsoft_oauth_access_token($client_id, $client_secret, $tenant_id, $refresh_token)
{
    $url = "https://login.microsoftonline.com/$tenant_id/oauth2/token";

    $postData = [
        'client_id' => $client_id,
        'client_secret' => $client_secret,
        'refresh_token' => $refresh_token,
        'grant_type' => 'refresh_token',
        'resource' => 'https://graph.microsoft.com',
    ];

    $options = [
        'http' => [
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'method' => 'POST',
            'content' => http_build_query($postData),
        ],
    ];

    $context = stream_context_create($options);
    $response = file_get_contents($url, false, $context);

    if ($response === false) {
        $__response['status'] = 0;
        // die('Error getting OAuth token');
    }

    $response_data = json_decode($response, true);

    if (json_last_error() != JSON_ERROR_NONE) {
        $__response['status'] = 0;
        // die('Error decoding JSON response');
    }

    if ($response_data['access_token']) {
        $__response['status'] = 1;
        $__response['access_token'] = $response_data['access_token'];
    }

    return $__response;
}

function prepare_imap_email_body_html_for_department($body)
{
    $CI = &get_instance();

    // Trim message
    $body = trim($body);
    $body = str_replace('&nbsp;', ' ', $body);
    // Remove html tags - strips inline styles also
    $body = trim(strip_html_tags($body, '<br/>, <br>, <a>'));
    // Once again do security
    $body = $CI->security->xss_clean($body);
    // Remove duplicate new lines
    $body = preg_replace("/[\r\n]+/", "\n", $body);
    // new lines with <br />
    $body = preg_replace('/\n(\s*\n)+/', '<br />', $body);
    $body = preg_replace('/\n/', '<br>', $body);

    return $body;
}

function get_department_details($id)
{
    $CI = &get_instance();
    $CI->db->where('departmentid', $id);
    return $CI->db->get(db_prefix() . 'departments')->row();
}

function get_smtp_details($id)
{
    $CI = &get_instance();
    $CI->db->where('id', $id);
    $smtp = $CI->db->get(db_prefix() . 'smtps')->row();
    if (isset($smtp)) {
        return $smtp;
    }
    return false;
}

function prepare_imap_email_body_html($body)
{
    $CI = &get_instance();
    $CI->load->helper('func');
    // Trim message
    $body = trim($body);
    $body = str_replace('&nbsp;', ' ', $body);
    // Remove html tags - strips inline styles also
    $body = trim(strip_html_tags($body, '<br/>, <br>, <a>'));
    // Once again do security
    $body = $CI->security->xss_clean($body);
    // Remove duplicate new lines
    $body = preg_replace("/[\r\n]+/", "\n", $body);
    // new lines with <br />
    $body = preg_replace('/\n(\s*\n)+/', '<br />', $body);
    $body = preg_replace('/\n/', '<br>', $body);

    return $body;
}
