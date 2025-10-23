#!/usr/bin/env php
<?php
/**
 * MySQL Database Backup Script
 *
 * This script creates backups of MySQL databases using mysqldump
 * with support for compression, rotation, and logging.
 *
 * Usage:
 *   php backup.php [--config=path/to/config.php] [--database=dbname]
 *
 * @author Auralights MySQL Backup
 * @version 1.0.0
 */

class MySQLBackup
{
    private $config;
    private $startTime;
    private $logMessages = [];

    public function __construct($configPath = null)
    {
        $this->startTime = microtime(true);

        // Load configuration
        $configPath = $configPath ?: __DIR__ . '/config.php';
        if (!file_exists($configPath)) {
            $this->error("Configuration file not found: {$configPath}");
            $this->error("Please copy config.example.php to config.php and update settings.");
            exit(1);
        }

        $this->config = require $configPath;
        $this->log('INFO', 'MySQL Backup Script started');
    }

    /**
     * Run the backup process
     */
    public function run($overrideDatabase = null)
    {
        try {
            // Override database if specified
            if ($overrideDatabase) {
                $this->config['db']['database'] = $overrideDatabase;
                $this->log('INFO', "Database override: {$overrideDatabase}");
            }

            // Validate configuration
            $this->validateConfig();

            // Create backup directory if it doesn't exist
            $this->createBackupDirectory();

            // Perform backup
            $backupFile = $this->performBackup();

            // Compress backup if enabled
            if ($this->config['backup']['compress']) {
                $backupFile = $this->compressBackup($backupFile);
            }

            // Clean old backups
            $this->cleanOldBackups();

            // Success
            $duration = round(microtime(true) - $this->startTime, 2);
            $fileSize = $this->formatBytes(filesize($backupFile));
            $this->log('INFO', "Backup completed successfully in {$duration}s");
            $this->log('INFO', "Backup file: {$backupFile} ({$fileSize})");

            // Send notification
            if ($this->config['email']['enabled'] && $this->config['email']['on_success']) {
                $this->sendEmail(true, $backupFile, $fileSize, $duration);
            }

            $this->success("Backup completed successfully!");
            $this->success("File: {$backupFile}");
            $this->success("Size: {$fileSize}");
            $this->success("Duration: {$duration}s");

            return true;

        } catch (Exception $e) {
            $this->log('ERROR', 'Backup failed: ' . $e->getMessage());
            $this->error('Backup failed: ' . $e->getMessage());

            // Send failure notification
            if ($this->config['email']['enabled'] && $this->config['email']['on_failure']) {
                $this->sendEmail(false, null, null, null, $e->getMessage());
            }

            exit(1);
        }
    }

    /**
     * Validate configuration
     */
    private function validateConfig()
    {
        $required = ['db', 'backup'];
        foreach ($required as $key) {
            if (!isset($this->config[$key])) {
                throw new Exception("Missing required configuration: {$key}");
            }
        }

        if (empty($this->config['db']['database'])) {
            throw new Exception("Database name is required");
        }

        $this->log('DEBUG', 'Configuration validated');
    }

    /**
     * Create backup directory
     */
    private function createBackupDirectory()
    {
        $backupPath = $this->config['backup']['path'];

        if (!is_dir($backupPath)) {
            if (!mkdir($backupPath, 0755, true)) {
                throw new Exception("Failed to create backup directory: {$backupPath}");
            }
            $this->log('INFO', "Created backup directory: {$backupPath}");
        }

        if (!is_writable($backupPath)) {
            throw new Exception("Backup directory is not writable: {$backupPath}");
        }
    }

    /**
     * Perform the backup using mysqldump
     */
    private function performBackup()
    {
        $db = $this->config['db'];
        $backup = $this->config['backup'];

        // Generate filename
        $filename = $this->generateFilename();
        $backupFile = $this->config['backup']['path'] . '/' . $filename;

        // Get mysqldump path
        $mysqldumpPath = $this->getMysqldumpPath();

        // Build mysqldump command
        $command = sprintf(
            '%s --host=%s --port=%d --user=%s --password=%s',
            escapeshellcmd($mysqldumpPath),
            escapeshellarg($db['host']),
            intval($db['port']),
            escapeshellarg($db['username']),
            escapeshellarg($db['password'])
        );

        // Add options from config
        if (isset($this->config['mysqldump']['options'])) {
            foreach ($this->config['mysqldump']['options'] as $option) {
                $command .= ' ' . escapeshellarg($option);
            }
        }

        // Add backup options
        if ($backup['add_drop_database']) {
            $command .= ' --add-drop-database';
        }
        if ($backup['add_drop_table']) {
            $command .= ' --add-drop-table';
        }
        if (!$backup['add_data']) {
            $command .= ' --no-data';
        }

        // Add database name
        $command .= ' ' . escapeshellarg($db['database']);

        // Redirect to file
        $command .= ' > ' . escapeshellarg($backupFile) . ' 2>&1';

        $this->log('DEBUG', "Executing mysqldump command");
        $this->log('DEBUG', "Database: {$db['database']}");

        // Execute command
        exec($command, $output, $returnCode);

        if ($returnCode !== 0) {
            $errorMsg = implode("\n", $output);
            throw new Exception("mysqldump failed with return code {$returnCode}: {$errorMsg}");
        }

        if (!file_exists($backupFile) || filesize($backupFile) === 0) {
            throw new Exception("Backup file was not created or is empty");
        }

        $this->log('INFO', "Backup created: {$backupFile}");
        return $backupFile;
    }

