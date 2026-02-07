<?php

return [
    'base_port' => 8100,
    'base_path' => storage_path('face-recognition/tenants'),
    'systemd_path' => '/etc/systemd/system',
    'run_as_user' => 'www-data',
    'run_as_group' => 'www-data',
    'python_bin' => '/usr/bin/python3',
];
