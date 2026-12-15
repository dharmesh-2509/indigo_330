<?php defined('BASEPATH') or exit('No direct script access allowed');

class Ticket_survey_merge_fields extends App_merge_fields
{
    public function build()
    {
        return [
            [
                'name'      => 'Ticket ID',
                'key'       => '{ticket_id}',
                'available' => [],
                'templates' => [
                    'ticket-survey-sent-to-contact',
                ],
            ],
            [
                'name'      => 'Ticket Subject',
                'key'       => '{ticket_subject}',
                'available' => [],
                'templates' => [
                    'ticket-survey-sent-to-contact',
                ],
            ],
            [
                'name'      => 'Date Opened',
                'key'       => '{ticket_date}',
                'available' => [],
                'templates' => [
                    'ticket-survey-sent-to-contact',
                ],
            ],
            [
                'name'      => 'Department',
                'key'       => '{ticket_department}',
                'available' => [],
                'templates' => [
                    'ticket-survey-sent-to-contact',
                ],
            ],
            [
                'name'      => 'Ticket Status',
                'key'       => '{ticket_status}',
                'available' => [],
                'templates' => [
                    'ticket-survey-sent-to-contact',
                ],
            ],
            [
                'name'      => 'Ticket Priority',
                'key'       => '{ticket_priority}',
                'available' => [],
                'templates' => [
                    'ticket-survey-sent-to-contact',
                ],
            ],
            [
                'name'      => 'Ticket Service',
                'key'       => '{ticket_service}',
                'available' => [],
                'templates' => [
                    'ticket-survey-sent-to-contact',
                ],
            ],
            [
                'name'      => 'Ticket Sub Service',
                'key'       => '{ticket_sub_service}',
                'available' => [],
                'templates' => [
                    'ticket-survey-sent-to-contact',
                ],
            ],
            [
                'name'      => 'Customer Name',
                'key'       => '{customer_name}',
                'available' => [],
                'templates' => [
                    'ticket-survey-sent-to-contact',
                ],
            ],
            [
                'name'      => 'Contact Name',
                'key'       => '{contact_name}',
                'available' => [],
                'templates' => [
                    'ticket-survey-sent-to-contact',
                ],
            ],
            [
                'name'      => 'Survey Name',
                'key'       => '{survey_name}',
                'available' => [],
                'templates' => [
                    'ticket-survey-sent-to-contact',
                ],
            ],
            [
                'name'      => 'Survey Link',
                'key'       => '{survey_link}',
                'available' => [],
                'templates' => [
                    'ticket-survey-sent-to-contact',
                ],
            ],
        ];
    }

    public function format($data)
    {
        $fields['{ticket_id}'] = $data->ticket_id;
        $fields['{ticket_subject}'] = $data->ticket_subject;
        $fields['{ticket_date}'] = $data->ticket_date;
        $fields['{ticket_department}'] = $data->ticket_department;
        $fields['{ticket_status}'] = $data->ticket_status;
        $fields['{ticket_priority}'] = $data->ticket_priority;
        $fields['{ticket_service}'] = $data->ticket_service;
        $fields['{ticket_sub_service}'] = $data->ticket_sub_service;
        $fields['{customer_name}'] = $data->customer_name;
        $fields['{contact_name}'] = $data->contact_name;
        $fields['{survey_name}'] = $data->survey_name;
        $fields['{survey_link}'] = $data->survey_link;

        return $fields;
    }
}
