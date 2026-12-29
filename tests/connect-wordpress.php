<?php
// Run only via WP-CLI on a disposable WordPress database.
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local' || getenv('TB_DISPOSABLE_TEST_DB') !== 'yes') { exit(1); }
if (!function_exists('TuffBeatz\\Connect\\student_applications') || !post_type_exists('tb_audio_apply')) WP_CLI::error('Activate TUFF BEATZ first.');
$users=[]; $posts=[]; $previous=get_current_user_id(); $failure=null;
function tb_runtime_check($ok,$label) { if (!$ok) throw new RuntimeException($label); WP_CLI::log('PASS: '.$label); }
try {
 foreach (['foundation','elite'] as $package) {
  $login='tb_test_'.wp_generate_password(16,false,false);
  $uid=wp_insert_user(['user_login'=>$login,'user_pass'=>wp_generate_password(32),'user_email'=>$login.'@example.invalid','role'=>'subscriber']);
  if (is_wp_error($uid)) throw new RuntimeException('Fixture user creation failed');
  $users[]=$uid;
  $id=wp_insert_post(['post_type'=>'tb_audio_apply','post_status'=>'private','post_title'=>'Disposable test','meta_input'=>['_tb_connect_user_id'=>$uid,'_tb_audio_data'=>['email'=>$login.'@example.invalid','package'=>$package,'installment_cents'=>9900]]],true);
  if (is_wp_error($id)||!$id) throw new RuntimeException('Fixture application creation failed');
  $posts[]=$id;
 }
 wp_set_current_user(0);
 tb_runtime_check(\TuffBeatz\Connect\student_dashboard_route('/student-dashboard/', ''),'pretty student portal route');
 tb_runtime_check(\TuffBeatz\Connect\student_dashboard_route('/', '1'),'plain permalink student portal route');
 tb_runtime_check(!\TuffBeatz\Connect\student_dashboard_route('/learn-audio/', ''),'unrelated route untouched');
 tb_runtime_check(!\TuffBeatz\Connect\student_dashboard_route('/', ['1']),'invalid route query denied');
 tb_runtime_check(strpos(\TuffBeatz\Connect\student_dashboard(),'redirect_to=')!==false,'login redirects to portal');
 tb_runtime_check(\TuffBeatz\Connect\student_applications()===[],'anonymous records denied');
 tb_runtime_check(strpos(\TuffBeatz\Connect\student_dashboard(),'Please sign in')!==false,'anonymous sign-in prompt');
 $destination='https://staging.elearnz.com/my-learning/';
 tb_runtime_check(\TuffBeatz\Connect\elearnz_learning_url()===$destination,'owner-confirmed ELEARNZ destination without identity or token');
 tb_runtime_check(strpos(\TuffBeatz\Connect\student_dashboard(),'href="'.$destination.'"')!==false,'anonymous public LMS navigation');
 tb_runtime_check(strpos(\TuffBeatz\Connect\elearnz_learning_link(),'referrerpolicy="no-referrer"')!==false,'no student portal referrer to LMS');
 foreach ($users as $i=>$uid) {
  wp_set_current_user($uid);
  $records=\TuffBeatz\Connect\student_applications();
  tb_runtime_check(count($records)===1 && $records[0]['data']['package']===['foundation','elite'][$i],'student isolation '.$i);
  tb_runtime_check(!current_user_can('manage_options'),'subscriber lacks administrator permission');
  $dashboard=\TuffBeatz\Connect\student_dashboard();
  tb_runtime_check(strpos($dashboard,'href="'.$destination.'"')!==false,'signed-in LMS navigation '.$i);
  tb_runtime_check(strpos($dashboard,'Automatic TUFF BEATZ course assignment remains unavailable')!==false,'not misrepresented as automatic enrollment '.$i);
  tb_runtime_check(strpos($dashboard,'https://elearnz.com/my-learning/')===false,'no incorrect ELEARNZ destination '.$i);
 }
 update_post_meta($posts[1],'_tb_audio_data',['email'=>'mismatch@example.invalid','package'=>'elite']);
 tb_runtime_check(\TuffBeatz\Connect\student_applications()===[],'email mismatch denied');
 wp_set_current_user($users[0]);
 delete_post_meta($posts[0],'_tb_connect_user_id');
 tb_runtime_check(\TuffBeatz\Connect\student_applications()===[],'unlinked account denied');
} catch (Throwable $e) { $failure=$e->getMessage(); }
finally {
 wp_set_current_user($previous);
 foreach ($posts as $id) wp_delete_post($id,true);
 require_once ABSPATH.'wp-admin/includes/user.php';
 foreach ($users as $id) wp_delete_user($id);
}
if ($failure!==null) WP_CLI::error($failure);
WP_CLI::success('Runtime fixture checks passed.');
