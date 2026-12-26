<?php

return [
    'timezone' => env('TICKET_TIMEZONE', 'Asia/Almaty'),
    'submit_per_session' => (int) env('TICKET_SUBMIT_PER_SESSION', 5),
    'submit_per_ip' => (int) env('TICKET_SUBMIT_PER_IP', 60),
];
