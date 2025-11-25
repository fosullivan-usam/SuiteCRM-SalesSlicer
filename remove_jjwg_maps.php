<?php
/**
 * SuiteCRM jjwg_Maps Module Removal Script
 * 
 * This script safely removes jjwg_Maps components from existing SuiteCRM installations.
 * It handles database operations including logic hook removal, custom field cleanup, 
 * and relationship removal.
 * 
 * Usage:
 *   php remove_jjwg_maps.php [--dry-run]
 * 
 * Options:
 *   --dry-run    Display all planned operations without executing them
 * 
 * @package    SuiteCRM
 * @author     Migration Script
 * @license    AGPL-3.0
 */

// Exit codes
define('EXIT_SUCCESS', 0);
define('EXIT_ERROR_CLI', 1);
define('EXIT_ERROR_BOOTSTRAP', 2);
define('EXIT_ERROR_VALIDATION', 3);
define('EXIT_ERROR_EXECUTION', 4);

// Target modules to remove
define('TARGET_MODULES', [
    'jjwg_Maps',
    'jjwg_Markers',
    'jjwg_Areas',
    'jjwg_Address_Cache'
]);

/**
 * Migration Logger Class
 * 
 * Provides dual output logging to both file and console with timestamps
 */
class MigrationLogger {
    private $logFile;
    private $logHandle;
    
    public function __construct() {
        $timestamp = date('Y-m-d_H-i-s');
        $this->logFile = "custom/remove_jjwg_maps_{$timestamp}.log";
        
        // Ensure custom directory exists
        if (!is_dir('custom')) {
            mkdir('custom', 0755, true);
        }
        
        $this->logHandle = fopen($this->logFile, 'a');
        if (!$this->logHandle) {
            die("ERROR: Unable to create log file at {$this->logFile}\n");
        }
        
        $this->info("=" . str_repeat("=", 78));
        $this->info("jjwg_Maps Removal Script Started");
        $this->info("Log file: {$this->logFile}");
        $this->info("=" . str_repeat("=", 78));
    }
    
    /**
     * Log a message with specified level
     */
    private function log($level, $message) {
        $timestamp = date('Y-m-d H:i:s');
        $logLine = "[{$timestamp}] [{$level}] {$message}";
        
        // Write to file
        fwrite($this->logHandle, $logLine . "\n");
        
        // Write to console with color coding
        $coloredLine = $this->colorize($level, $logLine);
        echo $coloredLine . "\n";
    }
    
    /**
     * Add color to console output based on log level
     */
    private function colorize($level, $message) {
        $colors = [
            'INFO'    => "\033[0;32m", // Green
            'WARNING' => "\033[0;33m", // Yellow
            'ERROR'   => "\033[0;31m", // Red
            'SUCCESS' => "\033[1;32m", // Bold Green
            'DRY-RUN' => "\033[0;36m", // Cyan
        ];
        
        $reset = "\033[0m";
        $color = isset($colors[$level]) ? $colors[$level] : '';
        
        return $color . $message . $reset;
    }
    
    public function info($message) {
        $this->log('INFO', $message);
    }
    
    public function warning($message) {
        $this->log('WARNING', $message);
    }
    
    public function error($message) {
        $this->log('ERROR', $message);
    }
    
    public function success($message) {
        $this->log('SUCCESS', $message);
    }
    
    public function dryRun($message) {
        $this->log('DRY-RUN', $message);
    }
    
    public function __destruct() {
        if ($this->logHandle) {
            fclose($this->logHandle);
        }
    }
}

/**
 * Main Migration Script Class
 */
class JJWGMapsMigration {
    private $logger;
    private $dryRun = false;
    private $db;
    private $errors = [];
    private $warnings = [];
    private $operations = [];
    
    public function __construct($dryRun = false) {
        $this->dryRun = $dryRun;
        $this->logger = new MigrationLogger();
        
        if ($this->dryRun) {
            $this->logger->info("Running in DRY-RUN mode - no changes will be made");
        }
    }
    
