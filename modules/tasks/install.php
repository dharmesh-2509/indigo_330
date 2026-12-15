<?php defined('BASEPATH') or exit('No direct script access allowed');

$CI = &get_instance();

if (!$CI->db->field_exists('iso_category', db_prefix() . 'tasks')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "tasks` ADD `iso_category` INT(11) NULL DEFAULT '0' AFTER `deadline_notified`;");
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'tasks` ADD INDEX(`iso_category`);');
}

if (!$CI->db->field_exists('iso_classification', db_prefix() . 'tasks')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "tasks` ADD `iso_classification` INT(11) NULL DEFAULT '0' AFTER `iso_category`;");
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'tasks` ADD INDEX(`iso_classification`);');
}

if (!$CI->db->field_exists('verified', db_prefix() . 'tasks')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "tasks` ADD `verified` INT(11) NULL DEFAULT '0' AFTER `iso_classification`;");
    $CI->db->query('ALTER TABLE `' . db_prefix() . 'tasks` ADD INDEX(`verified`);');
}

if (!$CI->db->table_exists(db_prefix() . 'iso_category')) {
    $CI->db->query('CREATE TABLE `' . db_prefix() . 'iso_category` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `iso_category` VARCHAR(255) NOT NULL,
    PRIMARY KEY (`id`));');

    $CI->db->query(
        'INSERT INTO `' . db_prefix() . 'iso_category` (id, iso_category)
        VALUES
        ("1", "People"), 
        ("2", "Process"),
        ("3", "Technology");'
    );
}

if (!$CI->db->table_exists(db_prefix() . 'iso_classification')) {
    $CI->db->query('CREATE TABLE `' . db_prefix() . 'iso_classification` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `category_id` INT(11) NOT NULL,
    `iso_classification` VARCHAR(255) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `category_id` (`category_id`));');

    $CI->db->query(
        'INSERT INTO `' . db_prefix() . 'iso_classification` (id, category_id, iso_classification)
        VALUES
        ("1", "1", "Complaints"), 
        ("2", "2", "Non Conformance"),
        ("3", "1", "Audit Findings");'
    );
}

if (!$CI->db->table_exists(db_prefix() . 'tasks_report')) {
    $CI->db->query('CREATE TABLE `' . db_prefix() . 'tasks_report` (
    `id` INT(250) NOT NULL AUTO_INCREMENT,
    `user_email` VARCHAR(200) NOT NULL,
    `filter_data` TEXT NOT NULL,
    `file_name` VARCHAR(200) DEFAULT NULL,
    `file_path` TEXT,
    `status` TINYINT(2) NOT NULL,
    `created_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`));');
}

if (!$CI->db->table_exists(db_prefix() . 'task_root_cause')) {
    $CI->db->query('CREATE TABLE `' . db_prefix() . 'task_root_cause` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `content` TEXT NULL DEFAULT NULL,
    `taskid` INT(11) NULL DEFAULT "0",
    `staffid` INT(11) NULL DEFAULT "0",
    `contact_id` INT(11) NULL DEFAULT "0",
    `file_id` INT(11) NULL DEFAULT "0",
    `dateadded` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `taskid` (`taskid`),
    KEY `staffid` (`staffid`),
    KEY `contact_id` (`contact_id`),
    KEY `file_id` (`file_id`));');
}

if (!$CI->db->table_exists(db_prefix() . 'task_corrective')) {
    $CI->db->query('CREATE TABLE `' . db_prefix() . 'task_corrective` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `content` TEXT NULL DEFAULT NULL,
    `taskid` INT(11) NULL DEFAULT "0",
    `staffid` INT(11) NULL DEFAULT "0",
    `contact_id` INT(11) NULL DEFAULT "0",
    `file_id` INT(11) NULL DEFAULT "0",
    `dateadded` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `taskid` (`taskid`),
    KEY `staffid` (`staffid`),
    KEY `contact_id` (`contact_id`),
    KEY `file_id` (`file_id`));');
}

if (!$CI->db->table_exists(db_prefix() . 'task_preventive')) {
    $CI->db->query('CREATE TABLE `' . db_prefix() . 'task_preventive` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `content` TEXT NULL DEFAULT NULL,
    `taskid` INT(11) NULL DEFAULT "0",
    `staffid` INT(11) NULL DEFAULT "0",
    `contact_id` INT(11) NULL DEFAULT "0",
    `file_id` INT(11) NULL DEFAULT "0",
    `dateadded` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `taskid` (`taskid`),
    KEY `staffid` (`staffid`),
    KEY `contact_id` (`contact_id`),
    KEY `file_id` (`file_id`));');
}

if (!$CI->db->table_exists(db_prefix() . 'tasks_report')) {
    $CI->db->query('CREATE TABLE `' . db_prefix() . 'tasks_report` (
    `id` INT(255) NOT NULL AUTO_INCREMENT,
    `user_email` VARCHAR(100) NULL DEFAULT NULL,
    `filter_data` LONGTEXT NULL DEFAULT NULL,
    `file_name` VARCHAR(255) NULL DEFAULT NULL,  
    `file_path` VARCHAR(255) NULL DEFAULT NULL,
    `status` INT(10) NULL DEFAULT NULL,
    `created_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`));');
}
