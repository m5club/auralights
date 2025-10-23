# MySQL Backup Script

A robust PHP script for backing up MySQL databases with support for compression, automatic rotation, logging, and email notifications.

## Features

- **Automated Backups**: Uses mysqldump for reliable database backups
- **Compression**: Optional gzip compression to save disk space
- **Backup Rotation**: Automatically delete backups older than specified retention period
- **Logging**: Detailed logging with configurable log levels
- **Email Notifications**: Optional email alerts on success or failure
- **Flexible Configuration**: Easy-to-customize configuration file
- **Command Line Interface**: Simple CLI with options for custom database names
- **Error Handling**: Comprehensive error handling and reporting

## Requirements

- PHP 7.0 or higher
- MySQL or MariaDB
- `mysqldump` command-line utility
- `gzip` (optional, for compression)
- Write permissions for backup and log directories

## Installation

1. Clone or download this repository:
   ```bash
   git clone <repository-url>
   cd auralights
   ```

2. Copy the example configuration file:
   ```bash
   cp config.example.php config.php
   ```

3. Edit `config.php` with your database credentials and preferences:
   ```bash
   nano config.php
   ```

4. Make the backup script executable (optional):
   ```bash
   chmod +x backup.php
   ```

5. Create necessary directories:
   ```bash
   mkdir -p backups logs
   chmod 755 backups logs
   ```

## Configuration

Edit `config.php` to customize the backup behavior:

### Database Settings
```php
'db' => [
    'host' => 'localhost',
    'port' => 3306,
    'username' => 'your_username',
    'password' => 'your_password',
    'database' => 'your_database',
],
```

### Backup Settings
```php
'backup' => [
    'path' => __DIR__ . '/backups',          // Backup directory
    'filename_format' => '{database}_{date}_{time}.sql',
    'compress' => true,                       // Enable gzip compression
    'retention_days' => 30,                   // Keep backups for 30 days
    'add_drop_database' => false,
    'add_drop_table' => true,
],
```

### Logging Settings
```php
'logging' => [
    'enabled' => true,
    'path' => __DIR__ . '/logs/backup.log',
    'level' => 'INFO',  // DEBUG, INFO, WARNING, ERROR
],
```

### Email Notifications
```php
'email' => [
    'enabled' => false,
    'on_success' => false,
    'on_failure' => true,
    'to' => 'admin@example.com',
    'from' => 'backup@example.com',
],
```

## Usage

### Basic Usage

Run the backup script:
```bash
php backup.php
```

### Custom Configuration File

Use a different configuration file:
```bash
php backup.php --config=/path/to/custom-config.php
```

### Backup Specific Database

Override the database name from config:
```bash
php backup.php --database=another_database
```

### Combined Options

```bash
php backup.php --config=/etc/backup/config.php --database=mydb
```

## Automation with Cron

To run backups automatically, add a cron job:

```bash
# Edit crontab
crontab -e

# Add one of these lines:

# Daily backup at 2:00 AM
0 2 * * * /usr/bin/php /path/to/auralights/backup.php

# Daily backup at midnight
0 0 * * * cd /path/to/auralights && /usr/bin/php backup.php

# Backup every 6 hours
0 */6 * * * /usr/bin/php /path/to/auralights/backup.php

# Weekly backup (Sunday at 3:00 AM)
0 3 * * 0 /usr/bin/php /path/to/auralights/backup.php
```

## Output

### Successful Backup
```
✓ Backup completed successfully!
✓ File: /path/to/backups/mydb_2025-10-23_143022.sql.gz
✓ Size: 2.45 MB
✓ Duration: 3.21s
```

### Failed Backup
```
✗ Backup failed: mysqldump not found. Please specify path in config.
```

## Backup File Naming

The filename format supports these placeholders:

- `{database}` - Database name
- `{date}` - Current date (YYYY-MM-DD)
- `{time}` - Current time (HHMMSS)
- `{timestamp}` - Unix timestamp

Example: `mydb_2025-10-23_143022.sql`

## Security Considerations

1. **Protect Configuration File**: The `config.php` file contains sensitive credentials
   ```bash
   chmod 600 config.php
   ```

2. **Secure Backup Directory**: Ensure backup directory is not web-accessible
   ```bash
   chmod 700 backups
   ```

3. **Use .gitignore**: Never commit `config.php` to version control

4. **Database User Permissions**: Create a dedicated backup user with minimal permissions:
   ```sql
   CREATE USER 'backup_user'@'localhost' IDENTIFIED BY 'secure_password';
   GRANT SELECT, LOCK TABLES, SHOW VIEW, EVENT, TRIGGER ON your_database.* TO 'backup_user'@'localhost';
   FLUSH PRIVILEGES;
   ```

## Troubleshooting

### mysqldump not found
If you see "mysqldump not found", specify the path in config:
```php
'mysqldump' => [
    'path' => '/usr/bin/mysqldump',
],
```

Find mysqldump location:
```bash
which mysqldump
```

### Permission Denied
Ensure directories are writable:
```bash
chmod 755 backups logs
```

### Empty Backup Files
Check database credentials and user permissions. Review logs at `logs/backup.log`.

### Compression Not Working
Ensure gzip is installed:
```bash
# Ubuntu/Debian
sudo apt-get install gzip

# CentOS/RHEL
sudo yum install gzip
```

## Restore from Backup

### Uncompressed Backup
```bash
mysql -u username -p database_name < backup_file.sql
```

### Compressed Backup
```bash
gunzip < backup_file.sql.gz | mysql -u username -p database_name
```

### Alternative Restore Method
```bash
# Decompress first
gunzip backup_file.sql.gz

# Then restore
mysql -u username -p database_name < backup_file.sql
```

## Log Files

Logs are stored in `logs/backup.log` with format:
```
[2025-10-23 14:30:22] [INFO] MySQL Backup Script started
[2025-10-23 14:30:22] [INFO] Created backup directory: /path/to/backups
[2025-10-23 14:30:23] [INFO] Backup created: mydb_2025-10-23_143022.sql
[2025-10-23 14:30:25] [INFO] Backup compressed: mydb_2025-10-23_143022.sql.gz
[2025-10-23 14:30:25] [INFO] Backup completed successfully in 3.21s
```

## Advanced Configuration

### Custom mysqldump Options

Add custom options to mysqldump:
```php
'mysqldump' => [
    'options' => [
        '--single-transaction',
        '--quick',
        '--lock-tables=false',
        '--routines',
        '--triggers',
        '--events',
    ],
],
```

### Multiple Database Backups

Create multiple config files for different databases and run separate backups:
```bash
php backup.php --config=config-db1.php
php backup.php --config=config-db2.php
```

## License

This project is provided as-is for educational and commercial use.

## Support

For issues and feature requests, please use the issue tracker in the repository.

## Version

Current version: 1.0.0
