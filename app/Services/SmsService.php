<?php

namespace App\Services;

use Twilio\Rest\Client;

class SmsService
{
    protected $client;
    protected $from;

    public function __construct()
    {
        $sid = config('services.twilio.sid');
        $token = config('services.twilio.auth_token');
        $this->from = config('services.twilio.phone_number');

        if ($sid && $token) {
            $this->client = new Client($sid, $token);
        }
    }

    public function send($to, $message)
    {
        if (!$this->client) {
            // Log or handle missing Twilio credentials
            return false;
        }

        try {
            $this->client->messages->create($to, [
                'from' => $this->from,
                'body' => $message,
            ]);
            return true;
        } catch (\Exception $e) {
            report($e);
            return false;
        }
    }
}
