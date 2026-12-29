<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/subscription-policy.php';
// Synthetic fixture ledger only; not proof of payment or entitlement.
function record_disposable_test_invoice($invoice,$expected) {
    if (!defined('WP_CLI')||WP_CLI!==true||wp_get_environment_type()!=='local'||getenv('TB_DISPOSABLE_TEST_DB')!=='yes'||!current_user_can('manage_options')) return new \WP_Error('denied','Test ledger unavailable.');
    if (!verify_test_subscription_invoice($invoice,$expected)) return new \WP_Error('invalid','Invoice mismatch.');
    foreach (array('id'=>'in_','customer'=>'cus_','subscription'=>'sub_','account'=>'acct_') as $field=>$prefix) {
        if (!preg_match('/^'. $prefix .'[A-Za-z0-9]{1,100}$/D',$expected[$field])) return new \WP_Error('invalid','Invalid test identifier.');
    }
    $key='tb_fixture_invoice_'.hash('sha256',$expected['account'].':'.$expected['id']);
    $record=array('fixture'=>true,'account'=>$expected['account'],'invoice'=>$expected['id'],'customer'=>$expected['customer'],'subscription'=>$expected['subscription'],'amount_cents'=>$expected['amount_cents'],'currency'=>'usd');
    // Direct INSERT relies on the unique option_name index; add_option may upsert.
    global $wpdb;
    $result=$wpdb->query($wpdb->prepare("INSERT IGNORE INTO {$wpdb->options} (option_name,option_value,autoload) VALUES (%s,%s,%s)",$key,maybe_serialize($record),'no'));
    if ($result===1) {wp_cache_delete($key,'options');wp_cache_delete('notoptions','options');return 'recorded';}
    if ($result!==0) return new \WP_Error('storage','Test ledger unavailable.');
    $raw=$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",$key));
    return is_string($raw)&&maybe_unserialize($raw)===$record?'duplicate':new \WP_Error('conflict','Invoice ledger conflict.');
}
