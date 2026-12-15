<?php

/**
 * Aliases for League Provider Classes
 * Make sure you have added these to your composer.json and run `composer install`
 * Plenty to choose from here:
 * @see http://oauth2-client.thephpleague.com/providers/thirdparty/
 */
//@see https://github.com/thephpleague/oauth2-google
use League\OAuth2\Client\Provider\Google;

class Imap_oauth_google extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('smtp_model');
    }

    public function token()
    {
        if (isset($_GET['imapid'])) {
            $id = $_GET['imapid'];
        } elseif ($this->session->userdata('imapid')) {
            $id = $this->session->userdata('imapid');
        }

        if ($id) {
            $imap = $this->smtp_model->get_imap($id);
            if (isset($imap)) {
                $smtp = $this->smtp_model->imap_email_exists_in_smtp($imap->email);
                if (!empty($smtp) && $smtp['google_mail_refresh_token'] != '') {
                    $google_mail_refresh_token = $smtp['google_mail_refresh_token'];

                    $access_token = get_google_oauth_access_token($smtp['google_mail_client_id'], $this->encryption->decrypt($smtp['google_mail_client_secret']), $smtp['google_mail_refresh_token']);

                    if ($access_token['status'] == 1 && $access_token['access_token'] != '') {
                        $this->db->where('departmentid', $id);
                        $this->db->update(db_prefix() . 'departments', ['google_mail_refresh_token' => $google_mail_refresh_token]);

                        redirect(admin_url('departments'));
                    }
                }

                $providerName = 'Google';
                $clientId     = $imap->google_mail_client_id;
                $clientSecret = $this->encryption->decrypt($imap->google_mail_client_secret);

                if (!$clientId && !$clientSecret) {
                    die('Add client ID and Client Secret in settings.');
                }

                $redirectUri = admin_url('departments/imap_oauth_google/token');

                $params = [
                    'clientId'      => $clientId,
                    'clientSecret'  => $clientSecret,
                    'redirectUri'   => $redirectUri,
                    'accessType'    => 'offline',
                ];

                $options  = [];
                $provider = null;

                switch ($providerName) {
                    case 'Google':
                        $provider = new Google($params);
                        $options = ['scope' => ['https://mail.google.com/']];
                        break;
                }

                if (null === $provider) {
                    exit('Provider missing');
                }

                if (!isset($_GET['code'])) {
                    //If we don't have an authorization code then get one
                    $authUrl = $provider->getAuthorizationUrl($options);
                    $this->session->set_userdata(['oauth2state' => $provider->getState()]);
                    $this->session->set_userdata(['imapid' => $id]);
                    header('Location: ' . $authUrl);
                    exit;
                    //Check given state against previously stored one to mitigate CSRF attack
                } elseif (empty($_GET['state']) || ($_GET['state'] !== $this->session->userdata('oauth2state'))) {
                    $this->session->unset_userdata('oauth2state');
                    $this->session->unset_userdata('imapid');
                    exit('Invalid state');
                }

                try {
                    //Try to get an access token (using the authorization code grant)
                    $token = $provider->getAccessToken(
                        'authorization_code',
                        [
                            'code' => $_GET['code'],
                        ]
                    );

                    //Use this to interact with an API on the users behalf
                    //Use this to get a new access token if the old one expires
                    if ($refreshToken = $token->getRefreshToken()) {
                        $this->db->where('departmentid', $id);
                        $this->db->update(db_prefix() . 'departments', ['google_mail_refresh_token' => $refreshToken]);

                        $this->db->where('smtp_email', $imap->email);
                        $this->db->update(db_prefix() . 'smtps', ['google_mail_refresh_token' => $refreshToken]);
                    }
                } catch (Exception $e) {
                    set_alert('warning', $e->getMessage());
                }

                redirect(admin_url('departments'));
            }
        }
    }
}
