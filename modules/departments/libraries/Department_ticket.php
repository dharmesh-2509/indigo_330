<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Department_ticket
{
    private $ticket;
    
    private $smtp;

    private $replyToEmail;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->ticket = [];
        $this->smtp = [];
    }

    public function setTicket($ticket)
    {
        $this->ticket = $ticket;
    }

    public function getTicket()
    {
        return $this->ticket;
    }

    public function setTicketSMTP($smtp)
    {
        $this->smtp = $smtp;
    }

    public function getTicketSMTP()
    {
        return $this->smtp;
    }

    public function setReplyToEmail($replyTo)
    {
        $this->replyToEmail = $replyTo;
    }

    public function getReplyToEmail()
    {
        return $this->replyToEmail;
    }
}
