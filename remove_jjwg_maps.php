<?php
/**
 * SuiteCRM jjwg_Maps Module Removal Script
 *
 * This script removes the jjwg_Maps module and all associated data from SuiteCRM.
 * 
 * Usage: php remove_jjwg_maps.php [--dry-run]
 * 
 * @package SuiteCRM
 */

if (!defined('sugarEntry')) {
    define('sugarEntry', true);
}

// Initialize SuiteCRM environment
chdir(dirname(__FILE__));
require_once('include/entryPoint.php');
require_once('include/database/DBManagerFactory.php');

/**
 * jjwg_Maps Removal Migration Script
 */
class JjwgMapsRemoval
{
    /** @var DBManager Database connection instance */
    private $db;
    
    /** @var bool Dry-run mode flag */
    private $dryRun = false;
    
    /** @var array Log messages */
    private $log = [];
    
    /** @var array Statistics */
    private $stats = [
        'tables_dropped' => 0,
        'relationships_removed' => 0,
        'errors' => 0
    ];
    
    /** @var array Tables to be dropped */
    private $tables = [
        'jjwg_maps',
        'jjwg_markers',
        'jjwg_areas',
        'jjwg_address_cache'
    ];
    
    /** @var array Module names for relationship cleanup */
    private $modules = [
        'jjwg_Maps',
        'jjwg_Markers',
        'jjwg_Areas',
        'jjwg_Address_Cache'
    ];
    
    /**
     * Constructor
     * 
     * @param bool $dryRun Whether to run in dry-run mode
     */
    public function __construct($dryRun = false)
    {
        $this->dryRun = $dryRun;
        $this->db = DBManagerFactory::getInstance();
        
        if ($this->dryRun) {
            $this->logMessage("Running in DRY-RUN mode - no changes will be made");
        }
    }
    
    /**
     * Execute the complete removal process
     * 
     * @return bool Success status
     */
    public function execute()
    {
        $this->logMessage("=== Starting jjwg_Maps Module Removal ===");
        
        try {
            // Drop database tables
            $this->dropDatabaseTables();
            
            $this->logMessage("=== Removal Process Completed ===");
            $this->printStatistics();
            
            return $this->stats['errors'] === 0;
        } catch (Exception $e) {
            $this->logError("Fatal error during removal: " . $e->getMessage());
            $this->stats['errors']++;
            return false;
        }
    }
    
    /**
     * Drop all jjwg_Maps database tables
     * 
     * @return void
     */
    private function dropDatabaseTables()
    {
        $this->logMessage("\n--- Dropping Database Tables ---");
        
        // Handle foreign key constraints
        $this->handleForeignKeyConstraints(false);
        
        // Drop each table
        foreach ($this->tables as $tableName) {
            $this->dropTable($tableName);
        }
        
        // Clean up relationships table
        $this->cleanupRelationships();
        
        // Re-enable foreign key constraints
        $this->handleForeignKeyConstraints(true);
    }
    
    /**
     * Drop a single database table
     * 
     * @param string $tableName Name of the table to drop
     * @return void
     */
    private function dropTable($tableName)
    {
        try {
            // Check if table exists
            $exists = $this->db->tableExists($tableName);
            
            if (!$exists) {
                $this->logMessage("Table '$tableName' does not exist - skipping");
                return;
            }
            
            $this->logMessage("Found table '$tableName'");
            
            if ($this->dryRun) {
                $this->logMessage("[DRY-RUN] Would drop table '$tableName'");
                return;
            }
            
            // Drop the table
            $sql = $this->db->dropTableNameSQL($tableName);
            $result = $this->db->query($sql, true);
            
            if ($result) {
                // Verify table was dropped
                $stillExists = $this->db->tableExists($tableName);
                
                if (!$stillExists) {
                    $this->logMessage("Successfully dropped table '$tableName'");
                    $this->stats['tables_dropped']++;
                } else {
                    $this->logError("Table '$tableName' still exists after drop attempt");
                    $this->stats['errors']++;
                }
            } else {
                $this->logError("Failed to drop table '$tableName'");
                $this->stats['errors']++;
            }
            
        } catch (Exception $e) {
            $this->logError("Error dropping table '$tableName': " . $e->getMessage());
            $this->stats['errors']++;
        }
    }
    
