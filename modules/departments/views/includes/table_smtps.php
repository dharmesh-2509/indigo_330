<?php

defined('BASEPATH') or exit('No direct script access allowed');

$aColumns = [
    'id',
    'smtp_name',
    'smtp_email',
];

$sIndexColumn = 'id';

$sTable       = db_prefix() . 'smtps';

$result  = data_tables_init($aColumns, $sIndexColumn, $sTable, [], [], [
    'mail_engine',
    'email_protocol',
    'smtp_encryption',
    'smtp_host',
    'smtp_port',
    'smtp_username',
    'smtp_password',
    'smtp_email_charset',
    'microsoft_mail_client_id',
    'microsoft_mail_client_secret',
    'microsoft_mail_azure_tenant_id',
    'google_mail_client_id',
    'google_mail_client_secret'
]);

$output  = $result['output'];

$rResult = $result['rResult'];

foreach ($rResult as $aRow) {
    $row = [];

    for ($i = 0; $i < count($aColumns); $i++) {

        $_data = $aRow[$aColumns[$i]];

        if ($aColumns[$i] == 'smtp_name') {
            $_data = '<a href="#" onclick="edit_smtp(this,' . $aRow['id'] . '); return false" data-smtp_name="' . $aRow['smtp_name'] . '" data-email_protocol="' . $aRow['email_protocol'] . '"data-mail_engine="' . $aRow['mail_engine'] . '"data-smtp_encryption="' . $aRow['smtp_encryption'] . '"data-smtp_host="' . $aRow['smtp_host'] . '"data-smtp_port="' . $aRow['smtp_port'] . '"data-smtp_email="' . $aRow['smtp_email'] . '"data-smtp_username="' . $aRow['smtp_username'] . '"data-smtp_password="' . get_instance()->encryption->decrypt($aRow['smtp_password']) . '"data-smtp_email_charset="' . $aRow['smtp_email_charset'] . '"data-microsoft_mail_client_id="' . $aRow['microsoft_mail_client_id'] . '"data-microsoft_mail_client_secret="' . get_instance()->encryption->decrypt($aRow['microsoft_mail_client_secret']) . '"data-microsoft_mail_azure_tenant_id="' . $aRow['microsoft_mail_azure_tenant_id'] . '"data-google_mail_client_id="' . $aRow['google_mail_client_id'] . '"data-google_mail_client_secret="' . get_instance()->encryption->decrypt($aRow['google_mail_client_secret']) . '">' . $_data . '</a>';
        }

        $row[] = $_data;
    }

    $options = '<div class="tw-flex tw-items-center tw-space-x-3">';
    $options .= '<a href="javascript:void(0)" class="tw-text-neutral-500 hover:tw-text-neutral-700 focus:tw-text-neutral-700" ' . _attributes_to_string([
        'onclick' => 'edit_smtp(this,' . $aRow['id'] . '); return false', 'data-smtp_name' => $aRow['smtp_name'], 'data-email_protocol' => $aRow['email_protocol'], 'data-mail_engine' => $aRow['mail_engine'], 'data-smtp_encryption' => $aRow['smtp_encryption'], 'data-smtp_host' => $aRow['smtp_host'], 'data-smtp_port' => $aRow['smtp_port'], 'data-smtp_email' => $aRow['smtp_email'], 'data-smtp_username' => $aRow['smtp_username'], 'data-smtp_password' => get_instance()->encryption->decrypt($aRow['smtp_password']), 'data-smtp_email_charset' => $aRow['smtp_email_charset'], 'data-microsoft_mail_client_id' => $aRow['microsoft_mail_client_id'], 'data-microsoft_mail_client_secret' => get_instance()->encryption->decrypt($aRow['microsoft_mail_client_secret']), 'data-microsoft_mail_azure_tenant_id' => $aRow['microsoft_mail_azure_tenant_id'], 'data-google_mail_client_id' => $aRow['google_mail_client_id'], 'data-google_mail_client_secret' => get_instance()->encryption->decrypt($aRow['google_mail_client_secret'])
    ]) . '>
        <i class="fa-regular fa-pen-to-square fa-lg"></i>
    </a>';

    $options .= '<a href="' . admin_url('departments/delete_smtp/' . $aRow['id']) . '"
    class="tw-mt-px tw-text-neutral-500 hover:tw-text-neutral-700 focus:tw-text-neutral-700 _delete">
        <i class="fa-regular fa-trash-can fa-lg"></i>
    </a>';

    $options .= '</div>';

    $row[] = $options;

    $output['aaData'][] = $row;
}