    /**
     * Compress backup file
     */
    private function compressBackup($sourceFile)
    {
        $compressedFile = $sourceFile . $this->config['backup']['compression_ext'];

        $this->log('INFO', 'Compressing backup...');

        // Use gzip compression
        $command = sprintf(
            'gzip -c %s > %s',
            escapeshellarg($sourceFile),
            escapeshellarg($compressedFile)
        );

        exec($command, $output, $returnCode);

        if ($returnCode !== 0) {
            $this->log('WARNING', 'Compression failed, keeping uncompressed backup');
            return $sourceFile;
        }

        // Remove original file
        unlink($sourceFile);

        $this->log('INFO', "Backup compressed: {$compressedFile}");
        return $compressedFile;
    }

    /**
     * Clean old backups based on retention policy
     */
    private function cleanOldBackups()
    {
        $retentionDays = $this->config['backup']['retention_days'];

        if ($retentionDays <= 0) {
            return; // Keep all backups
        }

        $backupPath = $this->config['backup']['path'];
        $cutoffTime = time() - ($retentionDays * 86400);

        $files = glob($backupPath . '/*.sql*');
        $deletedCount = 0;

        foreach ($files as $file) {
            if (filemtime($file) < $cutoffTime) {
                if (unlink($file)) {
                    $deletedCount++;
                    $this->log('DEBUG', "Deleted old backup: " . basename($file));
                }
            }
        }

        if ($deletedCount > 0) {
            $this->log('INFO', "Cleaned {$deletedCount} old backup(s)");
        }
    }

    /**
     * Generate backup filename
     */
    private function generateFilename()
    {
        $format = $this->config['backup']['filename_format'];
        $database = $this->config['db']['database'];

        $replacements = [
            '{database}' => $database,
            '{date}' => date('Y-m-d'),
            '{time}' => date('His'),
            '{timestamp}' => time(),
        ];

        $filename = str_replace(array_keys($replacements), array_values($replacements), $format);

        return $filename;
    }

    /**
     * Get mysqldump path
     */
    private function getMysqldumpPath()
    {
        if (!empty($this->config['mysqldump']['path'])) {
            return $this->config['mysqldump']['path'];
        }

        // Try to find mysqldump in PATH
        $command = 'which mysqldump 2>/dev/null';
        $path = trim(shell_exec($command));

        if (empty($path)) {
            // Try common locations
            $commonPaths = [
                '/usr/bin/mysqldump',
                '/usr/local/bin/mysqldump',
                '/usr/local/mysql/bin/mysqldump',
            ];

            foreach ($commonPaths as $commonPath) {
                if (file_exists($commonPath)) {
                    return $commonPath;
                }
            }

            throw new Exception("mysqldump not found. Please specify path in config.");
        }

        return $path;
    }

    /**
     * Send email notification
     */
    private function sendEmail($success, $backupFile, $fileSize, $duration, $error = null)
    {
        $config = $this->config['email'];
        $database = $this->config['db']['database'];

        $subject = $success ? $config['subject_success'] : $config['subject_failure'];
        $subject = str_replace('{database}', $database, $subject);

        $message = "MySQL Backup Report\n";
        $message .= "==================\n\n";
        $message .= "Database: {$database}\n";
        $message .= "Timestamp: " . date('Y-m-d H:i:s') . "\n";
        $message .= "Status: " . ($success ? 'SUCCESS' : 'FAILED') . "\n\n";

        if ($success) {
            $message .= "Backup File: {$backupFile}\n";
            $message .= "File Size: {$fileSize}\n";
            $message .= "Duration: {$duration}s\n";
        } else {
            $message .= "Error: {$error}\n";
        }

        $headers = "From: {$config['from']}\r\n";
        $headers .= "X-Mailer: MySQL Backup Script\r\n";

        mail($config['to'], $subject, $message, $headers);

        $this->log('DEBUG', 'Email notification sent');
    }

    /**
     * Log message
     */
    private function log($level, $message)
    {
        $logConfig = $this->config['logging'] ?? ['enabled' => false];

        if (!$logConfig['enabled']) {
            return;
        }

        $levels = ['DEBUG' => 0, 'INFO' => 1, 'WARNING' => 2, 'ERROR' => 3];
        $configLevel = $logConfig['level'] ?? 'INFO';

        if ($levels[$level] < $levels[$configLevel]) {
            return;
        }

        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[{$timestamp}] [{$level}] {$message}\n";

        $this->logMessages[] = $logMessage;

        // Write to log file
        $logPath = $logConfig['path'];
        $logDir = dirname($logPath);

        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        file_put_contents($logPath, $logMessage, FILE_APPEND | LOCK_EX);
    }

    /**
     * Format bytes to human readable
     */
    private function formatBytes($bytes)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);

        return round($bytes, 2) . ' ' . $units[$pow];
    }

    /**
     * Output success message
     */
    private function success($message)
    {
        echo "\033[0;32m✓\033[0m {$message}\n";
    }

    /**
     * Output error message
     */
    private function error($message)
    {
        echo "\033[0;31m✗\033[0m {$message}\n";
    }
}

// Parse command line arguments
$options = getopt('', ['config:', 'database:']);
$configPath = $options['config'] ?? null;
$database = $options['database'] ?? null;

// Run backup
$backup = new MySQLBackup($configPath);
$backup->run($database);
