<?php

namespace App\Console\Commands;

use App\Repositories\DatabaseBackupRepository;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ManualDatabaseBackup extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:backup
                            {--backup-id= : The ID of the backup record to update}
                            {--filepath= : The file path where backup should be saved}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a database backup';

    /**
     * Execute the console command.
     */
    public function handle(DatabaseBackupRepository $repository)
    {
        // Set execution time limit for long-running backups (0 = unlimited)
        set_time_limit(0);
        // Increase memory limit for large database backups
        ini_set('memory_limit', '512M');

        $backupId = $this->option('backup-id');
        $filepath = $this->option('filepath');

        if (! $backupId || ! $filepath) {
            $this->error('Missing required options: backup-id and filepath');

            return Command::FAILURE;
        }

        try {
            $connection = DB::getDefaultConnection();
            $config = config("database.connections.{$connection}");
            $driver = $config['driver'];

            $backup = $repository->show($backupId);
            if (! $backup) {
                $this->error('Backup record not found');

                return Command::FAILURE;
            }

            // Perform backup based on database driver
            if ($driver === 'mysql' || $driver === 'mariadb') {
                $this->createMysqlBackup($config, $filepath, $backup, $repository);
            } elseif ($driver === 'pgsql') {
                $this->createPostgresBackup($config, $filepath, $backup, $repository);
            } elseif ($driver === 'sqlite') {
                $this->createSqliteBackup($config, $filepath, $backup, $repository);
            } else {
                throw new Exception("Unsupported database driver: {$driver}");
            }

            $this->info('Database backup created successfully');

            return Command::SUCCESS;

        } catch (Exception $e) {
            $this->error('Database backup error: '.$e->getMessage());

            // Update backup status to failed
            if (isset($backup)) {
                $repository->update($backupId, [
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                ]);
            }

            return Command::FAILURE;
        }
    }

    protected function createMysqlBackup($config, $filepath, $backup, $repository)
    {
        $mysqldumpPath = $this->findMysqldumpPath();

        if (! $mysqldumpPath) {
            $installInstructions = $this->getMysqlInstallInstructions();
            throw new Exception("mysqldump command not found.\n\n{$installInstructions}");
        }

        // Create temporary file for initial dump
        $tempFilepath = $filepath.'.tmp';

        /*
         * The password goes via the ENVIRONMENT, never on the command line.
         *
         * argv is world-readable in `ps` on this host, which also runs an
         * unrelated project - so `--password=...` handed the database password
         * to anyone who could list processes during the dump. MYSQL_PWD is what
         * mysqldump reads instead, and it is what app/Console/Commands/
         * TenantsBackup.php already uses.
         */
        $command = sprintf(
            '%s --host=%s --port=%s --user=%s --skip-comments %s > %s 2>/dev/null',
            escapeshellarg($mysqldumpPath),
            escapeshellarg($config['host']),
            escapeshellarg($config['port']),
            escapeshellarg($config['username']),
            escapeshellarg($config['database']),
            escapeshellarg($tempFilepath)
        );

        $previousPassword = getenv('MYSQL_PWD');
        putenv('MYSQL_PWD='.$config['password']);

        try {
            exec($command, $output, $returnVar);
        } finally {
            // Restore, so the value does not linger for anything else running
            // in this process.
            $previousPassword === false
                ? putenv('MYSQL_PWD')
                : putenv('MYSQL_PWD='.$previousPassword);
        }

        if ($returnVar !== 0 || ! file_exists($tempFilepath) || filesize($tempFilepath) === 0) {
            // Clean up temp file if it exists
            if (file_exists($tempFilepath)) {
                unlink($tempFilepath);
            }
            $errorMessage = ! empty($output) ? implode("\n", $output) : 'MySQL backup command failed';
            throw new Exception($errorMessage);
        }

        // Remove header and footer sections from the backup file
        $this->cleanBackupFile($tempFilepath, $filepath);

        // Clean up temporary file
        if (file_exists($tempFilepath)) {
            unlink($tempFilepath);
        }

        $this->updateBackupSuccess($backup, $filepath, $repository);
    }

    /**
     * Remove header and footer sections from backup file
     *
     * @param  string  $inputFile
     * @param  string  $outputFile
     * @return void
     */
    protected function cleanBackupFile($inputFile, $outputFile)
    {
        $lines = file($inputFile, FILE_IGNORE_NEW_LINES);

        if (empty($lines)) {
            throw new Exception('Backup file is empty');
        }

        // Remove header section (mysqldump warnings and SET statements)
        // Typically lines 1-17 contain header comments and SET statements
        $headerPatterns = [
            '/^mysqldump:/',
            '/^-- MySQL dump/',
            '/^-- Host:/',
            '/^-- Server version/',
            '/^\/\*!40101 SET @OLD_/',
            '/^\/\*!50503 SET NAMES/',
            '/^\/\*!40103 SET @OLD_TIME_ZONE/',
            '/^\/\*!40103 SET TIME_ZONE/',
            '/^\/\*!40014 SET @OLD_/',
            '/^\/\*!40101 SET @OLD_SQL_MODE/',
            '/^\/\*!40111 SET @OLD_SQL_NOTES/',
        ];

        // Remove footer section (SET statements restoring original values)
        $footerPatterns = [
            '/^\/\*!40103 SET TIME_ZONE=@OLD_TIME_ZONE/',
            '/^\/\*!40101 SET SQL_MODE=@OLD_SQL_MODE/',
            '/^\/\*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS/',
            '/^\/\*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS/',
            '/^\/\*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT/',
            '/^\/\*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS/',
            '/^\/\*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION/',
            '/^\/\*!40111 SET SQL_NOTES=@OLD_SQL_NOTES/',
        ];

        $cleanedLines = [];

        foreach ($lines as $line) {
            $isHeader = false;
            $isFooter = false;

            // Check if line matches header patterns
            foreach ($headerPatterns as $pattern) {
                if (preg_match($pattern, $line)) {
                    $isHeader = true;
                    break;
                }
            }

            // Check if line matches footer patterns
            foreach ($footerPatterns as $pattern) {
                if (preg_match($pattern, $line)) {
                    $isFooter = true;
                    break;
                }
            }

            // Keep line if it's neither header nor footer
            if (! $isHeader && ! $isFooter) {
                $cleanedLines[] = $line;
            }
        }

        // Write cleaned content to output file
        file_put_contents($outputFile, implode("\n", $cleanedLines)."\n");
    }

    /**
     * Find the mysqldump executable path
     *
     * @return string|null
     */
    protected function findMysqldumpPath()
    {
        // First, try to find it in PATH
        $which = PHP_OS_FAMILY === 'Windows' ? 'where' : 'which';
        exec("{$which} mysqldump 2>/dev/null", $output, $returnVar);

        if ($returnVar === 0 && ! empty($output[0]) && file_exists($output[0])) {
            return $output[0];
        }

        // Common paths for macOS/Linux
        $commonPaths = [
            '/usr/local/bin/mysqldump',
            '/opt/homebrew/bin/mysqldump',
            '/usr/bin/mysqldump',
            '/opt/homebrew/opt/mysql-client/bin/mysqldump',
            '/usr/local/opt/mysql-client/bin/mysqldump',
            '/usr/local/mysql/bin/mysqldump',
        ];

        foreach ($commonPaths as $path) {
            if (file_exists($path) && is_executable($path)) {
                return $path;
            }
        }

        return null;
    }

    protected function createPostgresBackup($config, $filepath, $backup, $repository)
    {
        $pgDumpPath = $this->findPgDumpPath();

        if (! $pgDumpPath) {
            $installInstructions = $this->getPostgresInstallInstructions();
            throw new Exception("pg_dump command not found.\n\n{$installInstructions}");
        }

        // Ensure backup directory exists
        $backupDir = dirname($filepath);
        if (! file_exists($backupDir)) {
            if (! mkdir($backupDir, 0755, true)) {
                throw new Exception("Failed to create backup directory: {$backupDir}");
            }
        }

        $command = sprintf(
            '%s -h %s -p %s -U %s -d %s -F p --no-password -w -f %s',
            escapeshellarg($pgDumpPath),
            escapeshellarg($config['host'] ?? 'localhost'),
            escapeshellarg($config['port'] ?? '5432'),
            escapeshellarg($config['username'] ?? 'postgres'),
            escapeshellarg($config['database']),
            escapeshellarg($filepath)
        );

        $originalPassword = getenv('PGPASSWORD');
        if (! empty($config['password'])) {
            putenv('PGPASSWORD='.$config['password']);
        }

        try {
            $descriptorspec = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];

            $process = proc_open($command, $descriptorspec, $pipes, null, null);

            if (! is_resource($process)) {
                throw new Exception('Failed to start pg_dump process');
            }

            fclose($pipes[0]);

            $stdout = stream_get_contents($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);

            $returnVar = proc_close($process);

            if ($returnVar !== 0) {
                $errorOutput = ! empty($stderr) ? trim($stderr) : (! empty($stdout) ? trim($stdout) : 'PostgreSQL backup command failed');

                if (file_exists($filepath)) {
                    @unlink($filepath);
                }

                throw new Exception($errorOutput);
            }

            if (! file_exists($filepath) || filesize($filepath) === 0) {
                if (file_exists($filepath)) {
                    @unlink($filepath);
                }
                throw new Exception('Backup file was not created or is empty');
            }

            $this->updateBackupSuccess($backup, $filepath, $repository);
        } finally {
            if ($originalPassword !== false) {
                putenv('PGPASSWORD='.$originalPassword);
            } else {
                putenv('PGPASSWORD');
            }
        }
    }

    /**
     * Get installation instructions for PostgreSQL client
     *
     * @return string
     */
    protected function getPostgresInstallInstructions()
    {
        $os = PHP_OS_FAMILY;
        $instructions = "Please install PostgreSQL client tools:\n\n";

        if ($os === 'Darwin') {
            $instructions .= "macOS (Homebrew):\n";
            $instructions .= "  brew install postgresql\n\n";
            $instructions .= "Or just the client:\n";
            $instructions .= "  brew install libpq\n";
            $instructions .= "  echo 'export PATH=\"/opt/homebrew/opt/libpq/bin:\$PATH\"' >> ~/.zshrc\n";
            $instructions .= "  source ~/.zshrc\n";
        } elseif ($os === 'Linux') {
            $instructions .= "Ubuntu/Debian:\n";
            $instructions .= "  sudo apt-get update\n";
            $instructions .= "  sudo apt-get install -y postgresql-client\n\n";
            $instructions .= "CentOS/RHEL/Fedora:\n";
            $instructions .= "  sudo yum install -y postgresql\n";
            $instructions .= "  # or\n";
            $instructions .= "  sudo dnf install -y postgresql\n";
        }

        return $instructions;
    }

    /**
     * Find the pg_dump executable path
     *
     * @return string|null
     */
    protected function findPgDumpPath()
    {
        $which = PHP_OS_FAMILY === 'Windows' ? 'where' : 'which';
        exec("{$which} pg_dump 2>/dev/null", $output, $returnVar);

        if ($returnVar === 0 && ! empty($output[0]) && file_exists($output[0])) {
            return $output[0];
        }

        $commonPaths = [];
        if (PHP_OS_FAMILY === 'Darwin') {
            $commonPaths = [
                '/opt/homebrew/opt/libpq/bin/pg_dump',
                '/opt/homebrew/opt/postgresql/bin/pg_dump',
                '/usr/local/opt/postgresql/bin/pg_dump',
                '/opt/homebrew/bin/pg_dump',
                '/usr/local/bin/pg_dump',
            ];
        } else {
            $commonPaths = [
                '/usr/bin/pg_dump',
                '/usr/local/bin/pg_dump',
            ];
        }

        foreach ($commonPaths as $path) {
            if (file_exists($path) && is_executable($path)) {
                return $path;
            }
        }

        return null;
    }

    protected function createSqliteBackup($config, $filepath, $backup, $repository)
    {
        $databasePath = $config['database'];

        if (! file_exists($databasePath)) {
            throw new Exception('SQLite database file not found');
        }

        if (! copy($databasePath, $filepath)) {
            throw new Exception('Failed to copy SQLite database file');
        }

        $this->updateBackupSuccess($backup, $filepath, $repository);
    }

    protected function updateBackupSuccess($backup, $filepath, $repository)
    {
        $size = file_exists($filepath) ? filesize($filepath) : 0;

        $repository->update($backup->id, [
            'status' => 'completed',
            'size' => $size,
        ]);
    }

    /**
     * Get installation instructions for MySQL client
     *
     * @return string
     */
    protected function getMysqlInstallInstructions()
    {
        $os = PHP_OS_FAMILY;
        $instructions = "Please install MySQL client tools:\n\n";

        if ($os === 'Darwin') {
            $instructions .= "macOS (Homebrew):\n";
            $instructions .= "  brew install mysql-client\n\n";
            $instructions .= "Or if you have MySQL installed:\n";
            $instructions .= "  brew install mysql\n\n";
            $instructions .= "Then add to PATH:\n";
            $instructions .= "  echo 'export PATH=\"/opt/homebrew/opt/mysql-client/bin:\$PATH\"' >> ~/.zshrc\n";
            $instructions .= "  source ~/.zshrc\n";
        } elseif ($os === 'Linux') {
            $instructions .= "Ubuntu/Debian:\n";
            $instructions .= "  sudo apt-get update\n";
            $instructions .= "  sudo apt-get install -y mysql-client\n\n";
            $instructions .= "CentOS/RHEL/Fedora:\n";
            $instructions .= "  sudo yum install -y mysql\n";
            $instructions .= "  # or\n";
            $instructions .= "  sudo dnf install -y mysql\n";
        }

        return $instructions;
    }
}
