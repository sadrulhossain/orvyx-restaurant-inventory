<?php

/*
|--------------------------------------------------------------------------
| Settings
|--------------------------------------------------------------------------
|
| The only place settings are declared: key => definition. A definition has
|   type    string|text|email|boolean|integer|json|image|secret
|   default value used until the setting is edited (never stored just to hold it)
|   rules   Laravel validation rules for the value (PATCH sends only changed keys)
|   nested  rules for sub-keys of a json value, e.g. 'hours.*.closed'
|   public  true = included in GET /public/settings (secrets can never be public)
| Types: `image` settings are changed only through their upload endpoint; `secret`
| settings are stored encrypted, write-only (the API says whether one is set, never its value).
|
*/

return [

    'settings' => [
        'site_name' => ['type' => 'string', 'default' => 'Restaurant Inventory', 'public' => true, 'rules' => ['required', 'string', 'max:120']],
        'logo' => ['type' => 'image', 'default' => null, 'public' => true],
        'favicon' => ['type' => 'image', 'default' => null, 'public' => true],
        'address' => ['type' => 'text', 'default' => null, 'public' => true, 'rules' => ['nullable', 'string', 'max:500']],
        'phone' => ['type' => 'string', 'default' => null, 'public' => true, 'rules' => ['nullable', 'string', 'max:40']],
        'email' => ['type' => 'email', 'default' => null, 'public' => true, 'rules' => ['nullable', 'email', 'max:255']],
        // A delivery price that differs from the last price by more than this percent notifies purchasing.
        'price_alert_percent' => ['type' => 'integer', 'default' => 10, 'public' => false, 'rules' => ['required', 'integer', 'between:1,1000']],
        // Lots expiring within this many days (or already expired) are listed as expiry alerts.
        'expiry_alert_days' => ['type' => 'integer', 'default' => 7, 'public' => false, 'rules' => ['required', 'integer', 'between:0,365']],
        // A usage gap (after wastage) above this percent of expected usage is flagged in the variance report.
        'usage_variance_percent' => ['type' => 'integer', 'default' => 5, 'public' => false, 'rules' => ['required', 'integer', 'between:0,100']],
        // Audit entries older than this many days are removed by the daily audit:purge (never fewer than 30 days). 0 keeps everything.
        'audit_retention_days' => ['type' => 'integer', 'default' => 0, 'public' => false, 'rules' => ['required', 'integer', 'between:0,3650']],
    ],

];
