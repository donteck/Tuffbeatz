<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
// Pending records only. No entitlement, activation or capacity reservation.
function create_disposable_pending_enrollment($uid,$package,$starts,$expires) {
    if (!defined('WP_CLI')||WP_CLI!==true||wp_get_environment_type()!=='local'||getenv('TB_DISPOSABLE_TEST_DB')!=='yes'||!current_user_can('manage_options')) return new \WP_Error('denied','Enrollment unavailable.');
    if (!is_int($uid)||$uid<1||!is_string($package)||!in_array($package,array('foundation','professional','elite'),true)||!is_int($starts)||!is_int($expires)||$starts<0||$expires<=$starts) return new \WP_Error('invalid','Invalid enrollment.');
    $user=get_userdata($uid);
    if (!$user||$user->roles!==array('subscriber')) return new \WP_Error('identity','Student account required.');
    global $wpdb;
    $p=$wpdb->prefix.'tb_connect_';
    $now=time();
    if ($wpdb->query('START TRANSACTION')===false) return new \WP_Error('database','Enrollment unavailable.');
    try {
        $ok=$wpdb->insert($p.'enrollments',array('reference'=>bin2hex(random_bytes(16)),'user_id'=>$uid,'package'=>$package,'status'=>'pending','starts_at'=>$starts,'expires_at'=>$expires,'created_at'=>$now),array('%s','%d','%s','%s','%d','%d','%d'));
        if ($ok!==1) throw new \RuntimeException();
        $id=(int)$wpdb->insert_id;
        if ($id<1||$wpdb->insert($p.'enrollment_audit',array('enrollment_id'=>$id,'actor_id'=>get_current_user_id(),'event_type'=>'pending_created','created_at'=>$now),array('%d','%d','%s','%d'))!==1) throw new \RuntimeException();
        if ($wpdb->query('COMMIT')===false) throw new \RuntimeException();
        return $id;
    } catch (\Throwable $e) {
        $wpdb->query('ROLLBACK');
        return new \WP_Error('database','Enrollment unavailable.');
    }
}