    /**
     * Execute the migration
     */
    public function run() {
        try {
            // Pre-flight validation
            $this->logger->info("Starting pre-flight validation...");
            
            if (!$this->validateCLI()) {
                $this->logger->error("Script must be run from command line");
                return EXIT_ERROR_CLI;
            }
            
            if (!$this->bootstrapSuiteCRM()) {
                $this->logger->error("Failed to bootstrap SuiteCRM environment");
                return EXIT_ERROR_BOOTSTRAP;
            }
            
            if (!$this->validateEnvironment()) {
                $this->logger->error("Environment validation failed");
                $this->printValidationErrors();
                return EXIT_ERROR_VALIDATION;
            }
            
            $this->logger->success("Pre-flight validation completed successfully");
            
            // Execute operations
            $this->logger->info("\n" . str_repeat("-", 80));
            $this->logger->info("Beginning migration operations...");
            $this->logger->info(str_repeat("-", 80));
            
            $this->removeLogicHooks();
            $this->removeCustomFields();
            $this->cleanupRelationships();
            $this->cleanupDatabase();
            
            // Print summary
            $this->printSummary();
            
            if (empty($this->errors)) {
                $this->logger->success("\nMigration completed successfully!");
                return EXIT_SUCCESS;
            } else {
                $this->logger->error("\nMigration completed with errors");
                return EXIT_ERROR_EXECUTION;
            }
            
        } catch (Exception $e) {
            $this->logger->error("Fatal error: " . $e->getMessage());
            $this->logger->error("Stack trace: " . $e->getTraceAsString());
            return EXIT_ERROR_EXECUTION;
        }
    }
    
    /**
     * Validate that script is run from CLI
     */
    private function validateCLI() {
        $this->logger->info("Checking CLI execution...");
        
        if (php_sapi_name() !== 'cli') {
            $this->errors[] = "Script must be run from command line";
            return false;
        }
        
        $this->logger->success("✓ Running in CLI mode");
        return true;
    }
    
