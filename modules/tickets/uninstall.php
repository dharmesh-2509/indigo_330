<?php defined('BASEPATH') or exit('No direct script access allowed');

$unlink_files = array(
    APPPATH . 'views/admin/tables/my_tickets.php',
    APPPATH . 'views/admin/clients/groups/my_profile.php',
    APPPATH . 'views/themes/' . get_option('clients_default_theme') . '/template_parts/my_navigation.php',
);

foreach ($unlink_files as $file) {
    if (file_exists($file)) {
        unlink($file);
    }
}
