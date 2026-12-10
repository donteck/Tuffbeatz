<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
add_action('admin_menu', function () {
    add_submenu_page('edit.php?post_type=tb_audio_apply','Academy Overview','Academy Overview','manage_options','tb-connect-academy',__NAMESPACE__ . '\\academy_overview');
});
function academy_overview() {
    if (!current_user_can('manage_options')) wp_die('Access denied.', '', array('response'=>403));
    $counts = wp_count_posts('tb_audio_apply');
    $total = (int)($counts->private ?? 0);
    $links = array(
      'Student applications'=>'edit.php?post_type=tb_audio_apply',
      'Instructor calendar'=>'edit.php?post_type=tb_audio_apply&page=tb-audio-calendar',
      'ELEARNZ course links'=>'edit.php?post_type=tb_audio_apply&page=tb-audio-course-links',
      'Package mapping'=>'edit.php?post_type=tb_audio_apply&page=tb-audio-mapping',
      'ELEARNZ connection tools'=>'edit.php?post_type=tb_audio_apply&page=tb-audio-connect'
    );
    echo '<div class="wrap"><h1>TUFF BEATZ Academy Overview</h1><p>Read-only administration center. Application counts are not confirmed enrollments.</p>';
    echo '<h2>Private applications: '.esc_html((string)$total).'</h2><p>Configured weekly capacity: 20 seats across two Saturday sessions. Actual availability is managed in the instructor calendar.</p>';
    echo '<h2>Existing management tools</h2><ul>';
    foreach ($links as $label=>$path) echo '<li><a href="'.esc_url(admin_url($path)).'">'.esc_html($label).'</a></li>';
    echo '</ul><h2>Integration readiness</h2><p>Live tuition, SSO, progress synchronization and credential issuance are not enabled by Connect. No live health checks have been performed.</p></div>';
}
