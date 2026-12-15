<?php

defined('BASEPATH') or exit('No direct script access allowed');

$CI = &get_instance();

if (!$CI->db->field_exists('smtp_id', db_prefix() . 'departments')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "departments` ADD `smtp_id` INT(11) NULL DEFAULT NULL AFTER `hidefromclient`;");
}

if (!$CI->db->table_exists(db_prefix() . 'smtps')) {
    $CI->db->query('CREATE TABLE `' . db_prefix() . 'smtps` (
    `id` int(255) NOT NULL AUTO_INCREMENT,
    `smtp_name` VARCHAR(100) NULL DEFAULT NULL,
    `mail_engine` VARCHAR(15) NULL DEFAULT NULL,
    `email_protocol` VARCHAR(15) NULL DEFAULT NULL,
    `smtp_encryption` VARCHAR(15) NULL DEFAULT NULL,
    `smtp_host` VARCHAR(100) NULL DEFAULT NULL,
    `smtp_port` VARCHAR(15) NULL DEFAULT NULL,
    `smtp_email` VARCHAR(100) NULL DEFAULT NULL,
    `smtp_username` VARCHAR(100) NULL DEFAULT NULL,
    `smtp_password` VARCHAR(255) NULL DEFAULT NULL,
    `smtp_email_charset` VARCHAR(15) NULL DEFAULT NULL,
    PRIMARY KEY (`id`));');
}

if (!$CI->db->field_exists('microsoft_mail_client_id', db_prefix() . 'smtps')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "smtps` ADD `microsoft_mail_client_id` LONGTEXT NULL DEFAULT NULL AFTER `smtp_email_charset`;");
}

if (!$CI->db->field_exists('microsoft_mail_client_secret', db_prefix() . 'smtps')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "smtps` ADD `microsoft_mail_client_secret` LONGTEXT NULL DEFAULT NULL AFTER `microsoft_mail_client_id`;");
}

if (!$CI->db->field_exists('microsoft_mail_azure_tenant_id', db_prefix() . 'smtps')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "smtps` ADD `microsoft_mail_azure_tenant_id` LONGTEXT NULL DEFAULT NULL AFTER `microsoft_mail_client_secret`;");
}

if (!$CI->db->field_exists('microsoft_mail_refresh_token', db_prefix() . 'smtps')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "smtps` ADD `microsoft_mail_refresh_token` LONGTEXT NULL DEFAULT NULL AFTER `microsoft_mail_azure_tenant_id`;");
}

if (!$CI->db->field_exists('google_mail_client_id', db_prefix() . 'smtps')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "smtps` ADD `google_mail_client_id` LONGTEXT NULL DEFAULT NULL AFTER `microsoft_mail_refresh_token`;");
}

if (!$CI->db->field_exists('google_mail_client_secret', db_prefix() . 'smtps')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "smtps` ADD `google_mail_client_secret` LONGTEXT NULL DEFAULT NULL AFTER `google_mail_client_id`;");
}

if (!$CI->db->field_exists('google_mail_refresh_token', db_prefix() . 'smtps')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "smtps` ADD `google_mail_refresh_token` LONGTEXT NULL DEFAULT NULL AFTER `google_mail_client_secret`;");
}

if ($CI->db->field_exists('mail_engine', db_prefix() . 'departments')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "departments` DROP `mail_engine`;");
}

if ($CI->db->field_exists('email_protocol', db_prefix() . 'departments')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "departments` DROP `email_protocol`;");
}

if ($CI->db->field_exists('smtp_encryption', db_prefix() . 'departments')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "departments` DROP `smtp_encryption`;");
}

if ($CI->db->field_exists('smtp_host', db_prefix() . 'departments')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "departments` DROP `smtp_host`;");
}

if ($CI->db->field_exists('smtp_port', db_prefix() . 'departments')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "departments` DROP `smtp_port`;");
}

if ($CI->db->field_exists('smtp_email', db_prefix() . 'departments')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "departments` DROP `smtp_email`;");
}

if ($CI->db->field_exists('smtp_username', db_prefix() . 'departments')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "departments` DROP `smtp_username`;");
}

if ($CI->db->field_exists('smtp_password', db_prefix() . 'departments')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "departments` DROP `smtp_password`;");
}

if ($CI->db->field_exists('smtp_email_charset', db_prefix() . 'departments')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "departments` DROP `smtp_email_charset`;");
}

if (!$CI->db->field_exists('imap_protocol', db_prefix() . 'departments')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "departments` ADD `imap_protocol` VARCHAR(15) NULL DEFAULT NULL AFTER `smtp_id`;");
}

if (!$CI->db->field_exists('microsoft_mail_client_id', db_prefix() . 'departments')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "departments` ADD `microsoft_mail_client_id` LONGTEXT NULL DEFAULT NULL AFTER `imap_protocol`;");
}

if (!$CI->db->field_exists('microsoft_mail_client_secret', db_prefix() . 'departments')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "departments` ADD `microsoft_mail_client_secret` LONGTEXT NULL DEFAULT NULL AFTER `microsoft_mail_client_id`;");
}

if (!$CI->db->field_exists('microsoft_mail_azure_tenant_id', db_prefix() . 'departments')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "departments` ADD `microsoft_mail_azure_tenant_id` LONGTEXT NULL DEFAULT NULL AFTER `microsoft_mail_client_secret`;");
}

if (!$CI->db->field_exists('microsoft_mail_refresh_token', db_prefix() . 'departments')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "departments` ADD `microsoft_mail_refresh_token` LONGTEXT NULL DEFAULT NULL AFTER `microsoft_mail_azure_tenant_id`;");
}

if (!$CI->db->field_exists('google_mail_client_id', db_prefix() . 'departments')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "departments` ADD `google_mail_client_id` LONGTEXT NULL DEFAULT NULL AFTER `microsoft_mail_azure_tenant_id`;");
}

if (!$CI->db->field_exists('google_mail_client_secret', db_prefix() . 'departments')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "departments` ADD `google_mail_client_secret` LONGTEXT NULL DEFAULT NULL AFTER `google_mail_client_id`;");
}

if (!$CI->db->field_exists('google_mail_refresh_token', db_prefix() . 'departments')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "departments` ADD `google_mail_refresh_token` LONGTEXT NULL DEFAULT NULL AFTER `google_mail_client_secret`;");
}

if (!$CI->db->field_exists('unique_reference', db_prefix() . 'departments')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "departments` ADD `unique_reference` VARCHAR(255) NULL DEFAULT NULL AFTER `name`;");
}