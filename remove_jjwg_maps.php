#!/usr/bin/env php
<?php
/**
 * jjwg_Maps Migration Script
 * 
 * This script removes jjwg_Maps module components from SuiteCRM installation.
 * It should be run from the SuiteCRM root directory.
 * 
 * Usage: php remove_jjwg_maps.php [--dry-run]
 * 
 * Options:
 *   --dry-run    Show what would be removed without making changes
 */

// Ensure script is run from command line
if (php_sapi_name() !== 'cli') {
    die("This script must be run from the command line.\n");
}

// Define SuiteCRM entry point
if (!defined('sugarEntry')) {
    define('sugarEntry', true);
}

// Change to script directory (should be SuiteCRM root)
chdir(dirname(__FILE__));

// Initialize SuiteCRM environment
require_once('include/entryPoint.php');
require_once('include/utils.php');

// Global configuration
$dryRun = in_array('--dry-run', $argv);
$logFile = 'jjwg_maps_migration.log';
$startTime = date('Y-m-d H:i:s');

/**
 * Log a message to both console and log file
 * 
 * @param string $message The message to log
 * @param string $level Log level (INFO, WARNING, ERROR, SUCCESS)
 */
function logMessage($message, $level = 'INFO') {
    global $logFile, $startTime;
    
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[$timestamp] [$level] $message\n";
    
    // Console output with color coding
    $colors = [
        'INFO' => "\033[0;36m",    // Cyan
        'SUCCESS' => "\033[0;32m", // Green
        'WARNING' => "\033[0;33m", // Yellow
        'ERROR' => "\033[0;31m",   // Red
        'RESET' => "\033[0m"       // Reset
    ];
    
    $color = isset($colors[$level]) ? $colors[$level] : '';
    echo $color . $logEntry . $colors['RESET'];
    
    // File output
    file_put_contents($logFile, $logEntry, FILE_APPEND);
}

/**
 * Remove logic hooks for jjwg_Maps module
 * 
 * This function removes all logic hook registrations for jjwg_Maps
 * from the specified modules without deleting the physical hook class files.
 * 
 * @return array Statistics about hook removal
 */
