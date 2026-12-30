<?php defined('BASEPATH') or exit('No direct script access allowed');

$CI = &get_instance();

add_option('lockout_notification', '');

if (!$CI->db->field_exists('failed_login_attempts', db_prefix() . 'staff')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'staff` ADD `failed_login_attempts` TINYINT(3) NOT NULL DEFAULT 0;');
}

if (!$CI->db->field_exists('lockout_notification', db_prefix() . 'staff')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'staff` ADD `lockout_notification` TINYINT(1) NOT NULL DEFAULT 0;');
}

if (!$CI->db->field_exists('lockout_until', db_prefix() . 'staff')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'staff` ADD `lockout_until` DATETIME NULL DEFAULT NULL;');
}

if (!$CI->db->field_exists('failed_login_attempts', db_prefix() . 'contacts')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'contacts` ADD `failed_login_attempts` TINYINT(3) NOT NULL DEFAULT 0;');
}

if (!$CI->db->field_exists('lockout_until', db_prefix() . 'contacts')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'contacts` ADD `lockout_until` DATETIME NULL DEFAULT NULL;');
}

if (!$CI->db->field_exists('two_factor_auth_enabled', db_prefix() . 'contacts')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'contacts` ADD `two_factor_auth_enabled` TINYINT(1) NOT NULL DEFAULT 0;');
}

if (!$CI->db->field_exists('two_factor_auth_code', db_prefix() . 'contacts')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'contacts` ADD `two_factor_auth_code` VARCHAR(100) NULL DEFAULT NULL;');
}

if (!$CI->db->field_exists('two_factor_auth_code_requested', db_prefix() . 'contacts')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'contacts` ADD `two_factor_auth_code_requested` DATETIME NULL DEFAULT NULL;');
}

if (!$CI->db->field_exists('google_auth_secret', db_prefix() . 'contacts')) {
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'contacts` ADD `google_auth_secret` TEXT NULL DEFAULT NULL;');
}

if (!$CI->db->table_exists(db_prefix() . 'user_security_logs')) {
    $CI->db->query('CREATE TABLE `' . db_prefix() . 'user_security_logs` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `staffid` INT(11) NULL DEFAULT NULL,
    `contactid` INT(11) NULL DEFAULT NULL,
    `action` VARCHAR(50) NOT NULL,
    `description` TEXT NULL DEFAULT NULL,
    `email` VARCHAR(191) NULL DEFAULT NULL,
    `ip_address` VARCHAR(45) NULL DEFAULT NULL,
    `user_agent` VARCHAR(255) NULL DEFAULT NULL,
    `date` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    KEY `staffid` (`staffid`),
    KEY `contactid` (`contactid`),
    KEY `action` (`action`),
    KEY `date` (`date`)
    ) ENGINE=InnoDB DEFAULT CHARSET=' . $CI->db->char_set . ';');
}

//============================================= admin/Authentication.php - fix two factor type check (wrong email code crashed Google2FA)
$auth_controller_path = APPPATH . 'controllers/admin/Authentication.php';
if (file_exists($auth_controller_path)) {
    $content = file_get_contents($auth_controller_path);
    $content = str_replace(
        [
            'if ($this->Authentication_model->is_two_factor_code_valid($code, $email) && $type = \'email\') {',
            '} elseif ($this->Authentication_model->is_google_two_factor_code_valid($code) && $type = \'app\') {',
        ],
        [
            'if ($type === \'email\' && $this->Authentication_model->is_two_factor_code_valid($code, $email)) {',
            '} elseif ($type === \'app\' && $this->Authentication_model->is_google_two_factor_code_valid($code)) {',
        ],
        $content
    );
    file_put_contents($auth_controller_path, $content);
}
