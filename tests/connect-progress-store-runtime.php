<?php
if (!defined('WP_CLI')||!WP_CLI||wp_get_environment_type()!=='local'||getenv('TB_DISPOSABLE_TEST_DB')!=='yes') exit(1);
require_once get_template_directory().'/inc/connect/test-progress-store.php';
use function TuffBeatz\Connect\store_disposable_test_progress;
use function TuffBeatz\Connect\test_progress_store_key;
$admin=get_user_by('login','connect_admin');
if (!$admin) WP_CLI::error('Missing fixture administrator');
$ref='tb-test-'.bin2hex(random_bytes(16));
$key=test_progress_store_key($ref,7);
$data=array('version'=>'1.0','test'=>true,'external_id'=>$ref,'courses'=>array(array('course_id'=>7,'total_lessons'=>3,'completed_lessons'=>2)));
try {
 wp_set_current_user(0);
 if (!is_wp_error(store_disposable_test_progress($data,$ref,7))) throw new RuntimeException('Anonymous write accepted');
 wp_set_current_user($admin->ID);
 $record=store_disposable_test_progress($data,$ref,7);
 if (is_wp_error($record)||$record['progress']['percent']!==66) throw new RuntimeException('Valid progress rejected');
 if (get_option($key)!==$record) throw new RuntimeException('Snapshot not persisted');
 if (!is_wp_error(store_disposable_test_progress($data,$ref,8))) throw new RuntimeException('Wrong course accepted');
 $data['test']=false;
 if (!is_wp_error(store_disposable_test_progress($data,$ref,7))) throw new RuntimeException('Non-test snapshot accepted');
 if (get_option($key)!==$record) throw new RuntimeException('Invalid response overwrote snapshot');
} finally {delete_option($key);wp_set_current_user(0);}
WP_CLI::success('Six synthetic progress storage checks passed.');
