<?php

/**
 * Aliases for League Provider Classes
 * Make sure you have added these to your composer.json and run `composer install`
 * Plenty to choose from here:
 * @see http://oauth2-client.thephpleague.com/providers/thirdparty/
 */

use Greew\OAuth2\Client\Provider\Azure;
//@see https://github.com/greew/oauth2-azure-provider
use Stevenmaguire\OAuth2\Client\Provider\Microsoft;

class Imap_oauth_microsoft extends AdminController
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
                if (!empty($smtp) && $smtp['microsoft_mail_refresh_token'] != '') {
                    $microsoft_mail_refresh_token = $smtp['microsoft_mail_refresh_token'];

                    $access_token = get_microsoft_oauth_access_token($smtp['microsoft_mail_client_id'], $this->encryption->decrypt($smtp['microsoft_mail_client_secret']), $smtp['microsoft_mail_azure_tenant_id'], $smtp['microsoft_mail_refresh_token']);

                    if ($access_token['status'] == 1 && $access_token['access_token'] != '') {
                        $this->db->where('departmentid', $id);
                        $this->db->update(db_prefix() . 'departments', ['microsoft_mail_refresh_token' => $microsoft_mail_refresh_token]);

                        redirect(admin_url('departments'));
                    }
                }

                $providerName = 'Microsoft';
                $clientId     = $imap->microsoft_mail_client_id;
                $clientSecret = $this->encryption->decrypt($imap->microsoft_mail_client_secret);
                $tenantId     = $imap->microsoft_mail_azure_tenant_id;

                if (!$clientId && !$clientSecret) {
                    die('Add client ID and Client Secret in settings.');
                }

                if ($tenantId) {
                    $providerName = 'Azure';
                }

                $redirectUri = admin_url('departments/imap_oauth_microsoft/token');

                $params = [
                    'clientId'     => $clientId,
                    'clientSecret' => $clientSecret,
                    'redirectUri'  => $redirectUri,
                    'accessType'   => 'offline',
                ];

                $options  = [];
                $provider = null;

                switch ($providerName) {
                    case 'Microsoft':
                        $provider = new Microsoft($params);
                        $options  = [
                            'scope' => [
                                'wl.imap',
                                'wl.offline_access',
                            ],
                        ];
                        break;
                    case 'Azure':
                        $params['tenantId'] = $tenantId;
                        $provider = new Azure($params);
                        $options  = [
                            'scope' => [
                                'https://outlook.office.com/SMTP.Send',
                                'offline_access',
                            ],
                        ];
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
                    $this->db->where('departmentid', $id);
                    $this->db->update(db_prefix() . 'departments', ['microsoft_mail_refresh_token' => $token->getRefreshToken()]);

                    $this->db->where('smtp_email', $imap->email);
                    $this->db->update(db_prefix() . 'smtps', ['microsoft_mail_refresh_token' => $token->getRefreshToken()]);
                } catch (Exception $e) {
                    set_alert('danger', $e->getMessage());
                }

                redirect(admin_url('departments'));
            }
        }
    }
}
