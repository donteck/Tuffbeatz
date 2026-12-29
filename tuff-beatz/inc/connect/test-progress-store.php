<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/test-progress-client.php';
function test_progress_store_enabled() {
    return defined('WP_CLI')&&WP_CLI===true&&wp_get_environment_type()==='local'&&getenv('TB_DISPOSABLE_TEST_DB')==='yes'&&current_user_can('manage_options');
}
function test_progress_store_key($ref,$course) {
    return 'tb_test_progress_'.hash('sha256',$ref.':'.$course);
}
function store_disposable_test_progress($data,$ref,$course) {
    if (!test_progress_store_enabled()||!is_string($ref)||preg_match('/^tb-test-[a-f0-9]{32}$/D',$ref)!==1||!is_int($course)||$course<1) return new \WP_Error('denied','Synthetic progress unavailable.');
    $row=validate_test_progress_response($data,$ref,$course);
    if (is_wp_error($row)) return $row;
    $record=array('test'=>true,'external_id'=>$ref,'observed_at'=>time(),'progress'=>$row);
    $key=test_progress_store_key($ref,$course);
    update_option($key,$record,false);
    if (get_option($key)!==$record) return new \WP_Error('storage','Synthetic progress unavailable.');
    return $record;
}
