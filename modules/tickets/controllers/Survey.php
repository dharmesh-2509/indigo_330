<?php defined('BASEPATH') or exit('No direct script access allowed');

class Survey extends ClientsController
{
    public function index($id, $ticket_id)
    {
        $this->load->model(SURVEYS_MODULE_NAME . '/surveys_model');
        $this->load->model(TICKETS_MODULE_NAME . '/custom_tickets_model');
        $survey = $this->surveys_model->get($id);

        $this->load->model('tickets_model');
        $ticket = $this->tickets_model->get_ticket_by_id($ticket_id);

        if ($this->input->post() && isset($survey) && isset($ticket)) {
            $insert_id = $this->custom_tickets_model->add_survey_result($id, $this->input->post());
            if (is_numeric($insert_id)) {
                $update_ticket_survey_data = [];
                $update_ticket_survey_data['survey_status'] = 2;
                $update_ticket_survey_data['complete_date'] = date('Y-m-d H:i:s');
                $update_ticket_survey_data['survey_result_id'] = $insert_id;

                $this->db->where('survey_id', $id);
                $this->db->where('ticket_id', $ticket_id);
                $this->db->update(db_prefix() . 'ticket_surveys', $update_ticket_survey_data);

                set_alert('success', _l('thank_you_for_participating_in_this_survey_your_answers_are_very_important_to_us'));
                redirect(site_url('tickets/survey/index/' . $id . '/' . $ticket_id . '?participated=yes'));
            }
        }

        $this->app_css->theme('surveys-css', module_dir_url('surveys', 'assets/css/surveys.css'));

        $this->disableNavigation()->disableSubMenu();

        $this->data(['survey' => $survey]);
        $this->title($survey->subject);
        no_index_customers_area();
        $this->view('surveys/survey');
        $this->layout();
    }
}
