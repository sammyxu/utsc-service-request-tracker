<?php

declare(strict_types=1);

return [

    /*
    | The Demo Accounts panel on Sign In (D-24): one Sign In button per seeded
    | demo account, posting to the normal POST /sign-in. It puts the published
    | demo password in the page, so it shows only when this flag is true AND
    | APP_ENV is local. In any other environment the flag is ignored.
    */

    'show_accounts' => (bool) env('DEMO_SHOW_ACCOUNTS', false),

];
