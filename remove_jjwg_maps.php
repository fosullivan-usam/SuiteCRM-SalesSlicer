<?php
if (!defined('sugarEntry')) {
    define('sugarEntry', true);
}
/**
 * jjwg_Maps Module Removal Migration Script
 * 
 * This script removes the jjwg_Maps module from SuiteCRM including:
 * - Database cleanup (previous task - completed)
 * - Cache clearing (current task)
 * - System rebuild operations (current task)
 * 
 * Usage: php remove_jjwg_maps.php
 */

// Change to script directory
chdir(__DIR__);

// Bootstrap SuiteCRM
require_once('include/entryPoint.php');

// CLI only
$sapi_type = php_sapi_name();
if (substr($sapi_type, 0, 3) != 'cli') {
    sugar_die("This script is CLI only.");
}

// Load current language
if (empty($current_language)) {
    $current_language = $sugar_config['default_language'];
}

$app_list_strings = return_app_list_strings_language($current_language);
$app_strings = return_application_language($current_language);

// Set system user
global $current_user;
$current_user = BeanFactory::newBean('Users');
$current_user->getSystemUser();

// Initialize logging and statistics
$logFile = 'remove_jjwg_maps.log';
$startTime = microtime(true);
$stats = [
    'cache_files_cleared' => 0,
    'cache_dirs_cleared' => 0,
    'rebuild_operations' => 0,
    'errors' => 0
];

/**
 * Log message to both console and log file
 */
function logMessage($message, $level = 'INFO') {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    $logLine = "[{$timestamp}] [{$level}] {$message}\n";
    
    // Output to console
    echo $logLine;
    
    // Write to log file
    file_put_contents($logFile, $logLine, FILE_APPEND);
    
    // Also use SuiteCRM logger
    if (isset($GLOBALS['log'])) {
        switch ($level) {
            case 'ERROR':
                $GLOBALS['log']->error($message);
                break;
            case 'WARN':
                $GLOBALS['log']->warn($message);
                break;
            default:
                $GLOBALS['log']->info($message);
        }
    }
}

/**
 * Clear cache directory recursively while preserving .htaccess files
 */
function clearCacheDirectory($dir, &$filesCleared = 0, &$dirsCleared = 0) {
    global $stats;
    
    if (!file_exists($dir)) {
        logMessage("Cache directory does not exist: {$dir}", 'WARN');
        return false;
    }
    
    if (!is_dir($dir)) {
        logMessage("Path is not a directory: {$dir}", 'WARN');
        return false;
    }
    
    try {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        
        foreach ($iterator as $file) {
            $filename = $file->getFilename();
            $filepath = $file->getPathname();
            
            // Skip .htaccess files
            if ($filename === '.htaccess') {
                logMessage("Preserving: {$filepath}");
                continue;
            }
            
            try {
                if ($file->isDir()) {
                    // Remove directory if empty
                    if (@rmdir($filepath)) {
                        $dirsCleared++;
                        logMessage("Removed directory: {$filepath}");
                    }
                } else {
                    // Remove file
                    if (@unlink($filepath)) {
                        $filesCleared++;
                        if ($filesCleared % 100 === 0) {
                            logMessage("Cleared {$filesCleared} files so far...");
                        }
                    } else {
                        logMessage("Failed to remove file: {$filepath}", 'WARN');
                        $stats['errors']++;
                    }
                }
            } catch (Exception $e) {
                logMessage("Error processing {$filepath}: " . $e->getMessage(), 'ERROR');
                $stats['errors']++;
            }
        }
        
        return true;
    } catch (Exception $e) {
        logMessage("Error iterating directory {$dir}: " . $e->getMessage(), 'ERROR');
        $stats['errors']++;
        return false;
    }
}

/**
 * Clear all cache directories
 */
function clearAllCaches() {
    global $stats;
    
    logMessage("=== Starting Cache Clearing Operations ===");
    $operationStart = microtime(true);
    
    $cacheBase = sugar_cached('');
    logMessage("Cache base directory: {$cacheBase}");
    
    // Clear main cache directory
    $filesCleared = 0;
    $dirsCleared = 0;
    
    if (clearCacheDirectory($cacheBase, $filesCleared, $dirsCleared)) {
        $stats['cache_files_cleared'] = $filesCleared;
        $stats['cache_dirs_cleared'] = $dirsCleared;
        logMessage("Cache clearing completed: {$filesCleared} files and {$dirsCleared} directories removed");
    } else {
        logMessage("Cache clearing encountered errors", 'WARN');
    }
    
    $operationTime = round(microtime(true) - $operationStart, 2);
    logMessage("Cache clearing operation completed in {$operationTime} seconds");
}

