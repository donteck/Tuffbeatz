<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/enrollment-schema.php';
// Explicit CLI-only installation on a disposable local database.
// No activation hook, production migration or entitlement grants.
function install_disposable_enrollment_schema() {
    if (!defined('WP_CLI')||WP_CLI!==true||wp_get_environment_type()!=='local'||getenv('TB_DISPOSABLE_TEST_DB')!=='yes') return new \WP_Error('environment','Disposable local CLI database required.');
    global $wpdb;
    $prefix=$wpdb->prefix.'tb_connect_';
    if (preg_match('/^[A-Za-z0-9_]+$/D',$prefix)!==1) return new \WP_Error('prefix','Invalid table prefix.');
    $tables=array('enrollments','enrollment_courses','enrollment_audit');
    // Refuse existing tables: this is a fresh-install rehearsal, not an upgrade.
    foreach ($tables as $suffix) {
        $name=$prefix.$suffix;
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',$wpdb->esc_like($name)))!==null||$wpdb->last_error!=='') return new \WP_Error('existing','Existing table or inspection failure.');
    }
    foreach (enrollment_schema() as $sql) {
        if ($wpdb->query($sql)===false) return new \WP_Error('migration','Installation failed; discard the disposable database before retrying.');
    }
    foreach ($tables as $suffix) {
        $name=$prefix.$suffix;
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',$wpdb->esc_like($name)))!==$name||$wpdb->last_error!=='') return new \WP_Error('verification','Table verification failed.');
    }
    return true;
}
