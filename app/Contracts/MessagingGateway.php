<?php

namespace App\Contracts;

interface MessagingGateway
{
    /**
     * Send notification message to a user recipient.
     *
     * @param string $recipient (phone number or email)
     * @param string $template
     * @param array $variables
     * @return bool
     */
    public function sendMessage(string $recipient, string $template, array $variables = []): bool;
}
