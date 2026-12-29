<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
// Application demand only, not enrollment, revenue or seat availability.
function application_package_metrics() {
    if (!current_user_can('manage_options')) return new \WP_Error('analytics_forbidden','Access denied.');
    global $wpdb;
    $counts=array('foundation'=>0,'professional'=>0,'elite'=>0,'unclassified'=>0);
    $limit=5000;
    $ids=$wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type=%s AND post_status=%s ORDER BY ID LIMIT %d",'tb_audio_apply','private',$limit+1));
    if ($wpdb->last_error!==''||!is_array($ids)||count($ids)>$limit) return new \WP_Error('analytics_unavailable','Application analytics unavailable.');
    foreach ($ids as $id) {
        $data=get_post_meta((int)$id,'_tb_audio_data',true);
        $package=is_array($data)?($data['package']??null):null;
        $key=is_string($package)&&in_array($package,array('foundation','professional','elite'),true)?$package:'unclassified';
        $counts[$key]++;
    }
    return $counts;
}
