<?php defined('BASEPATH') or exit('No direct script access allowed');

$CI = &get_instance();

if (!$CI->db->field_exists('department_id', db_prefix() . 'clients')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'clients` ADD `department_id` INT(11) NULL DEFAULT "0";');
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'clients` ADD INDEX(`department_id`);');
}

if (!$CI->db->field_exists('department_id', db_prefix() . 'services')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'services` ADD `department_id` INT(11) NULL DEFAULT "0";');
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'services` ADD INDEX(`department_id`);');
}

if (!$CI->db->field_exists('sub_service', db_prefix() . 'tickets')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'tickets` ADD `sub_service` INT(11) NULL DEFAULT "0" AFTER `service`;');
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'tickets` ADD INDEX(`sub_service`);');
}

if (!$CI->db->table_exists(db_prefix() . 'sub_services')) {
    $CI->db->query('CREATE TABLE `' . db_prefix() . 'sub_services` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `service_id` INT(11) NULL DEFAULT "0",
    `name` VARCHAR(50) NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    INDEX(`service_id`));');
}

if ($CI->db->field_exists('department_id', db_prefix() . 'services')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'services` CHANGE `department_id` `department_id` VARCHAR(255) NULL DEFAULT NULL;');
}

if (!$CI->db->table_exists(db_prefix() . 'tickets_channel_type')) {
    $CI->db->query('CREATE TABLE `' . db_prefix() . 'tickets_channel_type` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `name` varchar(255) NOT NULL,
    PRIMARY KEY (`id`));');

    $CI->db->query(
        'INSERT INTO `' . db_prefix() . 'tickets_channel_type` (id, name)
        VALUES
        ("1", "Phone"), 
        ("2", "Email"),
        ("3", "Social Media"),
        ("4", "WhatsApp"),
        ("5", "SMS"),
        ("6", "Web Form"),
        ("7", "Web Chat"),
        ("8", "Website"),
        ("9", "APP"),
        ("10", "Portal");'
    );
}

if (!$CI->db->field_exists('channel_type_id', db_prefix() . 'tickets')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'tickets` ADD `channel_type_id` INT(11) NULL DEFAULT "0";');
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'tickets` ADD INDEX(`channel_type_id`);');
}

if (!$CI->db->table_exists(db_prefix() . 'tickets_activity_log')) {
    $CI->db->query('CREATE TABLE `' . db_prefix() . 'tickets_activity_log` (
    `id` INT(255) NOT NULL AUTO_INCREMENT,
    `ticket_id` INT(255) DEFAULT "0",
    `status_id` INT(11) DEFAULT "0",
    `staff_id` INT(11) DEFAULT "0",
    `contact_id` INT(11) DEFAULT "0",
    `date` DATETIME DEFAULT NULL,
    `description` MEDIUMTEXT,
    PRIMARY KEY (`id`),
    KEY `ticket_id` (`ticket_id`),
    KEY `status_id` (`status_id`),
    KEY `staff_id` (`staff_id`),
    KEY `contact_id` (`contact_id`));');
}

if (!$CI->db->table_exists(db_prefix() . 'tickets_report')) {
    $CI->db->query('CREATE TABLE `' . db_prefix() . 'tickets_report` (
    `id` INT(255) NOT NULL AUTO_INCREMENT,
    `user_email` VARCHAR(100) NULL DEFAULT NULL,
    `filter_data` LONGTEXT NULL DEFAULT NULL,
    `file_name` VARCHAR(255) NULL DEFAULT NULL,  
    `file_path` VARCHAR(255) NULL DEFAULT NULL,
    `status` INT(10) NULL DEFAULT NULL,
    `created_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`));');
}

if (!$CI->db->field_exists('company_logo', db_prefix() . 'clients')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "clients` ADD `company_logo` VARCHAR(255) NULL DEFAULT NULL;");
}

if (!$CI->db->field_exists('survey', db_prefix() . 'services')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'services` ADD `survey` VARCHAR(255) NULL DEFAULT NULL;');
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'services` ADD INDEX(`survey`);');
}