function removeLogicHooks() {
    global $dryRun;
    
    logMessage("Starting logic hook removal process...", 'INFO');
    
    $stats = [
        'attempted' => 0,
        'removed' => 0,
        'not_found' => 0,
        'errors' => 0
    ];
    
    // Hook definitions matching GoogleMaps.php installation
    // Each hook definition contains: module, hook event, order, description, file, class, function
    $hooks = [
        // Prospects (2 hooks)
        [
            'module'      => 'Prospects',
            'hook'        => 'before_save',
            'order'       => 77,
            'description' => 'updateGeocodeInfo',
            'file'        => 'modules/Prospects/ProspectsJjwg_MapsLogicHook.php',
            'class'       => 'ProspectsJjwg_MapsLogicHook',
            'function'    => 'updateGeocodeInfo',
        ],
        [
            'module'      => 'Prospects',
            'hook'        => 'after_save',
            'order'       => 77,
            'description' => 'updateRelatedMeetingsGeocodeInfo',
            'file'        => 'modules/Prospects/ProspectsJjwg_MapsLogicHook.php',
            'class'       => 'ProspectsJjwg_MapsLogicHook',
            'function'    => 'updateRelatedMeetingsGeocodeInfo',
        ],
        // Leads (2 hooks)
        [
            'module'      => 'Leads',
            'hook'        => 'before_save',
            'order'       => 77,
            'description' => 'updateGeocodeInfo',
            'file'        => 'modules/Leads/LeadsJjwg_MapsLogicHook.php',
            'class'       => 'LeadsJjwg_MapsLogicHook',
            'function'    => 'updateGeocodeInfo',
        ],
        [
            'module'      => 'Leads',
            'hook'        => 'after_save',
            'order'       => 77,
            'description' => 'updateRelatedMeetingsGeocodeInfo',
            'file'        => 'modules/Leads/LeadsJjwg_MapsLogicHook.php',
            'class'       => 'LeadsJjwg_MapsLogicHook',
            'function'    => 'updateRelatedMeetingsGeocodeInfo',
        ],
        // Contacts (2 hooks)
        [
            'module'      => 'Contacts',
            'hook'        => 'before_save',
            'order'       => 77,
            'description' => 'updateGeocodeInfo',
            'file'        => 'modules/Contacts/ContactsJjwg_MapsLogicHook.php',
            'class'       => 'ContactsJjwg_MapsLogicHook',
            'function'    => 'updateGeocodeInfo',
        ],
        [
            'module'      => 'Contacts',
            'hook'        => 'after_save',
            'order'       => 77,
            'description' => 'updateRelatedMeetingsGeocodeInfo',
            'file'        => 'modules/Contacts/ContactsJjwg_MapsLogicHook.php',
            'class'       => 'ContactsJjwg_MapsLogicHook',
            'function'    => 'updateRelatedMeetingsGeocodeInfo',
        ],
        // Meetings (1 hook)
        [
            'module'      => 'Meetings',
            'hook'        => 'after_save',
            'order'       => 77,
            'description' => 'updateMeetingGeocodeInfo',
            'file'        => 'modules/Meetings/MeetingsJjwg_MapsLogicHook.php',
            'class'       => 'MeetingsJjwg_MapsLogicHook',
            'function'    => 'updateMeetingGeocodeInfo',
        ],
        // Opportunities (5 hooks)
        [
            'module'      => 'Opportunities',
            'hook'        => 'before_save',
            'order'       => 77,
            'description' => 'updateGeocodeInfo',
            'file'        => 'modules/Opportunities/OpportunitiesJjwg_MapsLogicHook.php',
            'class'       => 'OpportunitiesJjwg_MapsLogicHook',
            'function'    => 'updateGeocodeInfo',
        ],
        [
            'module'      => 'Opportunities',
            'hook'        => 'after_save',
            'order'       => 77,
            'description' => 'updateRelatedMeetingsGeocodeInfo',
            'file'        => 'modules/Opportunities/OpportunitiesJjwg_MapsLogicHook.php',
            'class'       => 'OpportunitiesJjwg_MapsLogicHook',
            'function'    => 'updateRelatedMeetingsGeocodeInfo',
        ],
        [
            'module'      => 'Opportunities',
            'hook'        => 'after_save',
            'order'       => 78,
            'description' => 'updateRelatedProjectGeocodeInfo',
            'file'        => 'modules/Opportunities/OpportunitiesJjwg_MapsLogicHook.php',
            'class'       => 'OpportunitiesJjwg_MapsLogicHook',
            'function'    => 'updateRelatedProjectGeocodeInfo',
        ],
        [
            'module'      => 'Opportunities',
            'hook'        => 'after_relationship_add',
            'order'       => 77,
            'description' => 'addRelationship',
            'file'        => 'modules/Opportunities/OpportunitiesJjwg_MapsLogicHook.php',
            'class'       => 'OpportunitiesJjwg_MapsLogicHook',
            'function'    => 'addRelationship',
        ],
        [
            'module'      => 'Opportunities',
            'hook'        => 'after_relationship_delete',
            'order'       => 77,
            'description' => 'deleteRelationship',
            'file'        => 'modules/Opportunities/OpportunitiesJjwg_MapsLogicHook.php',
            'class'       => 'OpportunitiesJjwg_MapsLogicHook',
            'function'    => 'deleteRelationship',
        ],
        // Cases (4 hooks)
        [
            'module'      => 'Cases',
            'hook'        => 'before_save',
            'order'       => 77,
            'description' => 'updateGeocodeInfo',
            'file'        => 'modules/Cases/CasesJjwg_MapsLogicHook.php',
            'class'       => 'CasesJjwg_MapsLogicHook',
            'function'    => 'updateGeocodeInfo',
        ],
        [
            'module'      => 'Cases',
            'hook'        => 'after_save',
            'order'       => 77,
            'description' => 'updateRelatedMeetingsGeocodeInfo',
            'file'        => 'modules/Cases/CasesJjwg_MapsLogicHook.php',
            'class'       => 'CasesJjwg_MapsLogicHook',
            'function'    => 'updateRelatedMeetingsGeocodeInfo',
        ],
        [
            'module'      => 'Cases',
            'hook'        => 'after_relationship_add',
            'order'       => 77,
            'description' => 'addRelationship',
            'file'        => 'modules/Cases/CasesJjwg_MapsLogicHook.php',
            'class'       => 'CasesJjwg_MapsLogicHook',
            'function'    => 'addRelationship',
        ],
        [
            'module'      => 'Cases',
            'hook'        => 'after_relationship_delete',
            'order'       => 77,
            'description' => 'deleteRelationship',
            'file'        => 'modules/Cases/CasesJjwg_MapsLogicHook.php',
            'class'       => 'CasesJjwg_MapsLogicHook',
            'function'    => 'deleteRelationship',
        ],
        // Project (4 hooks)
        [
            'module'      => 'Project',
            'hook'        => 'before_save',
            'order'       => 77,
            'description' => 'updateGeocodeInfo',
            'file'        => 'modules/Project/ProjectJjwg_MapsLogicHook.php',
            'class'       => 'ProjectJjwg_MapsLogicHook',
            'function'    => 'updateGeocodeInfo',
        ],
        [
            'module'      => 'Project',
            'hook'        => 'after_save',
            'order'       => 77,
            'description' => 'updateRelatedMeetingsGeocodeInfo',
            'file'        => 'modules/Project/ProjectJjwg_MapsLogicHook.php',
            'class'       => 'ProjectJjwg_MapsLogicHook',
            'function'    => 'updateRelatedMeetingsGeocodeInfo',
        ],
        [
            'module'      => 'Project',
            'hook'        => 'after_relationship_add',
            'order'       => 77,
            'description' => 'addRelationship',
            'file'        => 'modules/Project/ProjectJjwg_MapsLogicHook.php',
            'class'       => 'ProjectJjwg_MapsLogicHook',
            'function'    => 'addRelationship',
        ],
        [
            'module'      => 'Project',
            'hook'        => 'after_relationship_delete',
            'order'       => 77,
            'description' => 'deleteRelationship',
            'file'        => 'modules/Project/ProjectJjwg_MapsLogicHook.php',
            'class'       => 'ProjectJjwg_MapsLogicHook',
            'function'    => 'deleteRelationship',
        ],
        // Accounts (7 hooks)
        [
            'module'      => 'Accounts',
            'hook'        => 'before_save',
            'order'       => 77,
            'description' => 'updateGeocodeInfo',
            'file'        => 'modules/Accounts/AccountsJjwg_MapsLogicHook.php',
            'class'       => 'AccountsJjwg_MapsLogicHook',
            'function'    => 'updateGeocodeInfo',
        ],
        [
            'module'      => 'Accounts',
            'hook'        => 'after_save',
            'order'       => 77,
            'description' => 'updateRelatedMeetingsGeocodeInfo',
            'file'        => 'modules/Accounts/AccountsJjwg_MapsLogicHook.php',
            'class'       => 'AccountsJjwg_MapsLogicHook',
            'function'    => 'updateRelatedMeetingsGeocodeInfo',
        ],
        [
            'module'      => 'Accounts',
            'hook'        => 'after_save',
            'order'       => 78,
            'description' => 'updateRelatedProjectGeocodeInfo',
            'file'        => 'modules/Accounts/AccountsJjwg_MapsLogicHook.php',
            'class'       => 'AccountsJjwg_MapsLogicHook',
            'function'    => 'updateRelatedProjectGeocodeInfo',
        ],
        [
            'module'      => 'Accounts',
            'hook'        => 'after_save',
            'order'       => 79,
            'description' => 'updateRelatedOpportunitiesGeocodeInfo',
            'file'        => 'modules/Accounts/AccountsJjwg_MapsLogicHook.php',
            'class'       => 'AccountsJjwg_MapsLogicHook',
            'function'    => 'updateRelatedOpportunitiesGeocodeInfo',
        ],
        [
            'module'      => 'Accounts',
            'hook'        => 'after_save',
            'order'       => 80,
            'description' => 'updateRelatedCasesGeocodeInfo',
            'file'        => 'modules/Accounts/AccountsJjwg_MapsLogicHook.php',
            'class'       => 'AccountsJjwg_MapsLogicHook',
            'function'    => 'updateRelatedCasesGeocodeInfo',
        ],
        [
            'module'      => 'Accounts',
            'hook'        => 'after_relationship_add',
            'order'       => 77,
            'description' => 'addRelationship',
            'file'        => 'modules/Accounts/AccountsJjwg_MapsLogicHook.php',
            'class'       => 'AccountsJjwg_MapsLogicHook',
            'function'    => 'addRelationship',
        ],
        [
            'module'      => 'Accounts',
            'hook'        => 'after_relationship_delete',
            'order'       => 77,
            'description' => 'deleteRelationship',
            'file'        => 'modules/Accounts/AccountsJjwg_MapsLogicHook.php',
            'class'       => 'AccountsJjwg_MapsLogicHook',
            'function'    => 'deleteRelationship',
        ],
    ];
    
    // Group hooks by module for reporting
    $moduleHooks = [];
    foreach ($hooks as $hook) {
        if (!isset($moduleHooks[$hook['module']])) {
            $moduleHooks[$hook['module']] = [];
        }
        $moduleHooks[$hook['module']][] = $hook;
    }
    
    // Process each hook
    foreach ($hooks as $hook) {
        $stats['attempted']++;
        
        $module = $hook['module'];
        $event = $hook['hook'];
        $order = $hook['order'];
        $description = $hook['description'];
        $class = $hook['class'];
        $function = $hook['function'];
        
        logMessage("Processing: {$module} -> {$event} (order: {$order}, function: {$function})", 'INFO');
        
        // Check if logic_hooks.php file exists for this module
        $logicHookFile = "custom/modules/{$module}/logic_hooks.php";
        if (!file_exists($logicHookFile)) {
            logMessage("  Hook file not found: {$logicHookFile}", 'WARNING');
            $stats['not_found']++;
            continue;
        }
        
        // Check if hook is currently registered
        require_once 'include/utils/logic_utils.php';
        $hook_array = get_hook_array($module);
        
        $action_array = [
            $order,
            $description,
            $hook['file'],
            $class,
            $function
        ];
        
        if (!isset($hook_array[$event]) || !check_existing_element($hook_array, $event, $action_array)) {
            logMessage("  Hook not registered (already removed or never installed)", 'WARNING');
            $stats['not_found']++;
            continue;
        }
        
        // Remove the hook (or simulate in dry-run mode)
        if ($dryRun) {
            logMessage("  [DRY-RUN] Would remove: {$module}::{$event} ({$class}::{$function})", 'INFO');
            $stats['removed']++;
        } else {
            try {
                remove_logic_hook($module, $event, $action_array);
                logMessage("  Successfully removed: {$module}::{$event} ({$class}::{$function})", 'SUCCESS');
                $stats['removed']++;
            } catch (Exception $e) {
                logMessage("  Error removing hook: {$e->getMessage()}", 'ERROR');
                $stats['errors']++;
            }
        }
    }
    
    // Summary by module
    logMessage("\n=== Logic Hook Removal Summary ===", 'INFO');
    foreach ($moduleHooks as $module => $moduleHookList) {
        $count = count($moduleHookList);
        logMessage("  {$module}: {$count} hook(s)", 'INFO');
    }
    
    return $stats;
}

