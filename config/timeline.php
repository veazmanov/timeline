<?php

return [
    // Email addresses that may sign in and edit. Comma-separated in .env.
    'editors' => array_values(array_filter(array_map(
        fn ($e) => strtolower(trim($e)),
        explode(',', (string) env('TIMELINE_EDITORS', '')),
    ))),

    // How long a sign-in link stays valid, in minutes.
    'link_minutes' => (int) env('TIMELINE_LINK_MINUTES', 30),
];
