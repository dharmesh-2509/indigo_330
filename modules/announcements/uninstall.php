<?php defined('BASEPATH') or exit('No direct script access allowed');

$unlink_files = array(
    APPPATH . 'views/themes/' . get_option('clients_default_theme') . '/template_parts/my_alerts.php'
);

foreach ($unlink_files as $file) {
    if (file_exists($file)) {
        unlink($file);
    }
}
