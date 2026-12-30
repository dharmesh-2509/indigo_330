<?php defined('BASEPATH') or exit('No direct script access allowed');

$CI = &get_instance();
//============================================= admin/Authentication.php - restore original two factor type check
$auth_controller_path = APPPATH . 'controllers/admin/Authentication.php';
if (file_exists($auth_controller_path)) {
    $content = file_get_contents($auth_controller_path);
    $content = str_replace(
        [
            'if ($type === \'email\' && $this->Authentication_model->is_two_factor_code_valid($code, $email)) {',
            '} elseif ($type === \'app\' && $this->Authentication_model->is_google_two_factor_code_valid($code)) {',
        ],
        [
            'if ($this->Authentication_model->is_two_factor_code_valid($code, $email) && $type = \'email\') {',
            '} elseif ($this->Authentication_model->is_google_two_factor_code_valid($code) && $type = \'app\') {',
        ],
        $content
    );
    file_put_contents($auth_controller_path, $content);
}
