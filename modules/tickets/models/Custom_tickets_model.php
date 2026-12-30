<?php defined('BASEPATH') or exit('No direct script access allowed');

class Custom_tickets_model extends App_Model
{
    public function __construct()
    {
        parent::__construct();
    }

    public function get_services()
    {
        $this->db->order_by('name', 'asc');
        return $this->db->get(db_prefix() . 'services')->result_array();
    }

    public function get_sub_services()
    {
        $this->db->order_by('name', 'asc');
        return $this->db->get(db_prefix() . 'sub_services')->result_array();
    }

    public function get_channels()
    {
        $this->db->order_by('name', 'asc');
        return $this->db->get(db_prefix() . 'tickets_channel_type')->result_array();
    }

    public function get_services_by_department_id($department_id)
    {
        if (is_numeric($department_id)) {
            $this->db->where("FIND_IN_SET($department_id, department_id) >", 0);
            $this->db->order_by('name', 'asc');
            $services = $this->db->get(db_prefix() . 'services')->result_array();
            if (!empty($services)) {
                return $services;
            }
        }


        return [];
    }

    public function get_sub_services_by_service_id($service_id)
    {
        if (is_numeric($service_id)) {
            $this->db->where('service_id', $service_id);
            $this->db->order_by('name', 'asc');
            $sub_services = $this->db->get(db_prefix() . 'sub_services')->result_array();
            if (!empty($sub_services)) {
                return $sub_services;
            }
        }

        return [];
    }

    public function get_department_by_contact_id($contact_id)
    {
        if (is_numeric($contact_id)) {
            $client_id = get_user_id_by_contact_id($contact_id);

            $this->db->where('userid', $client_id);
            $client = $this->db->get(db_prefix() . 'clients')->row_array();
            if (!empty($client)) {
                return $client['department_id'];
            }
        }

        return false;
    }

    public function get_services_by_departments($departments)
    {
        if (!empty($departments)) {
            foreach ($departments as $department) {
                $this->db->or_where("FIND_IN_SET($department, department_id) >", 0);
            }
            $this->db->order_by('name', 'asc');
            $services = $this->db->get(db_prefix() . 'services')->result_array();
            if (!empty($services)) {
                return $services;
            }
        }

        return [];
    }

    public function get_sub_services_by_services($services)
    {
        if (!empty($services)) {
            $this->db->where_in('service_id', $services);
            $this->db->order_by('name', 'asc');
            $sub_services = $this->db->get(db_prefix() . 'sub_services')->result_array();
            if (!empty($sub_services)) {
                return $sub_services;
            }
        }

        return [];
    }

    public function insert_report($data)
    {
        if (!empty($data)) {
            $filter_data['department'] = $data['department'];
            $filter_data['service'] = $data['service'];
            $filter_data['sub_service'] = $data['sub_service'];
            $filter_data['channel'] = $data['channel'];
            $filter_data['status'] = $data['status'];
            $filter_data['start_date'] = $data['start_date'];
            $filter_data['end_date'] = $data['end_date'];

            $staff = get_staff(get_staff_user_id());
            $insert_data['user_email'] = $staff->email;
            $insert_data['filter_data'] = serialize($filter_data);
            $insert_data['created_at'] = date('Y-m-d H:i:s');
            $insert_data['status'] = 0;

            $this->db->insert(db_prefix() . 'tickets_report', $insert_data);
            $insert_id = $this->db->insert_id();
            if (is_numeric($insert_id)) {
                return $insert_id;
            }
        }

        return false;
    }

    public function get_support_report($id)
    {
        if (is_numeric($id)) {
            $this->db->where('id', $id);
            $support_report = $this->db->get(db_prefix() . 'tickets_report')->row_array();
            if (!empty($support_report)) {
                return $support_report;
            }
        }

        return [];
    }

    public function delete_support_report($id)
    {
        $this->db->where('id', $id);
        $this->db->delete(db_prefix() . 'tickets_report');

        if ($this->db->affected_rows() > 0) {
            log_activity('Support Report Deleted [' . $id . ']');

            return true;
        }

        return false;
    }

    public function remove_company_logo($client_id)
    {
        if (is_numeric($client_id)) {
            $client = $this->clients_model->get($client_id);
            if (isset($client)) {
                $this->db->where('userid', $client_id);
                $this->db->update(db_prefix() . 'clients', [
                    'company_logo' => null,
                ]);

                $file_path = COMPANY_LOGO_ATTACHMENTS_FOLDER . $client->userid . '/' . $client->company_logo;
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
                if (is_dir(COMPANY_LOGO_ATTACHMENTS_FOLDER . $client->userid)) {
                    // Check if no attachments left, so we can delete the folder also
                    $other_attachments = list_files(COMPANY_LOGO_ATTACHMENTS_FOLDER . $client->userid);
                    if (count($other_attachments) == 0) {
                        delete_dir(COMPANY_LOGO_ATTACHMENTS_FOLDER . $client->userid);
                    }
                }
                return true;
            }
        }

        return false;
    }