if (!$CI->db->table_exists(db_prefix() . 'ticket_surveys')) {
    $CI->db->query('CREATE TABLE `' . db_prefix() . 'ticket_surveys` (
    `id` INT(255) NOT NULL AUTO_INCREMENT,
    `ticket_id` INT(255) NULL DEFAULT "0",
    `survey_id` INT(255) NULL DEFAULT "0",
    `selected` TINYINT(1) NULL DEFAULT "0",
    `survey_status` INT(255) NULL DEFAULT "0",
    `complete_date` DATETIME NULL DEFAULT NULL,
    `survey_result_id` INT(255) NULL DEFAULT "0",
    `created_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `ticket_id` (`ticket_id`),
    KEY `survey_id` (`survey_id`),
    KEY `survey_result_id` (`survey_result_id`));');
}

create_email_template(
    'Survey - {survey_name}',
    '<p><span style="font-size: 12pt;">Hi {contact_name}</span><br><br>
    <span style="font-size: 12pt;">Please take a moment to complete our short survey.</span><br><br>
    <span>Survey: {survey_link}.</span></p>',
    'ticket_survey',
    'Ticket Survey (Sent To Contact)',
    'ticket-survey-sent-to-contact'
);

if (!$CI->db->field_exists('reference', db_prefix() . 'tickets')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "tickets` ADD `reference` VARCHAR(255) NULL DEFAULT NULL AFTER `channel_type_id`;");
}

if (!$CI->db->table_exists(db_prefix() . 'ticket_department_email')) {
    $CI->db->query('CREATE TABLE `' . db_prefix() . 'ticket_department_email` (
    `id` INT(255) NOT NULL AUTO_INCREMENT,
    `ticket_id` INT(255) NOT NULL,
    `department_email` VARCHAR(255) NOT NULL,
    `departmentid` INT(10) NOT NULL,
    `subject` VARCHAR(255) NOT NULL,
    `gm_updated` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`));');
}

if (!$CI->db->field_exists('landline', db_prefix() . 'tickets')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'tickets` ADD `landline` VARCHAR(25) NULL DEFAULT NULL;');
}

if (!$CI->db->field_exists('mobile', db_prefix() . 'tickets')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'tickets` ADD `mobile` VARCHAR(12) NULL DEFAULT NULL;');
}

if (!$CI->db->field_exists('contact_id', db_prefix() . 'tickets')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'tickets` ADD `contact_id` VARCHAR(15) NULL DEFAULT NULL;');
}

if (!$CI->db->field_exists('passport', db_prefix() . 'tickets')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'tickets` ADD `passport` VARCHAR(25) NULL DEFAULT NULL;');
}

if (!$CI->db->field_exists('alternativecontact_name', db_prefix() . 'tickets')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'tickets` ADD `alternativecontact_name` VARCHAR(50) NULL DEFAULT NULL;');
}

if (!$CI->db->field_exists('alternativecontact_number', db_prefix() . 'tickets')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'tickets` ADD `alternativecontact_number` VARCHAR(20) NULL DEFAULT NULL;');
}

if (!$CI->db->field_exists('booking_date', db_prefix() . 'tickets')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'tickets` ADD `booking_date` DATETIME NULL DEFAULT NULL;');
}

if (!$CI->db->field_exists('primary_address', db_prefix() . 'tickets')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'tickets` ADD `primary_address` VARCHAR(255) NULL DEFAULT NULL;');
}

if (!$CI->db->field_exists('alternative_address', db_prefix() . 'tickets')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'tickets` ADD `alternative_address` VARCHAR(255) NULL DEFAULT NULL;');
}

if (!$CI->db->field_exists('city', db_prefix() . 'tickets')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'tickets` ADD `city` VARCHAR(25) NULL DEFAULT NULL;');
}

if (!$CI->db->field_exists('province', db_prefix() . 'tickets')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'tickets` ADD `province` VARCHAR(50) NULL DEFAULT NULL;');
}

if (!$CI->db->field_exists('postal_code', db_prefix() . 'tickets')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'tickets` ADD `postal_code` VARCHAR(10) NULL DEFAULT NULL;');
}

if (!$CI->db->field_exists('country', db_prefix() . 'tickets')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'tickets` ADD `country` VARCHAR(25) NULL DEFAULT NULL;');
}

//============================================= my_tickets.php
$my_tickets_path = APPPATH . 'views/admin/tables/my_tickets.php';
$module_my_tickets_path = module_dir_path(TICKETS_MODULE_NAME) . 'system_changes/my_tickets.php';
if (!file_exists($my_tickets_path)) {
    copy($module_my_tickets_path, $my_tickets_path);
}

//============================================= my_profile.php
$my_profile_path = APPPATH . 'views/admin/clients/groups/my_profile.php';
$module_my_profile_path = module_dir_path(TICKETS_MODULE_NAME) . 'system_changes/my_profile.php';
if (!file_exists($my_profile_path)) {
    copy($module_my_profile_path, $my_profile_path);
}

//============================================= my_navigation.php
$my_navigation_path = APPPATH . 'views/themes/' . get_option('clients_default_theme') . '/template_parts/my_navigation.php';
$module_my_navigation_path = module_dir_path(TICKETS_MODULE_NAME) . 'system_changes/my_navigation.php';
if (!file_exists($my_navigation_path)) {
    copy($module_my_navigation_path, $my_navigation_path);
}
