<?php
if (!defined('sugarEntry')) {
    define('sugarEntry', true);
}
/**
 * jjwg_Maps Module Removal Script
 * 
 * This script removes all traces of the jjwg_Maps module from SuiteCRM including:
 * - Custom fields from affected modules
 * - Logic hooks
 * - Database tables and columns
 * 
 * Usage:
 *   php remove_jjwg_maps.php [--dry-run]
 * 
 * Options:
 *   --dry-run    Simulate the removal process without making actual changes
 */

// Change to script directory
chdir(__DIR__);

// Load SuiteCRM environment
require_once('include/entryPoint.php');

// Verify CLI execution
$sapi_type = php_sapi_name();
if (substr($sapi_type, 0, 3) != 'cli') {
    sugar_die("remove_jjwg_maps.php is CLI only.");
}

// Parse command line arguments
$dryRun = in_array('--dry-run', $argv);

// Initialize logging
$GLOBALS['log']->info('========================================');
$GLOBALS['log']->info('jjwg_Maps Module Removal Script Started');
$GLOBALS['log']->info('Mode: ' . ($dryRun ? 'DRY-RUN' : 'LIVE'));
$GLOBALS['log']->info('========================================');

// Set up current user as system user
global $current_user;
$current_user = BeanFactory::newBean('Users');
$current_user->getSystemUser();

/**
 * Remove custom fields added by jjwg_Maps from specified modules
 * 
 * Removes 4 custom fields (lat, lng, geocode_status, address) from each of 8 modules.
 * Uses DynamicField class for proper cleanup of field definitions and database columns.
 * 
 * @param bool $dryRun If true, only log what would be done without making changes
 * @return array Array with counts of successful and failed removals
 */
function removeCustomFields($dryRun = false)
{
    global $beanList, $beanFiles;
    
    // Target modules for custom field removal
    $modules = array(
        'Accounts',
        'Cases',
        'Contacts',
        'Leads',
        'Meetings',
        'Opportunities',
        'Project',
        'Prospects'
    );
    
    // Fields to remove from each module
    $fields = array(
        'jjwg_maps_lng_c',
        'jjwg_maps_lat_c',
        'jjwg_maps_geocode_status_c',
        'jjwg_maps_address_c'
    );
    
    $results = array(
        'success' => 0,
        'failed' => 0,
        'skipped' => 0
    );
    
    require_once('modules/DynamicFields/DynamicField.php');
    require_once('include/SugarObjects/VardefManager.php');
    
    $GLOBALS['log']->info('Starting custom field removal for jjwg_Maps');
    $GLOBALS['log']->info('Target modules: ' . implode(', ', $modules));
    $GLOBALS['log']->info('Fields per module: ' . implode(', ', $fields));
    
    foreach ($modules as $module) {
        $GLOBALS['log']->info("Processing module: {$module}");
        
        // Verify module exists
        if (!isset($beanList[$module])) {
            $GLOBALS['log']->warn("Module {$module} not found in beanList, skipping");
            $results['skipped'] += count($fields);
            continue;
        }
        
        // Get bean for the module
        try {
            $bean = BeanFactory::newBean($module);
            if (!$bean) {
                $GLOBALS['log']->warn("Could not instantiate bean for module {$module}, skipping");
                $results['skipped'] += count($fields);
                continue;
            }
        } catch (Exception $e) {
            $GLOBALS['log']->error("Error instantiating bean for module {$module}: " . $e->getMessage());
            $results['skipped'] += count($fields);
            continue;
        }
        
        // Initialize DynamicField for this module
        $df = new DynamicField($module);
        $df->setup($bean);
        
        foreach ($fields as $fieldName) {
            $GLOBALS['log']->info("  Processing field: {$module}.{$fieldName}");
            
            try {
                // Check if field exists in fields_meta_data table
                $fieldId = $module . $fieldName;
                $db = DBManagerFactory::getInstance();
                $query = "SELECT id, name FROM fields_meta_data WHERE id = " . $db->quoted($fieldId) . " AND deleted = 0";
                $result = $db->query($query);
                $row = $db->fetchByAssoc($result);
                
                if (!$row) {
                    $GLOBALS['log']->warn("    Field {$fieldName} not found in fields_meta_data for module {$module}, may already be removed");
                    $results['skipped']++;
                    continue;
                }
                
                if ($dryRun) {
                    $GLOBALS['log']->info("    [DRY-RUN] Would remove field {$fieldName} from module {$module}");
                    $GLOBALS['log']->info("    [DRY-RUN] Would delete from fields_meta_data: {$fieldId}");
                    $GLOBALS['log']->info("    [DRY-RUN] Would drop column from {$bean->table_name}_cstm");
                    $GLOBALS['log']->info("    [DRY-RUN] Would clear vardefs cache for {$module}");
                    $results['success']++;
                } else {
                    // Delete the field using DynamicField
                    $GLOBALS['log']->info("    Removing field {$fieldName} from module {$module}");
                    $df->deleteField($fieldName);
                    
                    // Verify deletion from fields_meta_data
                    $verifyQuery = "SELECT id FROM fields_meta_data WHERE id = " . $db->quoted($fieldId) . " AND deleted = 0";
                    $verifyResult = $db->query($verifyQuery);
                    $verifyRow = $db->fetchByAssoc($verifyResult);
                    
                    if ($verifyRow) {
                        $GLOBALS['log']->error("    Field {$fieldName} still exists in fields_meta_data after deletion attempt");
                        $results['failed']++;
                    } else {
                        $GLOBALS['log']->info("    Successfully removed field {$fieldName} from module {$module}");
                        $results['success']++;
                    }
                }
            } catch (Exception $e) {
                $GLOBALS['log']->error("    Error removing field {$fieldName} from module {$module}: " . $e->getMessage());
                $results['failed']++;
            }
        }
        
        // Clear module cache after processing all fields
        if (!$dryRun) {
            $GLOBALS['log']->info("  Clearing vardefs cache for module {$module}");
            VardefManager::clearVardef($module, BeanFactory::getObjectName($module));
        }
    }
    
    return $results;
}