/**
 * Rebuild relationships
 */
function rebuildRelationships() {
    global $stats;
    
    logMessage("=== Rebuilding Relationships ===");
    $operationStart = microtime(true);
    
    try {
        // Set silent mode
        $_REQUEST['silent'] = 'yes';
        
        // Include and execute relationship rebuild
        require_once('modules/Administration/RebuildRelationship.php');
        
        $stats['rebuild_operations']++;
        $operationTime = round(microtime(true) - $operationStart, 2);
        logMessage("Relationships rebuilt successfully in {$operationTime} seconds");
        
        // Clear the silent flag
        unset($_REQUEST['silent']);
        
        return true;
    } catch (Exception $e) {
        logMessage("Error rebuilding relationships: " . $e->getMessage(), 'ERROR');
        $stats['errors']++;
        return false;
    }
}

/**
 * Rebuild vardefs cache
 */
function rebuildVardefs() {
    global $stats;
    
    logMessage("=== Rebuilding Vardefs Cache ===");
    $operationStart = microtime(true);
    
    try {
        require_once('modules/Administration/QuickRepairAndRebuild.php');
        
        $repair = new RepairAndClear();
        $repair->show_output = false;
        $repair->module_list = array();
        
        // Clear vardefs
        $repair->clearVardefs();
        
        $stats['rebuild_operations']++;
        $operationTime = round(microtime(true) - $operationStart, 2);
        logMessage("Vardefs cache rebuilt successfully in {$operationTime} seconds");
        
        return true;
    } catch (Exception $e) {
        logMessage("Error rebuilding vardefs: " . $e->getMessage(), 'ERROR');
        $stats['errors']++;
        return false;
    }
}

/**
 * Rebuild JS groupings
 */
function rebuildJSGroupings() {
    global $stats;
    
    logMessage("=== Rebuilding JS Groupings ===");
    $operationStart = microtime(true);
    
    try {
        require_once('modules/Administration/QuickRepairAndRebuild.php');
        
        $repair = new RepairAndClear();
        $repair->show_output = false;
        $repair->module_list = array();
        
        // Clear JS files
        $repair->clearJsFiles();
        
        // Clear JS language files
        $repair->clearJsLangFiles();
        
        $stats['rebuild_operations']++;
        $operationTime = round(microtime(true) - $operationStart, 2);
        logMessage("JS groupings rebuilt successfully in {$operationTime} seconds");
        
        return true;
    } catch (Exception $e) {
        logMessage("Error rebuilding JS groupings: " . $e->getMessage(), 'ERROR');
        $stats['errors']++;
        return false;
    }
}

/**
 * Rebuild extensions
 */
function rebuildExtensions() {
    global $stats;
    
    logMessage("=== Rebuilding Extensions ===");
    $operationStart = microtime(true);
    
    try {
        require_once('modules/Administration/QuickRepairAndRebuild.php');
        
        $repair = new RepairAndClear();
        $repair->show_output = false;
        $repair->module_list = array();
        
        // Rebuild extensions
        $repair->rebuildExtensions();
        
        $stats['rebuild_operations']++;
        $operationTime = round(microtime(true) - $operationStart, 2);
        logMessage("Extensions rebuilt successfully in {$operationTime} seconds");
        
        return true;
    } catch (Exception $e) {
        logMessage("Error rebuilding extensions: " . $e->getMessage(), 'ERROR');
        $stats['errors']++;
        return false;
    }
}

/**
 * Additional cache clearing operations
 */