/**
 * Main execution function
 */
function main() {
    global $dryRun, $startTime;
    
    logMessage("=== jjwg_Maps Migration Script ===", 'INFO');
    logMessage("Start time: {$startTime}", 'INFO');
    
    if ($dryRun) {
        logMessage("Running in DRY-RUN mode - no changes will be made", 'WARNING');
    }
    
    logMessage("", 'INFO');
    
    // Step 1: Remove logic hooks
    logMessage("Step 1: Removing logic hooks...", 'INFO');
    $hookStats = removeLogicHooks();
    
    // Display final statistics
    logMessage("\n=== Migration Complete ===", 'SUCCESS');
    logMessage("Logic Hooks:", 'INFO');
    logMessage("  Attempted: {$hookStats['attempted']}", 'INFO');
    logMessage("  Removed: {$hookStats['removed']}", 'INFO');
    logMessage("  Not Found: {$hookStats['not_found']}", 'INFO');
    logMessage("  Errors: {$hookStats['errors']}", 'INFO');
    
    $endTime = date('Y-m-d H:i:s');
    logMessage("\nEnd time: {$endTime}", 'INFO');
    
    if ($dryRun) {
        logMessage("\nThis was a DRY-RUN. No actual changes were made.", 'WARNING');
        logMessage("Run without --dry-run to perform the actual migration.", 'WARNING');
    }
    
    // Exit with appropriate code
    if ($hookStats['errors'] > 0) {
        logMessage("\nMigration completed with errors!", 'ERROR');
        exit(1);
    } else {
        logMessage("\nMigration completed successfully!", 'SUCCESS');
        exit(0);
    }
}

// Run the migration
main();
