<?php defined('BASEPATH') or exit('No direct script access allowed');

/*
  Module Name: EMS Tasks 3.2.x
  Description: Default module for EMS Tasks 3.2.x
  Version: 2.3.0
  Requires at least: 2.3.*
  Author: 119Next
  Author URI: https://119next.com
 */

/**
 * EMS Tasks 3.2.x Module
 */
define('TASKS_MODULE_NAME', 'tasks');

define('TASKS_RE_REVISION', 116);

// Register language files, must be registered if the module is using languages
register_language_files(TASKS_MODULE_NAME, [TASKS_MODULE_NAME]);

// Register activation module hook
register_activation_hook(TASKS_MODULE_NAME, 'tasks_module_activation_hook');

// Register deactivation module hook
register_deactivation_hook(TASKS_MODULE_NAME, 'tasks_module_deactivation_hook');

// Register uninstall module hook
register_uninstall_hook(TASKS_MODULE_NAME, 'tasks_module_uninstall_hook');

hooks()->add_action('admin_init', 'tasks_module_init_menu_items');

hooks()->add_action('app_admin_footer', 'tasks_add_footer_components');

$CI = &get_instance();
$CI->load->helper(TASKS_MODULE_NAME . '/custom_tasks');

function tasks_module_activation_hook()
{
    require_once __DIR__ . '/install.php';
}

function tasks_module_deactivation_hook()
{
    require_once(__DIR__ . '/uninstall.php');
}

function tasks_module_uninstall_hook()
{
    require_once(__DIR__ . '/uninstall.php');
}

/**
 * Init tasks module menu items in setup in admin_init hook.
 *
 * @return null
 */
function tasks_module_init_menu_items()
{
    $CI = &get_instance();

    if (staff_can('view_iso_report', 'tasks')) {
        $CI->app_menu->add_sidebar_children_item('reports', [
            'slug' => 'iso-report',
            'name' => _l('iso_report'),
            'href' => admin_url('tasks/report'),
            'position' => 1,
        ]);
    }

    $capabilities = [];

    $capabilities['capabilities'] = [
        'view_iso_report'       => _l('permission_view_iso_report'),
        'create_iso_report'     => _l('permission_create_iso_report'),
    ];

    register_staff_capabilities('tasks', $capabilities, _l('tasks'));
}

function tasks_add_footer_components()
{
    echo '<script src="' . module_dir_url(TASKS_MODULE_NAME, 'js/tasks.js') . '?v=' . TASKS_RE_REVISION . '"></script>';
}
