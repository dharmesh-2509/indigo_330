<?php defined('BASEPATH') or exit('No direct script access allowed');

/*
  Module Name: 119Next Announcements
  Description: Default module for 119Next Announcements
  Version: 2.3.0
  Requires at least: 2.3.*
  Author: 119Next
  Author URI: https://119next.com
*/

/*
 * Announcements Module
*/
define('ANNOUNCEMENTS_MODULE_NAME', 'announcements');

if (!defined('ROLE_ADMINISTRATOR')) {
    define('ROLE_ADMINISTRATOR', 2);
}

if (!defined('ROLE_SENIOR_ADMINISTRATOR')) {
    define('ROLE_SENIOR_ADMINISTRATOR', 8);
}

// Register language files, must be registered if the module is using languages
register_language_files(ANNOUNCEMENTS_MODULE_NAME, [ANNOUNCEMENTS_MODULE_NAME]);

// Register activation module hook
register_activation_hook(ANNOUNCEMENTS_MODULE_NAME, 'announcements_module_activation_hook');

// Register deactivation module hook
register_deactivation_hook(ANNOUNCEMENTS_MODULE_NAME, 'announcements_module_deactivation_hook');

// Register uninstall module hook
register_uninstall_hook(ANNOUNCEMENTS_MODULE_NAME, 'announcements_module_uninstall_hook');

hooks()->add_action('admin_init', 'announcements_module_init_menu_items', 50);

$CI = &get_instance();
$CI->load->helper(ANNOUNCEMENTS_MODULE_NAME . '/announcements');

function announcements_module_activation_hook()
{
    require_once __DIR__ . '/install.php';
}

function announcements_module_deactivation_hook()
{
    require_once(__DIR__ . '/uninstall.php');
}

function announcements_module_uninstall_hook()
{
    require_once(__DIR__ . '/uninstall.php');
}

/**
 * Init announcements module menu items in setup in admin_init hook.
 *
 * @return null
 */
function announcements_module_init_menu_items()
{
    $CI = &get_instance();

    if (staff_can('view', 'announcements')) {
        $next_utilities_module = $CI->app_modules->get('next_utilities');
        if (!empty($next_utilities_module) && $next_utilities_module['activated'] == 1) {
            $CI->app_menu->add_sidebar_children_item('next_utilities', [
                'slug'     => 'next-utilities-announcements',
                'name'     => _l('als_announcements_submenu'),
                'href'     => admin_url('announcements'),
                'icon'     => 'fa-solid fa-bullhorn',
                'position' => 35,
            ]);
        } else {
            $CI->app_menu->add_sidebar_children_item('utilities', [
                'slug'     => 'utilities-announcements',
                'name'     => _l('als_announcements_submenu'),
                'href'     => admin_url('announcements'),
                'position' => 25,
                'badge'    => [],
            ]);
        }
    }

    $capabilities = [];

    $capabilities['capabilities'] = [
        'view'   => _l('permission_view') . '(' . _l('permission_global') . ')',
        'create' => _l('permission_create'),
        'edit'   => _l('permission_edit'),
        'delete' => _l('permission_delete'),
    ];

    register_staff_capabilities('announcements', $capabilities, _l('announcements'));
}
