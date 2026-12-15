<?php defined('BASEPATH') or exit('No direct script access allowed');

class Ticket_survey_sent_to_contact extends App_mail_template
{
    protected $for = 'contact';

    protected $data;

    public $slug = 'ticket-survey-sent-to-contact';

    public function __construct($data)
    {
        parent::__construct();

        $this->data = $data;

        $this->set_merge_fields('ticket_survey_merge_fields', $this->data);
    }

    public function build()
    {
        $this->to($this->data->mail_to);
    }
}