    /**
     * Bootstrap SuiteCRM environment
     */
    private function bootstrapSuiteCRM() {
        $this->logger->info("Bootstrapping SuiteCRM environment...");
        
        try {
            // Check if we're in the SuiteCRM root directory
            if (!file_exists('include/entryPoint.php')) {
                $this->logger->error("Cannot find SuiteCRM installation. Please run this script from the SuiteCRM root directory.");
                return false;
            }
            
            // Define entry point to allow loading of SuiteCRM files
            if (!defined('sugarEntry')) {
                define('sugarEntry', true);
            }
            
            // Load SuiteCRM configuration
            if (!file_exists('config.php')) {
                $this->logger->error("config.php not found. SuiteCRM may not be installed.");
                return false;
            }
            
            // Include the entry point which loads all necessary SuiteCRM components
            require_once('include/entryPoint.php');
            
            $this->logger->success("✓ SuiteCRM environment loaded");
            return true;
            
        } catch (Exception $e) {
            $this->logger->error("Bootstrap failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Validate environment prerequisites
     */
    private function validateEnvironment() {
        $this->logger->info("Validating environment prerequisites...");
        $valid = true;
        
        // Check database connection
        if (!$this->validateDatabaseConnection()) {
            $valid = false;
        }
        
        // Check database permissions
        if (!$this->validateDatabasePermissions()) {
            $valid = false;
        }
        
        // Check for target modules
        if (!$this->validateTargetModules()) {
            $valid = false;
        }
        
        // Check for required classes
        if (!$this->validateRequiredClasses()) {
            $valid = false;
        }
        
        return $valid;
    }
    
    /**
     * Validate database connection
     */
    private function validateDatabaseConnection() {
        $this->logger->info("Checking database connection...");
        
        try {
            global $db;
            
            if (empty($db)) {
                $this->db = DBManagerFactory::getInstance();
            } else {
                $this->db = $db;
            }
            
            if (!$this->db || !$this->db->checkError()) {
                $this->logger->error("Database connection failed");
                $this->errors[] = "Cannot connect to database";
                return false;
            }
            
            $this->logger->success("✓ Database connection established");
            return true;
            
        } catch (Exception $e) {
            $this->logger->error("Database connection error: " . $e->getMessage());
            $this->errors[] = "Database error: " . $e->getMessage();
            return false;
        }
    }
    
    /**
     * Validate database permissions
     */
    private function validateDatabasePermissions() {
        $this->logger->info("Checking database permissions...");
        
        try {
            // Try to query a system table to verify read permissions
            $query = "SELECT COUNT(*) as cnt FROM config LIMIT 1";
            $result = $this->db->query($query);
            
            if (!$result) {
                $this->logger->error("Insufficient database READ permissions");
                $this->errors[] = "Database read permission denied";
                return false;
            }
            
            $this->logger->success("✓ Database permissions verified");
            return true;
            
        } catch (Exception $e) {
            $this->logger->error("Permission check failed: " . $e->getMessage());
            $this->errors[] = "Cannot verify database permissions";
            return false;
        }
    }
    
    /**
     * Validate target modules exist
     */
    private function validateTargetModules() {
        $this->logger->info("Checking for target modules...");
        
        $foundModules = [];
        $missingModules = [];
        
        foreach (TARGET_MODULES as $module) {
            // Check if module directory exists
            $modulePath = "modules/{$module}";
            
            if (is_dir($modulePath)) {
                $foundModules[] = $module;
                $this->logger->info("  Found module: {$module}");
            } else {
                $missingModules[] = $module;
                $this->logger->warning("  Module not found: {$module}");
            }
        }
        
        if (empty($foundModules)) {
            $this->logger->warning("No target modules found - nothing to remove");
            $this->warnings[] = "No jjwg_Maps modules found in this installation";
            // This is not an error, just means nothing needs to be done
            return true;
        }
        
        $this->logger->success("✓ Found " . count($foundModules) . " module(s) to process");
        return true;
    }
    
    /**
     * Validate required SuiteCRM classes are available
     */
    private function validateRequiredClasses() {
        $this->logger->info("Checking required classes...");
        
        $requiredItems = [
            'function' => [
                'remove_logic_hook' => 'Logic hook removal function',
            ],
            'class' => [
                'DynamicField' => 'Dynamic field management',
                'DBManagerFactory' => 'Database manager',
                'VardefManager' => 'Vardef management',
            ]
        ];
        
        $valid = true;
        
        // Check functions
        foreach ($requiredItems['function'] as $function => $description) {
            if (function_exists($function)) {
                $this->logger->success("  ✓ Function available: {$function}");
            } else {
                $this->logger->error("  ✗ Missing function: {$function} ({$description})");
                $this->errors[] = "Required function '{$function}' not found";
                $valid = false;
            }
        }
        
        // Check classes
        foreach ($requiredItems['class'] as $class => $description) {
            if (class_exists($class)) {
                $this->logger->success("  ✓ Class available: {$class}");
            } else {
                $this->logger->error("  ✗ Missing class: {$class} ({$description})");
                $this->errors[] = "Required class '{$class}' not found";
                $valid = false;
            }
        }
        
        if ($valid) {
            $this->logger->success("✓ All required classes available");
        }
        
        return $valid;
    }
    
    /**
     * Remove logic hooks associated with jjwg_Maps modules
     * 
     * This is a stub function - actual implementation in next phase
     */
    private function removeLogicHooks() {
        $this->logger->info("\n[OPERATION] Removing logic hooks...");
        
        try {
            $operation = [
                'type' => 'logic_hooks',
                'status' => 'pending',
                'items' => []
            ];
            
            foreach (TARGET_MODULES as $module) {
                $hookFile = "custom/modules/{$module}/logic_hooks.php";
                
                if (file_exists($hookFile)) {
                    if ($this->dryRun) {
                        $this->logger->dryRun("  Would remove logic hooks for module: {$module}");
                        $operation['items'][] = "Remove hooks for {$module}";
                    } else {
                        $this->logger->info("  TODO: Remove logic hooks for module: {$module}");
                        $operation['items'][] = "Remove hooks for {$module} (stub)";
                        // Actual implementation in next phase
                    }
                }
            }
            
            $operation['status'] = 'completed';
            $this->operations[] = $operation;
            
            $this->logger->success("Logic hook removal stage completed (stub)");
            
        } catch (Exception $e) {
            $this->logger->error("Logic hook removal failed: " . $e->getMessage());
            $this->errors[] = "Logic hook removal error: " . $e->getMessage();
        }
    }
    
    /**
     * Remove custom fields associated with jjwg_Maps modules
     * 
     * This is a stub function - actual implementation in next phase
     */
    private function removeCustomFields() {
        $this->logger->info("\n[OPERATION] Removing custom fields...");
        
        try {
            $operation = [
                'type' => 'custom_fields',
                'status' => 'pending',
                'items' => []
            ];
            
            foreach (TARGET_MODULES as $module) {
                if ($this->dryRun) {
                    $this->logger->dryRun("  Would scan for custom fields in module: {$module}");
                    $operation['items'][] = "Scan custom fields for {$module}";
                } else {
                    $this->logger->info("  TODO: Scan and remove custom fields for module: {$module}");
                    $operation['items'][] = "Remove custom fields for {$module} (stub)";
                    // Actual implementation in next phase
                }
            }
            
            $operation['status'] = 'completed';
            $this->operations[] = $operation;
            
            $this->logger->success("Custom field removal stage completed (stub)");
            
        } catch (Exception $e) {
            $this->logger->error("Custom field removal failed: " . $e->getMessage());
            $this->errors[] = "Custom field removal error: " . $e->getMessage();
        }
    }
    
    /**
     * Clean up relationships involving jjwg_Maps modules
     * 
     * This is a stub function - actual implementation in next phase
     */
    private function cleanupRelationships() {
        $this->logger->info("\n[OPERATION] Cleaning up relationships...");
        
        try {
            $operation = [
                'type' => 'relationships',
                'status' => 'pending',
                'items' => []
            ];
            
            $relationshipTables = [
                'jjwg_maps_jjwg_markers',
                'jjwg_maps_jjwg_areas',
            ];
            
            foreach ($relationshipTables as $table) {
                if ($this->dryRun) {
                    $this->logger->dryRun("  Would check/remove relationship table: {$table}");
                    $operation['items'][] = "Remove relationship table {$table}";
                } else {
                    $this->logger->info("  TODO: Remove relationship table: {$table}");
                    $operation['items'][] = "Remove relationship table {$table} (stub)";
                    // Actual implementation in next phase
                }
            }
            
            $operation['status'] = 'completed';
            $this->operations[] = $operation;
            
            $this->logger->success("Relationship cleanup stage completed (stub)");
            
        } catch (Exception $e) {
            $this->logger->error("Relationship cleanup failed: " . $e->getMessage());
            $this->errors[] = "Relationship cleanup error: " . $e->getMessage();
        }
    }
    
    /**
     * Clean up database tables for jjwg_Maps modules
     * 
     * This is a stub function - actual implementation in next phase
     */
    private function cleanupDatabase() {
        $this->logger->info("\n[OPERATION] Cleaning up database tables...");
        
        try {
            $operation = [
                'type' => 'database_tables',
                'status' => 'pending',
                'items' => []
            ];
            
            foreach (TARGET_MODULES as $module) {
                $tableName = strtolower($module);
                
                if ($this->dryRun) {
                    $this->logger->dryRun("  Would check/remove table: {$tableName}");
                    $operation['items'][] = "Remove table {$tableName}";
                } else {
                    $this->logger->info("  TODO: Remove database table: {$tableName}");
                    $operation['items'][] = "Remove table {$tableName} (stub)";
                    // Actual implementation in next phase
                }
            }
            
            $operation['status'] = 'completed';
            $this->operations[] = $operation;
            
            $this->logger->success("Database cleanup stage completed (stub)");
            
        } catch (Exception $e) {
            $this->logger->error("Database cleanup failed: " . $e->getMessage());
            $this->errors[] = "Database cleanup error: " . $e->getMessage();
        }
    }
    
    /**
     * Print validation errors
     */
    private function printValidationErrors() {
        if (!empty($this->errors)) {
            $this->logger->error("\nValidation Errors:");
            foreach ($this->errors as $error) {
                $this->logger->error("  • {$error}");
            }
        }
    }
    
    /**
     * Print operation summary
     */
    private function printSummary() {
        $this->logger->info("\n" . str_repeat("=", 80));
        $this->logger->info("MIGRATION SUMMARY");
        $this->logger->info(str_repeat("=", 80));
        
        // Operations summary
        $this->logger->info("\nOperations Performed:");
        foreach ($this->operations as $operation) {
            $status = $operation['status'] === 'completed' ? '✓' : '✗';
            $this->logger->info("  {$status} " . strtoupper($operation['type']));
            foreach ($operation['items'] as $item) {
                $this->logger->info("      - {$item}");
            }
        }
        
        // Warnings
        if (!empty($this->warnings)) {
            $this->logger->warning("\nWarnings (" . count($this->warnings) . "):");
            foreach ($this->warnings as $warning) {
                $this->logger->warning("  • {$warning}");
            }
        }
        
        // Errors
        if (!empty($this->errors)) {
            $this->logger->error("\nErrors (" . count($this->errors) . "):");
            foreach ($this->errors as $error) {
                $this->logger->error("  • {$error}");
            }
        } else {
            $this->logger->success("\nNo errors encountered!");
        }
        
        // Final status
        if ($this->dryRun) {
            $this->logger->info("\nDRY-RUN MODE: No actual changes were made to the system");
        }
        
        $this->logger->info(str_repeat("=", 80));
    }
}

/**
 * Parse command line arguments
 */
function parseArguments($argv) {
    $options = [
        'dry_run' => false,
        'help' => false,
    ];
    
    for ($i = 1; $i < count($argv); $i++) {
        switch ($argv[$i]) {
            case '--dry-run':
            case '-d':
                $options['dry_run'] = true;
                break;
            case '--help':
            case '-h':
                $options['help'] = true;
                break;
        }
    }
    
    return $options;
}

/**
 * Display help message
 */
function displayHelp() {
    echo <<<HELP

SuiteCRM jjwg_Maps Module Removal Script
========================================

This script safely removes jjwg_Maps components from existing SuiteCRM installations.
It handles database operations including logic hook removal, custom field cleanup,
and relationship removal.

USAGE:
    php remove_jjwg_maps.php [OPTIONS]

OPTIONS:
    --dry-run, -d    Display all planned operations without executing them
    --help, -h       Display this help message

MODULES REMOVED:
    • jjwg_Maps
    • jjwg_Markers
    • jjwg_Areas
    • jjwg_Address_Cache

REQUIREMENTS:
    • Must be run from SuiteCRM root directory
    • Must be run from command line (CLI)
    • Requires database access with appropriate permissions
    • SuiteCRM must be properly installed and configured

LOG FILES:
    • Logs are saved to: custom/remove_jjwg_maps_[timestamp].log

EXIT CODES:
    0 - Success
    1 - CLI validation error
    2 - Bootstrap error
    3 - Environment validation error
    4 - Execution error

EXAMPLES:
    # Test run without making changes
    php remove_jjwg_maps.php --dry-run
    
    # Execute the removal
    php remove_jjwg_maps.php

HELP;
}

// =============================================================================
// MAIN EXECUTION
// =============================================================================

// Parse command line arguments
$options = parseArguments($argv);

// Display help if requested
if ($options['help']) {
    displayHelp();
    exit(EXIT_SUCCESS);
}

// Display banner
echo "\n";
echo "╔════════════════════════════════════════════════════════════════════════╗\n";
echo "║          SuiteCRM jjwg_Maps Module Removal Migration Script           ║\n";
echo "╚════════════════════════════════════════════════════════════════════════╝\n";
echo "\n";

// Run migration
$migration = new JJWGMapsMigration($options['dry_run']);
$exitCode = $migration->run();

echo "\n";
exit($exitCode);
