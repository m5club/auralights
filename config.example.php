<?php
/**
 * MySQL Backup Configuration
 *
 * Copy this file to config.php and update with your database credentials
 */

return [
    // Database Configuration
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'username' => 'your_username',
        'password' => 'your_password',
        'database' => 'your_database',
        'charset' => 'utf8mb4',
    ],

    // Backup Configuration
    'backup' => [
        // Directory where backups will be stored (must be writable)
        'path' => __DIR__ . '/backups',

        // Backup filename format (supports: {database}, {date}, {time}, {timestamp})
        'filename_format' => '{database}_{date}_{time}.sql',

        // Enable compression (requires gzip)
        'compress' => true,

        // Compression extension
        'compression_ext' => '.gz',

        // Keep backups for X days (0 = keep all)
        'retention_days' => 30,

        // Include CREATE DATABASE statement
        'add_drop_database' => false,

        // Include DROP TABLE statements
        'add_drop_table' => true,

        // Lock tables during backup
        'lock_tables' => true,

        // Add table structure
        'add_create_table' => true,

        // Add table data
        'add_data' => true,
    ],

    // Mysqldump Configuration
    'mysqldump' => [
        // Path to mysqldump binary (leave empty for auto-detect)
        'path' => '',

        // Additional mysqldump options
        'options' => [
            '--single-transaction',
            '--quick',
            '--lock-tables=false',
        ],
    ],

    // Logging Configuration
    'logging' => [
        // Enable logging
        'enabled' => true,

        // Log file path
        'path' => __DIR__ . '/logs/backup.log',

        // Log level (DEBUG, INFO, WARNING, ERROR)
        'level' => 'INFO',
    ],

    // Email Notification (optional)
    'email' => [
        // Enable email notifications
        'enabled' => false,

        // Send email on success
        'on_success' => false,

        // Send email on failure
        'on_failure' => true,

        // Recipient email
        'to' => 'admin@example.com',

        // Sender email
        'from' => 'backup@example.com',

        // Email subject format
        'subject_success' => 'MySQL Backup Success - {database}',
        'subject_failure' => 'MySQL Backup FAILED - {database}',
    ],
];