    public function get_surveys()
    {
        $this->db->where('active', 1);
        return $this->db->get(db_prefix() . 'surveys')->result_array();
    }

    public function get_surveys_by_service_id($service_id)
    {
        if (is_numeric($service_id)) {
            $this->db->where('serviceid', $service_id);
            $service = $this->db->get(db_prefix() . 'services')->row_array();
            if (!empty($service) && $service['survey'] != '') {
                $surveys = explode(',', $service['survey']);
                if (!empty($surveys)) {
                    $this->db->where_in('surveyid', $surveys);
                    $this->db->where('active', 1);
                    $surveys = $this->db->get(db_prefix() . 'surveys')->result_array();
                    if (!empty($surveys)) {
                        return $surveys;
                    }
                }
            }
        }

        return [];
    }

    public function get_surveys_by_ticket_id($ticket_id)
    {
        if (is_numeric($ticket_id)) {
            $this->db->where('ticket_id', $ticket_id);
            $surveys = $this->db->get(db_prefix() . 'ticket_surveys')->result_array();
            if (!empty($surveys)) {
                return $surveys;
            }
        }

        return [];
    }

    public function check_uncheck_ticket_survey($ticket_id, $survey_id, $selected)
    {
        if (is_numeric($ticket_id) && is_numeric($survey_id)) {
            $this->db->where('ticket_id', $ticket_id);
            $this->db->where('survey_id', $survey_id);
            $this->db->update(db_prefix() . 'ticket_surveys', ['selected' => $selected]);
            if ($this->db->affected_rows() > 0) {
                return true;
            }
        }

        return false;
    }

    private function get_question_box_id($questionid)
    {
        $this->db->select('boxid');
        $this->db->from(db_prefix() . 'form_question_box');
        $this->db->where('questionid', $questionid);
        $box = $this->db->get()->row();

        return $box->boxid;
    }

    public function add_survey_result($id, $result)
    {
        $this->db->insert(db_prefix() . 'surveyresultsets', [
            'date'      => date('Y-m-d H:i:s'),
            'surveyid'  => $id,
            'ip'        => $this->input->ip_address(),
            'useragent' => substr($this->input->user_agent(), 0, 149),
        ]);
        $resultsetid = $this->db->insert_id();
        if ($resultsetid) {
            if (isset($result['selectable']) && sizeof($result['selectable']) > 0) {
                foreach ($result['selectable'] as $boxid => $question_answers) {
                    foreach ($question_answers as $questionid => $answer) {
                        $count = count($answer);
                        for ($i = 0; $i < $count; $i++) {
                            $this->db->insert(db_prefix() . 'form_results', [
                                'boxid'            => $boxid,
                                'boxdescriptionid' => $answer[$i],
                                'rel_id'           => $id,
                                'rel_type'         => 'survey',
                                'questionid'       => $questionid,
                                'resultsetid'      => $resultsetid,
                            ]);
                        }
                    }
                }
            }
            unset($result['selectable']);

            if (isset($result['question'])) {
                foreach ($result['question'] as $questionid => $val) {
                    $boxid = $this->get_question_box_id($questionid);
                    $this->db->insert(db_prefix() . 'form_results', [
                        'boxid'       => $boxid,
                        'rel_id'      => $id,
                        'rel_type'    => 'survey',
                        'questionid'  => $questionid,
                        'answer'      => $val[0],
                        'resultsetid' => $resultsetid,
                    ]);
                }
            }

            return $resultsetid;
        }

        return false;
    }

    public function get_active_surveys_by_ticket_id($ticket_id)
    {
        if (is_numeric($ticket_id)) {
            $this->db->where('ticket_id', $ticket_id);
            $this->db->where('selected', 1);
            $surveys = $this->db->get(db_prefix() . 'ticket_surveys')->result_array();
            if (!empty($surveys)) {
                return $surveys;
            }
        }

        return [];
    }

    public function get_department_by_id($department_id)
    {
        if (is_numeric($department_id)) {
            $this->db->where('departmentid', $department_id);
            $department = $this->db->get(db_prefix() . 'departments')->row_array();
            if (!empty($department)) {
                return $department;
            }
        }

        return [];
    }

    public function get_services_with_department($id = '')
    {
        // department_id is a comma separated list, so collect every matching department
        $this->db->select(db_prefix() . 'services.*');
        $this->db->select('(SELECT GROUP_CONCAT(d.name ORDER BY d.departmentid SEPARATOR ", ") FROM ' . db_prefix() . 'departments d WHERE FIND_IN_SET(d.departmentid, ' . db_prefix() . 'services.department_id)) as department_name', false);
        $this->db->order_by('name', 'asc');
        $services = $this->db->get(db_prefix() . 'services')->result_array();
        if (!empty($services)) {
            return $services;
        }

        return [];
    }
}
