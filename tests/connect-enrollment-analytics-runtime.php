<?php
if (!defined('WP_CLI')||!WP_CLI||wp_get_environment_type()!=='local'||getenv('TB_DISPOSABLE_TEST_DB')!=='yes') exit(1);
require_once get_template_directory().'/inc/connect/enrollment-analytics.php';
require_once get_template_directory().'/inc/connect/enrollment-repository.php';
use function TuffBeatz\Connect\disposable_enrollment_metrics;
use function TuffBeatz\Connect\create_disposable_pending_enrollment;
$admin=get_user_by('login','connect_admin');
if (!$admin) WP_CLI::error('Missing administrator');
global $wpdb;
$uid=0;$id=0;
try {
 wp_set_current_user(0);
 if (!is_wp_error(disposable_enrollment_metrics())) throw new RuntimeException('Unauthorized analytics');
 wp_set_current_user($admin->ID);
 $before=disposable_enrollment_metrics();
 if (is_wp_error($before)) throw new RuntimeException('Baseline unavailable');
 $uid=wp_insert_user(array('user_login'=>'fixture_'.bin2hex(random_bytes(8)),'user_pass'=>wp_generate_password(32),'role'=>'subscriber'));
 if (is_wp_error($uid)) throw new RuntimeException('Fixture user failed');
 $id=create_disposable_pending_enrollment($uid,'elite',time(),time()+86400);
 if (is_wp_error($id)) throw new RuntimeException('Fixture enrollment failed');
 $after=disposable_enrollment_metrics();
 $before['elite']++;
 if ($after!==$before) throw new RuntimeException('Pending count mismatch');
 ob_start();
 try { \TuffBeatz\Connect\academy_overview(); } finally {$html=ob_get_clean();}
 if (strpos($html,'Disposable test records only')===false||strpos($html,'Confirmed enrollments')===false||strpos($html,'Unavailable')===false) throw new RuntimeException('Dashboard labels missing');
} finally {
 if (is_int($id)&&$id>0) {
 $wpdb->delete($wpdb->prefix.'tb_connect_enrollment_audit',array('enrollment_id'=>$id));
 $wpdb->delete($wpdb->prefix.'tb_connect_enrollments',array('id'=>$id));
 }
 if (is_int($uid)&&$uid>0) {require_once ABSPATH.'wp-admin/includes/user.php';wp_delete_user($uid);}
 wp_set_current_user(0);
}
WP_CLI::success('Enrollment analytics authorization, persistence and dashboard labels passed.');
