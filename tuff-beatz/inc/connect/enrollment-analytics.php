<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
// Only disposable records exist today; never present them as live students.
function disposable_enrollment_metrics() {
    if (!current_user_can('manage_options')||wp_get_environment_type()!=='local'||getenv('TB_DISPOSABLE_TEST_DB')!=='yes') return new \WP_Error('unavailable','Enrollment metrics unavailable.');
    global $wpdb;
    $table=$wpdb->prefix.'tb_connect_enrollments';
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',$wpdb->esc_like($table)))!==$table) return new \WP_Error('unavailable','Enrollment metrics unavailable.');
    $rows=$wpdb->get_results("SELECT package, COUNT(*) AS total FROM {$table} WHERE status='pending' GROUP BY package",ARRAY_A);
    if ($wpdb->last_error||!is_array($rows)) return new \WP_Error('unavailable','Enrollment metrics unavailable.');
    $out=array('foundation'=>0,'professional'=>0,'elite'=>0,'unclassified'=>0);
    foreach ($rows as $row) {
        $key=in_array($row['package'],array('foundation','professional','elite'),true)?$row['package']:'unclassified';
        $out[$key]+=(int)$row['total'];
    }
    return $out;
}
