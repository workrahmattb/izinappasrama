<?php

return [
    'timezone' => 'Asia/Jakarta',
    'cutoff' => env('PERMIT_CUTOFF', '23:59:59'),
    'cooldown' => (int) env('RFID_COOLDOWN', 5),
];
