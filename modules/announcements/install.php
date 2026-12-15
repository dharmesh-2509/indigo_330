<?php defined('BASEPATH') or exit('No direct script access allowed');

$CI = &get_instance();

if (!$CI->db->field_exists('from_customer_admins', db_prefix() . 'announcements')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'announcements` ADD `from_customer_admins` TINYINT(1) NULL DEFAULT "0" AFTER `userid`;');
}

//============================================= my_alerts.php
$my_alerts_path = APPPATH . 'views/themes/' . get_option('clients_default_theme') . '/template_parts/my_alerts.php';
$module_my_alerts_path = module_dir_path(ANNOUNCEMENTS_MODULE_NAME) . 'system_changes/themes/my_alerts.php';
if (!file_exists($my_alerts_path)) {
    copy($module_my_alerts_path, $my_alerts_path);
}