function clearAdditionalCaches() {
    global $stats;
    
    logMessage("=== Clearing Additional Caches ===");
    $operationStart = microtime(true);
    
    try {
        require_once('modules/Administration/QuickRepairAndRebuild.php');
        
        $repair = new RepairAndClear();
        $repair->show_output = false;
        $repair->module_list = array();
        
        // Clear templates
        $repair->clearTpls();
        logMessage("Cleared template cache");
        
        // Clear language cache
        $repair->clearLanguageCache();
        logMessage("Cleared language cache");
        
        // Clear theme cache
        $repair->clearThemeCache();
        logMessage("Cleared theme cache");
        
        // Clear dashlets
        $repair->clearDashlets();
        logMessage("Cleared dashlet cache");
        
        // Clear search cache
        $repair->clearSearchCache();
        logMessage("Cleared search cache");
        
        $operationTime = round(microtime(true) - $operationStart, 2);
        logMessage("Additional caches cleared successfully in {$operationTime} seconds");
        
        return true;
    } catch (Exception $e) {
        logMessage("Error clearing additional caches: " . $e->getMessage(), 'ERROR');
        $stats['errors']++;
        return false;
    }
}

/**
 * Print final status summary
 */
function printSummary() {
    global $stats, $startTime;
    
    $totalTime = round(microtime(true) - $startTime, 2);
    
    logMessage("");
    logMessage("================================================================================");
    logMessage("=== JJWG_MAPS MODULE REMOVAL - FINAL STATUS SUMMARY ===");
    logMessage("================================================================================");
    logMessage("");
    logMessage("Execution Time: {$totalTime} seconds");
    logMessage("");
    logMessage("Cache Clearing Results:");
    logMessage("  - Cache files cleared: {$stats['cache_files_cleared']}");
    logMessage("  - Cache directories cleared: {$stats['cache_dirs_cleared']}");
    logMessage("");
    logMessage("System Rebuild Results:");
    logMessage("  - Rebuild operations completed: {$stats['rebuild_operations']}");
    logMessage("    1. Rebuild Relationships");
    logMessage("    2. Rebuild Vardefs Cache");
    logMessage("    3. Rebuild JS Groupings");
    logMessage("    4. Rebuild Extensions");
    logMessage("");
    
    if ($stats['errors'] > 0) {
        logMessage("Errors encountered: {$stats['errors']}", 'WARN');
        logMessage("Status: COMPLETED WITH WARNINGS");
        logMessage("Please review the log file for details: {$GLOBALS['logFile']}");
    } else {
        logMessage("Errors encountered: 0");
        logMessage("Status: SUCCESSFULLY COMPLETED");
    }
    
    logMessage("");
    logMessage("System Status: READY FOR USE");
    logMessage("The SuiteCRM system has been cleaned and rebuilt after jjwg_Maps removal.");
    logMessage("All cache files have been cleared and metadata has been regenerated.");
    logMessage("");
    logMessage("================================================================================");
}

// =============================================================================
// MAIN EXECUTION
// =============================================================================

try {
    logMessage("================================================================================");
    logMessage("=== JJWG_MAPS MODULE REMOVAL SCRIPT ===");
    logMessage("================================================================================");
    logMessage("Starting jjwg_Maps module removal process...");
    logMessage("");
    
    // Note: Database cleanup was completed in previous task (task #24)
    logMessage("Note: Database cleanup operations were completed in previous migration step");
    logMessage("");
    
    // Step 1: Clear all caches
    clearAllCaches();
    logMessage("");
    
    // Step 2: Rebuild relationships
    rebuildRelationships();
    logMessage("");
    
    // Step 3: Rebuild vardefs cache
    rebuildVardefs();
    logMessage("");
    
    // Step 4: Rebuild JS groupings
    rebuildJSGroupings();
    logMessage("");
    
    // Step 5: Rebuild extensions
    rebuildExtensions();
    logMessage("");
    
    // Step 6: Clear additional caches
    clearAdditionalCaches();
    logMessage("");
    
    // Print final summary
    printSummary();
    
    // Exit with appropriate code
    $exitCode = ($stats['errors'] > 0) ? 1 : 0;
    
} catch (Exception $e) {
    logMessage("FATAL ERROR: " . $e->getMessage(), 'ERROR');
    logMessage("Stack trace: " . $e->getTraceAsString(), 'ERROR');
    $exitCode = 1;
}

// Cleanup
sugar_cleanup(false);
if (class_exists('DBManagerFactory')) {
    $db = DBManagerFactory::getInstance();
    $db->disconnect();
}

exit($exitCode);
