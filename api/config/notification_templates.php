<?php

/*
|--------------------------------------------------------------------------
| Notification templates
|--------------------------------------------------------------------------
|
| The code decides which notifications exist: key => defaults. Seeding copies each into the
| notification_templates table, where wording and channels are edited in the admin. {name} style
| placeholders are replaced with the data passed to App\Support\Notify::send().
|
*/

return [

    'account.password_changed' => [
        'subject' => 'Your password was changed',
        'body' => 'Hello {name}, an administrator changed your password. If you did not expect this, contact your administrator.',
        'in_app' => true,
        'email' => true,
    ],

    'purchasing.price_changed' => [
        'subject' => 'Price change: {item}',
        'body' => '{supplier} charged {new} for {item}, {change} from the last price of {old}.',
        'in_app' => true,
        'email' => false,
    ],

];
