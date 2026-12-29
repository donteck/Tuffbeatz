<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/oidc-transaction-policy.php';
// Restricted to disposable local WP-CLI tests until reviewed deployment.
function oidc_store_enabled() {
    return defined('WP_CLI')&&WP_CLI===true&&wp_get_environment_type()==='local'&&getenv('TB_DISPOSABLE_TEST_DB')==='yes';
}
function oidc_store_key($state) {
    return 'tb_oidc_tx_'.hash('sha256',$state);
}
function oidc_store_create($binding,$now) {
    if (!oidc_store_enabled()||!is_string($binding)||preg_match('/^[a-f0-9]{64}$/D',$binding)!==1||!is_int($now)||$now<0) return null;
    $record=oidc_transaction_candidate()+array('browser_binding'=>$binding,'created_at'=>$now,'consumed'=>false);
    return add_option(oidc_store_key($record['state']),$record,'',false)?$record:null;
}
function oidc_store_consume($state,$binding,$now) {
    if (!oidc_store_enabled()||!is_string($state)||preg_match('/^[A-Za-z0-9_-]{43}$/D',$state)!==1) return null;
    global $wpdb;
    $key=oidc_store_key($state);
    $raw=$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",$key));
    if (!is_string($raw)) return null;
    $record=maybe_unserialize($raw);
    if (!oidc_transaction_valid($record,$state,$binding,$now)) return null;
    // Compare-and-delete: only one caller can consume the exact stored value.
    $deleted=$wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name=%s AND BINARY option_value=BINARY %s",$key,$raw));
    wp_cache_delete($key,'options');
    if ($deleted!==1) return null;
    return $record;
}
