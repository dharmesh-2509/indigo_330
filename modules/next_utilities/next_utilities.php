<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
  Module Name: 119Next Utilities
  Description: Default module for 119Next Utilities
  Version: 2.3.0
  Requires at least: 2.3.*
  Author: 119Next
  Author URI: https://119next.com
*/

/*
 * 119next Utilities Module
*/
define('NEXT_UTILITIES_MODULE_NAME', 'next_utilities');

define('NEXT_UTILITIES_RE_REVISION', 116);

// Register language files, must be registered if the module is using languages
register_language_files(NEXT_UTILITIES_MODULE_NAME, [NEXT_UTILITIES_MODULE_NAME]);

// Register activation module hook
register_activation_hook(NEXT_UTILITIES_MODULE_NAME, 'next_utilities_module_activation_hook');

hooks()->add_action('admin_init', 'next_utilities_module_init_menu_items', 10, 2);

hooks()->add_action('app_admin_footer', 'next_utilities_add_footer_components');

hooks()->add_action('app_admin_head', 'custom_theme_style_admin_head');

hooks()->add_action('app_customers_head', 'custom_theme_style_clients_area_head');

/**
 * Load the module helper
 */
$CI = &get_instance();
$CI->load->helper(NEXT_UTILITIES_MODULE_NAME . '/next_utilities');

function next_utilities_module_activation_hook()
{
    require_once __DIR__ . '/install.php';
}

/**
 * Init next_utilities module menu items in setup in admin_init hook.
 *
 * @return null
 */
function next_utilities_module_init_menu_items()
{
    $CI = &get_instance();

    if (has_permission('notes', '', 'view') || has_permission('custom_theme', '', 'view') || has_permission('bulk_tickets_delete', '', 'delete') || has_permission('announcements', '', 'view')) {
        $CI->app_menu->add_sidebar_menu_item('next_utilities', [
            'slug'     => 'next_utilities',
            'name'     => _l('als_119next'),
            'icon'     => 'fa-solid fa-cube',
            'position' => 60,
        ]);
    }

    if (has_permission('notes', '', 'view')) {
        $CI->app_menu->add_sidebar_children_item('next_utilities', [
            'slug'     => 'notes',
            'name'     => _l('als_notes'),
            'href'     => admin_url('next_utilities/notes'),
            'icon'     => 'fa-solid fa-note-sticky',
            'position' => 10,
        ]);

        $CI->app->add_quick_actions_link([
            'name'              => _l('quick_action_note'),
            'url'               => '#',
            'custom_url'        => 1,
            'href_attributes'   => array('onclick' => 'open_add_note_modal();return false;'),
            'permission'        => 'notes',
            'position'          => 80,
            'icon'              => 'fa-solid fa-note-sticky',
        ]);
    }

    if (has_permission('custom_theme', '', 'view')) {
        $CI->app_menu->add_sidebar_children_item('next_utilities', [
            'slug'     => 'custom-theme',
            'name'     => _l('als_custom_theme'),
            'href'     => admin_url('next_utilities/custom_theme'),
            'icon'     => 'fa-solid fa-bomb',
            'position' => 20,
        ]);
    }

    if (has_permission('bulk_tickets_delete', '', 'delete')) {
        $CI->app_menu->add_sidebar_children_item('next_utilities', [
            'slug'     => 'bulk-tickets-delete',
            'name'     => _l('als_bulk_tickets_delete'),
            'href'     => admin_url('next_utilities/bulk_tickets_delete'),
            'icon'     => 'fa-solid fa-trash-can',
            'position' => 30,
        ]);
    }

    if (has_permission('chatgpt', '', 'view')) {
        $CI->app_menu->add_sidebar_children_item('next_utilities', [
            'slug'     => 'chatgpt',
            'name'     => _l('als_chatgpt'),
            'href'     => admin_url('next_utilities/chatgpt'),
            'icon'     => 'fa-brands fa-rocketchat',
            'position' => 40,
        ]);
    }

    $notes_capabilities = [];

    $notes_capabilities['capabilities'] = [
        'view'      => _l('permission_view'),
        'create'    => _l('permission_create'),
        'edit'      => _l('permission_edit'),
        'delete'    => _l('permission_delete')
    ];

    register_staff_capabilities('notes', $notes_capabilities, _l('notes'));

    $custom_theme_capabilities = [];

    $custom_theme_capabilities['capabilities'] = [
        'view'      => _l('permission_view'),
    ];

    register_staff_capabilities('custom_theme', $custom_theme_capabilities, _l('custom_theme'));

    $bulk_tickets_delete_capabilities = [];

    $bulk_tickets_delete_capabilities['capabilities'] = [
        'delete'      => _l('permission_delete'),
    ];

    register_staff_capabilities('bulk_tickets_delete', $bulk_tickets_delete_capabilities, _l('bulk_tickets_delete'));

    $chatgpt_capabilities = [];

    $chatgpt_capabilities['capabilities'] = [
        'view'      => _l('permission_view'),
    ];

    register_staff_capabilities('chatgpt', $chatgpt_capabilities, _l('chatgpt'));
}

function next_utilities_add_footer_components()
{
    $CI = &get_instance();

    echo '<script src="' . module_dir_url(NEXT_UTILITIES_MODULE_NAME, 'js/next_utilities.js') . '?v=' . NEXT_UTILITIES_RE_REVISION . '"></script>';

    $CI->load->view(NEXT_UTILITIES_MODULE_NAME . '/includes/note_modal');
}

function custom_theme_style_admin_head()
{
    custom_theme_style_render(['admin']);
    custom_theme_style_custom_css();
}

function custom_theme_style_clients_area_head()
{
    custom_theme_style_custom_css();
}

function custom_theme_style_custom_css()
{
    $custom_css_admin_and_clients_area_system_font = get_option('custom_theme_system_font');
    if (!empty($custom_css_admin_and_clients_area_system_font)) {
        echo '<style id="custom_theme_style_custom_css">' . PHP_EOL;
        if (!empty($custom_css_admin_and_clients_area_system_font)) {
            $custom_css_admin_and_clients_area_system_font = clear_textarea_breaks($custom_css_admin_and_clients_area_system_font);
            $system_font = get_system_fonts($custom_css_admin_and_clients_area_system_font);
            echo 'body {';
            echo PHP_EOL;
            echo 'font-family: ' . $system_font . ';' . PHP_EOL;
            echo '}' . PHP_EOL;
        }
        echo '</style>' . PHP_EOL;
    }
}
