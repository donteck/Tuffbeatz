<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
add_action('admin_menu', function () {
    $GLOBALS['tb_connect_academy_hook']=add_submenu_page('edit.php?post_type=tb_audio_apply','Academy Overview','Academy Overview','manage_options','tb-connect-academy',__NAMESPACE__ . '\\academy_overview');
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
    echo '<div class="wrap tb-executive"><h1>TUFF BEATZ | Executive Academy</h1><p>Read-only overview. Applications are not confirmed enrollments.</p><div class="tb-executive-grid">';
    $metrics=array('Private applications'=>(string)$total,'Configured weekly seats'=>'20','Confirmed enrollments'=>'Unavailable','Verified live tuition'=>'Unavailable','Academic progress'=>'Unavailable','Issued credentials'=>'Unavailable');
    foreach($metrics as $label=>$value) echo '<section class="tb-executive-card"><h2>'.esc_html($label).'</h2><p>'.esc_html($value).'</p></section>';
    echo '</div><h2>Application demand by package</h2><p>Private application records only; not confirmed students or reserved seats.</p><div class="tb-executive-grid">';
    require_once __DIR__.'/application-analytics.php';
    $demand=application_package_metrics();
    if (is_wp_error($demand)) echo '<p>Application analytics unavailable.</p>';
    else foreach ($demand as $package=>$count) echo '<section class="tb-executive-card"><h2>'.esc_html(ucfirst($package)).'</h2><p>'.esc_html(number_format_i18n($count)).'</p></section>';
    echo '</div><h2>Enrollment repository status</h2>';
    require_once __DIR__.'/enrollment-analytics.php';
    $pending=disposable_enrollment_metrics();
    if (is_wp_error($pending)) echo '<p>Authoritative enrollment metrics unavailable.</p>';
    else {
        echo '<p>Disposable test records only. Not confirmed students or reserved seats.</p><div class="tb-executive-grid">';
        foreach ($pending as $package=>$count) echo '<section class="tb-executive-card"><h2>'.esc_html(ucfirst($package)).'</h2><p>'.esc_html(number_format_i18n($count)).'</p></section>';
        echo '</div>';
    }
    echo '<div>';
    echo '</div><h2>Tuition planning — not collected revenue</h2><div class="tb-executive-grid">';
    require_once __DIR__.'/tuition-engine.php';
    foreach(array('foundation','professional','elite') as $package) {
        $quote=tuition_quote($package,1);
        if (is_wp_error($quote)) continue;
        $monthly=$quote['installment_cents']/100;
        echo '<section class="tb-executive-card"><h2>'.esc_html(ucfirst($package)).'</h2><p>'.esc_html('$'.number_format_i18n($monthly,2).' / month').'</p><small>'.esc_html('20-seat single-package scenario: $'.number_format_i18n($monthly*20,2).' gross monthly tuition').'</small></section>';
    }
    echo '</div><p>Illustrative full-capacity scenarios, not additive; excludes discounts, fees, taxes and refunds.</p><h2>Management tools</h2><div class="tb-executive-grid">';
    foreach ($links as $label=>$path) echo '<a class="tb-executive-card" href="'.esc_url(admin_url($path)).'">'.esc_html($label).'</a>';
    echo '</div><h2>Integration readiness</h2><div class="tb-executive-grid">';
    foreach(array('ELEARNZ catalog'=>'Existing connection tools; live health not checked','Stripe'=>'Test mode only; live billing not enabled','Single sign-on'=>'Not activated','Academic synchronization'=>'Not activated','Certificates'=>'Not activated') as $label=>$value) echo '<section class="tb-executive-card"><h2>'.esc_html($label).'</h2><p>'.esc_html($value).'</p></section>';
    echo '</div><p>Configured capacity is two Saturday groups of ten; actual availability is managed separately.</p></div>';
}
add_action('admin_enqueue_scripts',function($hook){
    if (!current_user_can('manage_options') || empty($GLOBALS['tb_connect_academy_hook']) || $hook!==$GLOBALS['tb_connect_academy_hook']) return;
    wp_enqueue_style('tb-connect-executive',get_template_directory_uri().'/assets/css/connect-executive.css',array(),'2.2.10');
});
