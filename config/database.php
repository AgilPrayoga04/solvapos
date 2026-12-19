<?php
declare(strict_types=1);

return [
    'host' => getenv('SOLVAPOS_DB_HOST') ?: '127.0.0.1',
    'port' => getenv('SOLVAPOS_DB_PORT') ?: '3306',
    'name' => getenv('SOLVAPOS_DB_NAME') ?: 'solvapos_db',
    'user' => getenv('SOLVAPOS_DB_USER') ?: 'root',
    'pass' => getenv('SOLVAPOS_DB_PASS') ?: '',
    'store_name' => 'SolvaPOS · Kedai UMKM',
    'store_address' => 'Palembang, Sumatera Selatan',
];