    /**
     * Clean up relationship records from relationships table
     * 
     * @return void
     */
    private function cleanupRelationships()
    {
        $this->logMessage("\n--- Cleaning Up Relationship Records ---");
        
        try {
            // Check if relationships table exists
            if (!$this->db->tableExists('relationships')) {
                $this->logMessage("Relationships table does not exist - skipping");
                return;
            }
            
            // Build the WHERE clause for all modules
            $conditions = [];
            foreach ($this->modules as $module) {
                $conditions[] = "lhs_module = '" . $this->db->quote($module) . "'";
                $conditions[] = "rhs_module = '" . $this->db->quote($module) . "'";
            }
            $whereClause = implode(' OR ', $conditions);
            
            // First, count how many records will be affected
            $countSql = "SELECT COUNT(*) as count FROM relationships WHERE " . $whereClause;
            $countResult = $this->db->query($countSql);
            $countRow = $this->db->fetchByAssoc($countResult);
            $recordCount = $countRow['count'] ?? 0;
            
            if ($recordCount === 0) {
                $this->logMessage("No relationship records found for jjwg_Maps modules");
                return;
            }
            
            $this->logMessage("Found $recordCount relationship record(s) to remove");
            
            if ($this->dryRun) {
                $this->logMessage("[DRY-RUN] Would delete $recordCount relationship record(s)");
                return;
            }
            
            // Delete the records
            $deleteSql = "DELETE FROM relationships WHERE " . $whereClause;
            $result = $this->db->query($deleteSql, true);
            
            if ($result) {
                $this->logMessage("Successfully removed $recordCount relationship record(s)");
                $this->stats['relationships_removed'] = $recordCount;
            } else {
                $this->logError("Failed to remove relationship records");
                $this->stats['errors']++;
            }
            
        } catch (Exception $e) {
            $this->logError("Error cleaning up relationships: " . $e->getMessage());
            $this->stats['errors']++;
        }
    }
    
    /**
     * Handle foreign key constraints (disable/enable)
     * 
     * @param bool $enable True to enable, false to disable
     * @return void
     */
    private function handleForeignKeyConstraints($enable)
    {
        try {
            $dbType = $this->db->dbType;
            
            // Skip in dry-run mode
            if ($this->dryRun) {
                $action = $enable ? "enable" : "disable";
                $this->logMessage("[DRY-RUN] Would $action foreign key constraints");
                return;
            }
            
            // Handle based on database type
            if ($dbType === 'mysql' || $dbType === 'mysqli') {
                $value = $enable ? 1 : 0;
                $sql = "SET FOREIGN_KEY_CHECKS = $value";
                $this->db->query($sql, true);
                $action = $enable ? "enabled" : "disabled";
                $this->logMessage("Foreign key checks $action");
            } elseif ($dbType === 'mssql' || $dbType === 'sqlsrv') {
                // MSSQL handles constraints differently
                // Constraints need to be dropped individually if needed
                $this->logMessage("Database type '$dbType' - foreign key handling managed per table");
            } else {
                $this->logMessage("Database type '$dbType' - foreign key handling may require manual intervention");
            }
            
        } catch (Exception $e) {
            // Log but don't fail - foreign key handling is best-effort
            $this->logMessage("Note: Could not handle foreign key constraints: " . $e->getMessage());
        }
    }
    
    /**
     * Log a message
     * 
     * @param string $message Message to log
     * @return void
     */
    private function logMessage($message)
    {
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[$timestamp] $message";
        $this->log[] = $logEntry;
        echo $logEntry . "\n";
        
        // Also log to SuiteCRM logger if available
        if (isset($GLOBALS['log'])) {
            $GLOBALS['log']->info($message);
        }
    }
    
    /**
     * Log an error message
     * 
     * @param string $message Error message to log
     * @return void
     */
    private function logError($message)
    {
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[$timestamp] ERROR: $message";
        $this->log[] = $logEntry;
        echo $logEntry . "\n";
        
        // Also log to SuiteCRM logger if available
        if (isset($GLOBALS['log'])) {
            $GLOBALS['log']->error($message);
        }
    }
    
    /**
     * Print statistics summary
     * 
     * @return void
     */
    private function printStatistics()
    {
        $this->logMessage("\n=== Statistics ===");
        $this->logMessage("Tables dropped: " . $this->stats['tables_dropped']);
        $this->logMessage("Relationship records removed: " . $this->stats['relationships_removed']);
        $this->logMessage("Errors: " . $this->stats['errors']);
    }
}

// Parse command line arguments
$dryRun = false;
if (isset($argv)) {
    foreach ($argv as $arg) {
        if ($arg === '--dry-run' || $arg === '-d') {
            $dryRun = true;
        }
    }
}

// Execute the removal
$removal = new JjwgMapsRemoval($dryRun);
$success = $removal->execute();

// Exit with appropriate code
exit($success ? 0 : 1);
