<?php
if (!defined('WP_CLI')||!WP_CLI||wp_get_environment_type()!=='local'||getenv('TB_DISPOSABLE_TEST_DB')!=='yes') exit(1);
require_once get_template_directory().'/inc/connect/enrollment-repository.php';
use function TuffBeatz\Connect\create_disposable_pending_enrollment;
global $wpdb;
$p=$wpdb->prefix.'tb_connect_';
$admin=get_user_by('login','connect_admin');
if (!$admin) WP_CLI::error('Missing disposable administrator');
$uid=wp_insert_user(array('user_login'=>'enroll_'.wp_generate_password(12,false,false),'user_pass'=>wp_generate_password(32),'role'=>'subscriber'));
if (is_wp_error($uid)) WP_CLI::error('Fixture creation failed');
$id=0;$now=time();
try {
 wp_set_current_user($uid);
 if (!is_wp_error(create_disposable_pending_enrollment($uid,'elite',$now,$now+31536000))) throw new RuntimeException('Subscriber write accepted');
 wp_set_current_user($admin->ID);
 if (!is_wp_error(create_disposable_pending_enrollment($uid,'invalid',$now,$now+31536000))) throw new RuntimeException('Invalid package accepted');
 $result=create_disposable_pending_enrollment($uid,'elite',$now,$now+31536000);
 if (!is_int($result)||$result<1) throw new RuntimeException('Pending creation failed');
 $id=$result;
 $row=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$p}enrollments WHERE id=%d",$id),ARRAY_A);
 if (!$row||$row['status']!=='pending'||(int)$row['user_id']!==$uid||$row['package']!=='elite'||$row['approved_by']!==null) throw new RuntimeException('Pending record invalid');
 $audit=$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$p}enrollment_audit WHERE enrollment_id=%d AND actor_id=%d AND event_type=%s",$id,$admin->ID,'pending_created'));
 if ((int)$audit!==1) throw new RuntimeException('Audit missing');
 if ((int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$p}enrollment_courses WHERE enrollment_id=%d",$id))!==0) throw new RuntimeException('Unexpected course grant');
} finally {
 if ($id) {$wpdb->delete($p.'enrollment_audit',array('enrollment_id'=>$id));$wpdb->delete($p.'enrollments',array('id'=>$id));}
 wp_set_current_user(0);
 require_once ABSPATH.'wp-admin/includes/user.php';
 wp_delete_user($uid);
}
WP_CLI::success('Six pending enrollment repository checks passed.');
