<?php

namespace App\Support;

class AdminNotificationRecipients
{
    /**
     * Return unique, normalized, syntactically valid configured addresses.
     * Invalid entries are discarded; this never discovers admin accounts or
     * falls back to the public contact address.
     *
     * @return list<string>
     */
    public function validEmails(): array
    {
        $configured = config('admin-notifications.emails', '');

        if (! is_string($configured) || trim($configured) === '') {
            return [];
        }

        $emails = [];

        foreach (explode(',', $configured) as $candidate) {
            $email = strtolower(trim($candidate));

            if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                continue;
            }

            $emails[$email] = $email;
        }

        return array_values($emails);
    }
}
