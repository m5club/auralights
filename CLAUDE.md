# CLAUDE.md - AI Assistant Guide for Auralights MySQL Backup

> **Last Updated**: 2025-11-14
> **Project Version**: 1.0.0
> **Purpose**: Comprehensive guide for AI assistants working with this codebase

## Table of Contents

1. [Project Overview](#project-overview)
2. [Codebase Structure](#codebase-structure)
3. [Technology Stack](#technology-stack)
4. [Development Workflows](#development-workflows)
5. [Key Conventions](#key-conventions)
6. [File Organization](#file-organization)
7. [Security Considerations](#security-considerations)
8. [Testing Strategy](#testing-strategy)
9. [Common Tasks](#common-tasks)
10. [Git Workflow](#git-workflow)

---

## Project Overview

**Auralights** is a robust, production-ready PHP script for automating MySQL/MariaDB database backups. It's designed as a single-purpose utility with a focus on reliability, security, and ease of use.

### Core Features

- **Automated Database Backups**: Uses `mysqldump` for reliable database exports
- **Compression Support**: Optional gzip compression to reduce storage requirements
- **Automatic Rotation**: Deletes backups older than configured retention period
- **Comprehensive Logging**: Multi-level logging (DEBUG, INFO, WARNING, ERROR)
- **Email Notifications**: Optional success/failure notifications via PHP mail()
- **Flexible CLI**: Supports custom config files and database overrides
- **Error Handling**: Robust exception handling with detailed error reporting

### Project Philosophy

- **Simplicity First**: No complex dependencies or frameworks
- **Security-Conscious**: Proper shell escaping, credential protection
- **Production-Ready**: Comprehensive error handling and logging
- **Documentation-Driven**: Extensive README and inline documentation

---

## Codebase Structure

The project follows a minimal, flat structure:

```
/home/user/auralights/
├── backup.php              # Main executable script (423 lines)
├── config.example.php      # Configuration template (98 lines)
├── config.php              # User configuration (git-ignored, created by user)
├── README.md               # Comprehensive documentation (301 lines)
├── .gitignore              # Git exclusion rules
├── backups/                # Backup storage directory (git-ignored)
├── logs/                   # Log file directory (git-ignored)
└── .git/                   # Git repository metadata
```

### Key Files

| File | Lines | Purpose | Status |
|------|-------|---------|--------|
| `backup.php` | 423 | Main backup script with MySQLBackup class | Version controlled |
| `config.example.php` | 98 | Configuration template | Version controlled |
| `config.php` | N/A | Active configuration with credentials | **Git-ignored** |
| `README.md` | 301 | User documentation | Version controlled |
| `.gitignore` | 30 | Exclusion rules for sensitive files | Version controlled |

---

## Technology Stack

### Core Technologies

- **Language**: PHP 7.0 or higher (using OOP patterns)
- **Database**: MySQL 5.5+ or MariaDB 10.0+
- **Execution Model**: CLI-based (shebang: `#!/usr/bin/env php`)

### System Dependencies

- **mysqldump**: MySQL dump utility (bundled with MySQL/MariaDB)
- **gzip**: Compression utility (optional, for compression feature)
- **PHP mail()**: For email notifications (requires configured MTA)

### PHP Features Used

- Object-oriented programming (single class design)
- Exception handling (try-catch blocks)
- Command-line argument parsing (`getopt()`)
- Shell command execution (`exec()`, `shell_exec()`)
- File system operations (mkdir, file_put_contents, glob, unlink)
- Date/time functions
- String manipulation and formatting

### Architecture Pattern

**Single Responsibility Class**: The `MySQLBackup` class encapsulates all backup functionality:

```php
class MySQLBackup
{
    // Configuration and state
    private $config;
    private $startTime;
    private $logMessages = [];

    // Public API
    public function __construct($configPath = null)
    public function run($overrideDatabase = null)

    // Private implementation
    private function validateConfig()
    private function createBackupDirectory()
    private function performBackup()
    private function compressBackup($sourceFile)
    private function cleanOldBackups()
    private function generateFilename()
    private function getMysqldumpPath()
    private function sendEmail(...)
    private function log($level, $message)
    private function formatBytes($bytes)
    private function success($message)
    private function error($message)
}
```

---

## Development Workflows

### 1. Installation Workflow

```bash
# Clone repository
git clone <repository-url>
cd auralights

# Copy configuration template
cp config.example.php config.php

# Edit configuration
nano config.php  # Update database credentials and settings

# Create runtime directories
mkdir -p backups logs
chmod 755 backups logs

# Make script executable (optional)
chmod +x backup.php
```

### 2. Testing Workflow

```bash
# Test basic backup
php backup.php

# Test with custom config
php backup.php --config=/path/to/test-config.php

# Test database override
php backup.php --database=test_database

# Check logs
tail -f logs/backup.log

# Verify backup files
ls -lh backups/
```

### 3. Deployment Workflow

**Manual Deployment:**
```bash
# Copy files to production server
scp -r auralights/ user@server:/opt/

# Set up configuration on server
ssh user@server
cd /opt/auralights
cp config.example.php config.php
nano config.php  # Configure for production
chmod 600 config.php  # Secure credentials
```

**Automated Scheduling:**
```bash
# Edit crontab
crontab -e

# Add cron job (example: daily at 2 AM)
0 2 * * * /usr/bin/php /opt/auralights/backup.php
```

### 4. Maintenance Workflow

```bash
# Check recent backups
ls -lht backups/ | head -10

# View recent logs
tail -n 50 logs/backup.log

# Manual cleanup (if needed)
find backups/ -type f -mtime +30 -delete

# Test backup restoration
gunzip < backups/mydb_2025-10-23_143022.sql.gz | mysql -u user -p database_name
```

---

## Key Conventions

### Code Style

1. **Indentation**: 4 spaces (no tabs)
2. **Braces**: Opening brace on same line (K&R style)
3. **Naming Conventions**:
   - Classes: PascalCase (`MySQLBackup`)
   - Methods: camelCase (`performBackup`, `cleanOldBackups`)
   - Private methods: prefixed with `private`
   - Configuration keys: snake_case (`retention_days`, `add_drop_table`)

4. **Comments**:
   - PHPDoc blocks for all methods
   - Inline comments for complex logic
   - Configuration files heavily commented

### Configuration Conventions

**Configuration Structure** (see `config.example.php:8-98`):

```php
return [
    'db' => [...],           // Database connection settings
    'backup' => [...],       // Backup behavior configuration
    'mysqldump' => [...],    // mysqldump-specific settings
    'logging' => [...],      // Logging configuration
    'email' => [...],        // Notification settings
];
```

**Filename Placeholders** (see `backup.php:268-283`):
- `{database}` → Database name
- `{date}` → Current date (YYYY-MM-DD)
- `{time}` → Current time (HHMMSS)
- `{timestamp}` → Unix timestamp

### Security Conventions

1. **Shell Command Escaping** (see `backup.php:152-183`):
   - Use `escapeshellcmd()` for commands
   - Use `escapeshellarg()` for arguments
   - Never pass user input directly to shell

2. **Credential Protection**:
   - Store credentials in `config.php` (git-ignored)
   - Set file permissions: `chmod 600 config.php`
   - Never log passwords or sensitive data

3. **File Permissions**:
   - Backup directory: `chmod 700 backups/` (owner-only access)
   - Config file: `chmod 600 config.php` (owner read/write only)
   - Log directory: `chmod 755 logs/` (readable by backup script)

### Error Handling Conventions

**Pattern** (see `backup.php:43-96`):

```php
try {
    // Validation
    $this->validateConfig();

    // Execution
    $result = $this->performBackup();

    // Post-processing
    $this->cleanOldBackups();

    // Success logging and notification
    $this->log('INFO', 'Operation completed');

} catch (Exception $e) {
    // Error logging
    $this->log('ERROR', 'Operation failed: ' . $e->getMessage());

    // User notification
    $this->error($e->getMessage());

    // Email notification (if configured)
    if ($this->config['email']['enabled']) {
        $this->sendEmail(false, ...);
    }

    // Exit with error code
    exit(1);
}
```

### Logging Conventions

**Log Levels** (see `backup.php:362`):
- `DEBUG`: Detailed diagnostic information
- `INFO`: General informational messages
- `WARNING`: Warning messages (non-critical issues)
- `ERROR`: Error messages (critical failures)

**Log Format** (see `backup.php:369-370`):
```
[YYYY-MM-DD HH:MM:SS] [LEVEL] Message
```

**Example**:
```
[2025-10-23 14:30:22] [INFO] MySQL Backup Script started
[2025-10-23 14:30:22] [INFO] Created backup directory: /path/to/backups
[2025-10-23 14:30:23] [INFO] Backup created: mydb_2025-10-23_143022.sql
[2025-10-23 14:30:25] [INFO] Backup compressed: mydb_2025-10-23_143022.sql.gz
```

---

## File Organization

### Version-Controlled Files

Files that **should be** committed to git:

```
backup.php              # Main script
config.example.php      # Configuration template
README.md               # Documentation
.gitignore              # Git exclusions
CLAUDE.md               # This file (AI assistant guide)
```

### Git-Ignored Files

Files that **must not be** committed (see `.gitignore:1-30`):

```
config.php              # Contains database credentials
backups/                # Contains backup files
*.sql, *.sql.gz         # Backup files
logs/                   # Log files
*.log                   # Log files
.vscode/, .idea/        # IDE configurations
.DS_Store, Thumbs.db    # OS metadata
```

### Runtime-Generated Files

Files created during execution:

```
config.php                              # User configuration (manual)
backups/{database}_{date}_{time}.sql    # Backup files (automatic)
backups/{database}_{date}_{time}.sql.gz # Compressed backups (automatic)
logs/backup.log                         # Log file (automatic)
```

---

## Security Considerations

### Critical Security Rules

When working with this codebase, AI assistants MUST adhere to these rules:

1. **NEVER commit `config.php`**
   - Always verify `.gitignore` includes this file
   - If accidentally committed, immediately remove from git history

2. **NEVER log credentials**
   - Database passwords must not appear in logs
   - Check `backup.php:186-187` - credentials not logged

3. **ALWAYS escape shell commands**
   - Use `escapeshellcmd()` for command paths
   - Use `escapeshellarg()` for all arguments
   - See examples in `backup.php:152-183`

4. **ALWAYS validate user input**
   - Validate config file path before loading
   - Sanitize database names (currently uses `escapeshellarg()`)

5. **Recommend secure permissions**
   - `chmod 600 config.php` (owner read/write only)
   - `chmod 700 backups/` (owner full access only)
   - `chmod 755 logs/` (readable by all, writable by owner)

### Database User Best Practices

Recommend creating a dedicated backup user with minimal permissions:

```sql
CREATE USER 'backup_user'@'localhost' IDENTIFIED BY 'secure_password';
GRANT SELECT, LOCK TABLES, SHOW VIEW, EVENT, TRIGGER
  ON database_name.* TO 'backup_user'@'localhost';
FLUSH PRIVILEGES;
```

### Backup Security

1. **Encryption**: Backups are not encrypted by default
   - For sensitive data, recommend encrypting backups post-creation
   - Consider adding GPG encryption feature if requested

2. **Backup Location**: Should not be web-accessible
   - Default: `__DIR__ . '/backups'`
   - Recommend storing outside document root

3. **Secure Transmission**: For remote backups
   - Use SCP/SFTP for transferring backups
   - Use SSH keys instead of passwords

---

## Testing Strategy

### Current Testing Approach

**No automated testing framework** is currently implemented. Testing is manual:

1. **Manual Functional Testing**:
   ```bash
   # Test basic backup
   php backup.php

   # Verify backup file exists
   ls -lh backups/

   # Test restoration
   gunzip < backup.sql.gz | mysql -u user -p test_db
   ```

2. **Log-Based Verification**:
   ```bash
   # Check for errors in logs
   grep ERROR logs/backup.log

   # Verify successful completion
   tail -10 logs/backup.log
   ```

### Recommended Testing Additions

If adding automated testing, consider:

1. **PHPUnit** for unit testing:
   - Test `generateFilename()` with various formats
   - Test `formatBytes()` with different sizes
   - Test `validateConfig()` with invalid configs

2. **Integration Tests**:
   - Test full backup flow with test database
   - Test compression/decompression
   - Test restoration process

3. **Security Tests**:
   - Verify shell escaping prevents injection
   - Test with malicious database names
   - Verify credential protection

---

## Common Tasks

### Adding a New Feature

**Example: Add support for PostgreSQL**

1. **Plan the changes**:
   - Identify affected methods (`performBackup`, `getMysqldumpPath`)
   - Determine config changes needed
   - Consider backward compatibility

2. **Update configuration**:
   ```php
   'db' => [
       'type' => 'mysql',  // Add database type
       // ... existing fields
   ],
   ```

3. **Modify backup method**:
   ```php
   private function performBackup()
   {
       if ($this->config['db']['type'] === 'postgresql') {
           return $this->performPostgresBackup();
       }
       // ... existing MySQL logic
   }
   ```

4. **Update documentation**:
   - Update `README.md` with PostgreSQL instructions
   - Update `config.example.php` with new options
   - Update `CLAUDE.md` (this file)

### Fixing a Bug

**Example Process**:

1. **Reproduce the issue**:
   - Create test case or scenario
   - Check logs for error details

2. **Locate the bug**:
   - Review stack trace or log output
   - Identify affected method

3. **Fix and test**:
   - Make minimal changes to fix issue
   - Test fix with original scenario
   - Check for regressions

4. **Update documentation**:
   - Add to troubleshooting section if common issue
   - Update inline comments if logic changed

### Modifying Configuration

When adding new configuration options:

1. **Add to `config.example.php`** with:
   - Descriptive comment
   - Sensible default value
   - Example values if applicable

2. **Update `README.md`**:
   - Add to configuration section
   - Include usage examples

3. **Add validation** in `validateConfig()`:
   ```php
   if (!isset($this->config['backup']['new_option'])) {
       throw new Exception("Missing required option: new_option");
   }
   ```

### Improving Security

When making security improvements:

1. **Review shell command usage**:
   - Ensure all arguments use `escapeshellarg()`
   - Verify no direct user input reaches shell

2. **Check credential handling**:
   - Passwords never logged
   - Sensitive data not exposed in error messages

3. **Update documentation**:
   - Add to "Security Considerations" in README
   - Update permission recommendations

---

## Git Workflow

### Branch Strategy

- **Main Branch**: `master` or `main` (stable, production-ready)
- **Feature Branches**: `feature/<feature-name>` or `claude/<session-id>`
- **Hotfix Branches**: `hotfix/<issue-description>`

### Current Branch

When working on GitHub issues:
- Develop on: `claude/claude-md-mhz63fwxrtzrwx64-012xETmo46xFeM4bFfSq4VvH`
- Push to this branch when changes are complete
- Create pull request to main branch

### Commit Message Conventions

Use descriptive, conventional commit messages:

```bash
# Good examples
git commit -m "Add PostgreSQL support to backup script"
git commit -m "Fix shell escaping vulnerability in database name"
git commit -m "Update README with new configuration options"
git commit -m "Refactor email notification method for clarity"

# Bad examples
git commit -m "fixes"
git commit -m "update"
git commit -m "WIP"
```

### Pre-Commit Checklist

Before committing, verify:

- [ ] No `config.php` in staged files
- [ ] No backup files (*.sql, *.sql.gz) in staged files
- [ ] No log files in staged files
- [ ] `.gitignore` is up to date
- [ ] Code follows project conventions
- [ ] Documentation updated if needed
- [ ] Manual testing completed

### Push and Pull Request Process

```bash
# Ensure on correct branch
git checkout claude/claude-md-mhz63fwxrtzrwx64-012xETmo46xFeM4bFfSq4VvH

# Stage changes
git add backup.php config.example.php README.md CLAUDE.md

# Commit with descriptive message
git commit -m "Add comprehensive CLAUDE.md for AI assistant guidance"

# Push to remote (with retry logic for network issues)
git push -u origin claude/claude-md-mhz63fwxrtzrwx64-012xETmo46xFeM4bFfSq4VvH

# Create pull request (via web interface or gh CLI)
gh pr create --title "Add CLAUDE.md documentation" \
  --body "Comprehensive guide for AI assistants working with this codebase"
```

---

## AI Assistant Guidelines

### When Analyzing Code

1. **Understand the context**:
   - This is a single-purpose utility, not a complex application
   - Focus on reliability and security over features
   - Keep changes minimal and well-documented

2. **Security first**:
   - Always check shell escaping
   - Verify credentials are protected
   - Consider injection vulnerabilities

3. **Maintain simplicity**:
   - Don't introduce unnecessary dependencies
   - Keep the single-class architecture
   - Avoid over-engineering solutions

### When Making Changes

1. **Read before modifying**:
   - Review entire file before editing
   - Understand method interactions
   - Check configuration dependencies

2. **Test thoroughly**:
   - Provide manual testing instructions
   - Consider edge cases
   - Think about backward compatibility

3. **Document comprehensively**:
   - Update inline comments
   - Update README.md
   - Update this CLAUDE.md file

### When Answering Questions

1. **Reference specific lines**:
   - Use format: `backup.php:152-183`
   - Quote relevant code sections
   - Explain context and purpose

2. **Provide examples**:
   - Show configuration examples
   - Demonstrate CLI usage
   - Include expected output

3. **Consider security implications**:
   - Highlight security concerns
   - Recommend best practices
   - Warn about potential vulnerabilities

---

## Quick Reference

### File Locations

```
Main Script:        /home/user/auralights/backup.php
Config Template:    /home/user/auralights/config.example.php
User Config:        /home/user/auralights/config.php (git-ignored)
Documentation:      /home/user/auralights/README.md
AI Guide:           /home/user/auralights/CLAUDE.md
Backup Directory:   /home/user/auralights/backups/ (git-ignored)
Log Directory:      /home/user/auralights/logs/ (git-ignored)
```

### Key Methods

| Method | Location | Purpose |
|--------|----------|---------|
| `__construct()` | `backup.php:22-36` | Initialize and load config |
| `run()` | `backup.php:41-96` | Main backup execution flow |
| `validateConfig()` | `backup.php:101-115` | Validate configuration |
| `performBackup()` | `backup.php:139-202` | Execute mysqldump |
| `compressBackup()` | `backup.php:207-232` | Gzip compression |
| `cleanOldBackups()` | `backup.php:237-263` | Rotation/cleanup |
| `log()` | `backup.php:354-383` | Logging with levels |

### CLI Usage

```bash
# Basic
php backup.php

# Custom config
php backup.php --config=/path/to/config.php

# Override database
php backup.php --database=mydb

# Combined
php backup.php --config=/etc/backup.php --database=mydb
```

### Configuration Sections

- `db`: Database connection (host, port, username, password, database)
- `backup`: Backup behavior (path, compression, retention)
- `mysqldump`: mysqldump settings (path, options)
- `logging`: Log settings (enabled, path, level)
- `email`: Notifications (enabled, to, from, subjects)

---

## Changelog

### 2025-11-14
- Initial creation of CLAUDE.md
- Documented current codebase structure (v1.0.0)
- Added comprehensive guidelines for AI assistants
- Included security considerations and best practices

---

## Additional Resources

- **Main Documentation**: See `README.md` for user-facing documentation
- **Configuration Reference**: See `config.example.php` for all options
- **Code Documentation**: See inline PHPDoc comments in `backup.php`

---

**End of CLAUDE.md** - This document should be updated whenever significant changes are made to the codebase structure, conventions, or workflows.
