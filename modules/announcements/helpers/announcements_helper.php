<?php defined('BASEPATH') or exit('No direct script access allowed');

function _get_customer_admin($client_id)
{
    $CI = &get_instance();
    $CI->db->where(db_prefix() . 'customer_admins.customer_id', $client_id);
    $CI->db->where(db_prefix() . 'staff.role', ROLE_ADMINISTRATOR);
    $CI->db->join(db_prefix() . 'staff', db_prefix() . 'staff.staffid=' . db_prefix() . 'customer_admins.staff_id');
    $CI->db->order_by(db_prefix() . 'customer_admins.date_assigned', 'desc');
    $admin = $CI->db->get(db_prefix() . 'customer_admins')->row_array();
    if (!empty($admin)) {
        return $admin;
    } else {
        $CI->db->where(db_prefix() . 'customer_admins.customer_id', $client_id);
        $CI->db->where(db_prefix() . 'staff.role', ROLE_SENIOR_ADMINISTRATOR);
        $CI->db->join(db_prefix() . 'staff', db_prefix() . 'staff.staffid=' . db_prefix() . 'customer_admins.staff_id');
        $CI->db->order_by(db_prefix() . 'customer_admins.date_assigned', 'desc');
        $admin = $CI->db->get(db_prefix() . 'customer_admins')->row_array();
        if (!empty($admin)) {
            return $admin;
        }
    }

    return [];
}