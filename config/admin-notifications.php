<?php

return [
    /*
    | Comma-separated, explicitly approved internal recipients. Keep addresses
    | in each environment's .env; never use the public contacts.email setting.
    */
    'emails' => env('ADMIN_NOTIFICATION_EMAILS', ''),

    /*
    | Optional Reply-To address for admin notifications. Leave blank unless it
    | is a real, monitored mailbox. Invalid or empty values are ignored.
    */
    'reply_to' => env('ADMIN_NOTIFICATION_REPLY_TO', ''),
];
