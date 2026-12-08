<?php
declare(strict_types=1);

/*
 * Safe example only. Do not place real credentials in this tracked file.
 */
return [
    'host' => 'your-session-pooler-host.supabase.com',
    'port' => '5432',
    'database' => 'postgres',
    'username' => 'postgres.your-project-reference',
    'password' => 'replace-with-your-database-password',
    'sslmode' => 'require',
    'task_user_id' => '', // Existing Supabase Auth user UUID for localhost CRUD testing.
];

