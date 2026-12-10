<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;

// Read-only dashboard. An administrator explicitly links a private application
// to a WordPress account. Linking is not enrollment or payment approval.
add_action('add_meta_boxes_tb_audio_apply', function () {
    add_meta_box('tb_connect_student_link', 'Student dashboard account', __NAMESPACE__ . '\\student_link_box', 'tb_audio_apply', 'side');
});
function student_link_box($post) {
    if (!current_user_can('manage_options')) return;
    wp_nonce_field('tb_connect_link_' . $post->ID, 'tb_connect_link_nonce');
    echo '<p>Link an existing WordPress user ID after verifying identity. Zero removes access. This does not grant ELEARNZ enrollment.</p>';
    echo '<label>WordPress user ID <input type="number" min="0" name="tb_connect_user_id" value="' . esc_attr((int)get_post_meta($post->ID, '_tb_connect_user_id', true)) . '"></label>';
}
add_action('save_post_tb_audio_apply', function ($id) {
    if (!current_user_can('manage_options') || wp_is_post_revision($id) || wp_is_post_autosave($id)) return;
    if (!isset($_POST['tb_connect_link_nonce'], $_POST['tb_connect_user_id']) || !is_string($_POST['tb_connect_link_nonce']) || !is_string($_POST['tb_connect_user_id'])) return;
    if (!wp_verify_nonce(wp_unslash($_POST['tb_connect_link_nonce']), 'tb_connect_link_' . $id)) return;
    $raw = wp_unslash($_POST['tb_connect_user_id']);
    if (!preg_match('/^[0-9]+$/D', $raw)) return;
    $uid = (int)$raw;
    if (!$uid) { delete_post_meta($id, '_tb_connect_user_id'); return; }
    $user = get_user_by('id', $uid);
    $data = get_post_meta($id, '_tb_audio_data', true);
    if (!$user || !is_array($data) || empty($data['email']) || strcasecmp($user->user_email, $data['email']) !== 0) return;
    update_post_meta($id, '_tb_connect_user_id', $uid);
});
function student_applications() {
    if (!is_user_logged_in()) return array();
    $user = wp_get_current_user();
    $posts = get_posts(array('post_type'=>'tb_audio_apply','post_status'=>'private','posts_per_page'=>-1,'fields'=>'ids','meta_key'=>'_tb_connect_user_id','meta_value'=>(string)$user->ID,'suppress_filters'=>true));
    $out = array();
    foreach ($posts as $id) {
        $data = get_post_meta($id, '_tb_audio_data', true);
        if (!is_array($data) || empty($data['email']) || strcasecmp($user->user_email, $data['email']) !== 0) continue;
        $out[] = array('data'=>$data,'schedule'=>get_post_meta($id,'_tb_audio_schedule',true));
    }
    return $out;
}
add_action('template_redirect', function () {
    if (!is_page()) return;
    $post = get_queried_object();
    if ($post instanceof \WP_Post && (has_shortcode($post->post_content,'tb_student_dashboard') || is_page_template('page-student-dashboard.php'))) {
        if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
        nocache_headers();
    }
});
function student_dashboard() {
    if (!is_user_logged_in()) return '<section class="tb-connect-dashboard"><h2>Student portal</h2><p>Please sign in to view your application.</p><a href="'.esc_url(wp_login_url(get_permalink())).'">Sign in</a></section>';
    wp_enqueue_style('tb-connect-dashboard',get_template_directory_uri().'/assets/css/connect-dashboard.css',array(),'2.0.3');
    $records = student_applications();
    ob_start();
    ?>
    <section class="tb-connect-dashboard" aria-label="Student dashboard">
      <p class="tb-connect-kicker">TUFF BEATZ · STUDENT PORTAL</p>
      <h1>Welcome, <?php echo esc_html(wp_get_current_user()->display_name); ?></h1>
      <p>Manage your music education journey.</p>
      <?php if (!$records): ?><p>No application is linked to your account. Contact the academy for assistance.</p><?php endif; ?>
      <?php foreach ($records as $record): $d=$record['data']; $s=$record['schedule']; ?>
      <div class="tb-connect-grid">
        <article><h2>Training package</h2><p><?php echo esc_html(ucfirst($d['package']??'Unknown')); ?></p><p>12-month program · Application record</p></article>
        <article><h2>Tuition estimate</h2><p><?php echo esc_html('$'.number_format((float)($d['installment_cents']??0)/100,2)); ?> per installment</p><p>Not a payment receipt. Live payment history is unavailable.</p></article>
        <article><h2>Weekly instruction</h2><?php if (is_array($s)&&!empty($s['date'])): ?><p><?php echo esc_html(($s['date']??'').' '.($s['time']??'').' Eastern'); ?></p><p>Draft reservation only — not confirmed.</p><?php else: ?><p>No draft schedule assigned.</p><?php endif; ?></article>
        <article><h2>ELEARNZ courses</h2><p>Course access pending verified live enrollment. Test enrollments do not grant access.</p></article>
      </div>
      <?php endforeach; ?>
      <p><a href="<?php echo esc_url(admin_url('profile.php')); ?>">Manage account profile</a> · <a href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>">Sign out</a></p>
    </section>
    <?php return ob_get_clean();
}
add_shortcode('tb_student_dashboard', __NAMESPACE__ . '\\student_dashboard');
