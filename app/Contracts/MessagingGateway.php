<?php

namespace App\Contracts;

interface MessagingGateway
{
    /**
     * Send notification message to a user recipient.
     *
     * @param  string  $recipient  (phone number or email)
     */
    public function sendMessage(string $recipient, string $template, array $variables = []): bool;
}