// Execute the removal process
try {
    $GLOBALS['log']->info('========================================');
    $GLOBALS['log']->info('Phase: Custom Field Removal');
    $GLOBALS['log']->info('========================================');
    
    $results = removeCustomFields($dryRun);
    
    $GLOBALS['log']->info('========================================');
    $GLOBALS['log']->info('Custom Field Removal Results:');
    $GLOBALS['log']->info("  Successful: {$results['success']}");
    $GLOBALS['log']->info("  Failed: {$results['failed']}");
    $GLOBALS['log']->info("  Skipped: {$results['skipped']}");
    $GLOBALS['log']->info('========================================');
    
    // Print results to console
    echo "\n";
    echo "========================================\n";
    echo "jjwg_Maps Custom Field Removal Complete\n";
    echo "========================================\n";
    echo "Mode: " . ($dryRun ? 'DRY-RUN' : 'LIVE') . "\n";
    echo "Successful: {$results['success']}\n";
    echo "Failed: {$results['failed']}\n";
    echo "Skipped: {$results['skipped']}\n";
    echo "========================================\n";
    
    if ($dryRun) {
        echo "\nThis was a dry-run. No changes were made.\n";
        echo "Run without --dry-run to execute the removal.\n";
    } else {
        echo "\nRemoval complete. Check logs for details.\n";
        echo "You may need to run Quick Repair & Rebuild in Admin panel.\n";
    }
    echo "\n";
    
    $exitCode = ($results['failed'] > 0) ? 1 : 0;
    
} catch (Exception $e) {
    $GLOBALS['log']->fatal('Fatal error during jjwg_Maps removal: ' . $e->getMessage());
    echo "\nFATAL ERROR: " . $e->getMessage() . "\n";
    echo "Check suitecrm.log for details.\n\n";
    $exitCode = 1;
}

// Cleanup
$GLOBALS['log']->info('jjwg_Maps Module Removal Script Finished');
sugar_cleanup(false);

// Disconnect database
if (class_exists('DBManagerFactory')) {
    $db = DBManagerFactory::getInstance();
    if ($db) {
        $db->disconnect();
    }
}

exit($exitCode);
