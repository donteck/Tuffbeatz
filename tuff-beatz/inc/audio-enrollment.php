<?php
if (!defined('ABSPATH')) exit;
add_action('init',function(){
 register_post_type('tb_audio_apply',array('label'=>'Audio Applications','public'=>false,'show_ui'=>true,'show_in_menu'=>true,'show_in_rest'=>false,'supports'=>array('title'),'capability_type'=>array('tb_audio_application','tb_audio_applications'),'map_meta_cap'=>false,'capabilities'=>array('edit_post'=>'manage_options','read_post'=>'manage_options','delete_post'=>'manage_options','edit_posts'=>'manage_options','edit_others_posts'=>'manage_options','publish_posts'=>'manage_options','read_private_posts'=>'manage_options','delete_posts'=>'manage_options','create_posts'=>'do_not_allow')));
});
function tb_audio_apply_submit(){
 $back=home_url('/learn-audio/');
 $redirect=function($status)use($back){wp_safe_redirect(add_query_arg('application',$status,$back).'#la-enroll',303);exit;};
 if($_SERVER['REQUEST_METHOD']!=='POST'||!isset($_POST['tb_nonce'])||!is_string($_POST['tb_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tb_nonce'])),'tb_audio_apply'))$redirect('invalid');
 $get=function($k){return isset($_POST[$k])&&is_string($_POST[$k])?sanitize_text_field(wp_unslash($_POST[$k])):'';};
 if($get('website')!=='')$redirect('invalid');
 $rates=array('foundation'=>99,'professional'=>299,'elite'=>499);$discounts=array('1'=>0,'3'=>5,'6'=>10,'12'=>15);
 $name=$get('student_name');$email=sanitize_email($get('student_email'));$package=$get('package');$term=$get('term');$level=$get('experience');$availability=$get('availability');$zone=$get('timezone');$goals=$get('goals');
 if(!$name||strlen($name)>120||!is_email($email)||strlen($email)>254||!isset($rates[$package],$discounts[$term])||!in_array($level,array('beginner','intermediate','advanced'),true)||!$availability||!$zone||!$goals||strlen($availability)>300||strlen($zone)>100||strlen($goals)>2000||$get('ack')!=='yes')$redirect('invalid');
 $key='tb_audio_rate_'.hash_hmac('sha256',strtolower($email),wp_salt('nonce'));if(get_transient($key))$redirect('duplicate');
 $amount=$rates[$package]*(int)$term*(100-$discounts[$term]);$annual=$amount*(12/(int)$term);
 $id=wp_insert_post(array('post_type'=>'tb_audio_apply','post_status'=>'private','post_title'=>'Audio application — '.$name,'meta_input'=>array('_tb_audio_data'=>array('name'=>$name,'email'=>$email,'package'=>$package,'term'=>$term,'experience'=>$level,'availability'=>$availability,'timezone'=>$zone,'goals'=>$goals,'installment_cents'=>$amount,'annual_cents'=>$annual,'status'=>'pending_review','acknowledged_at'=>current_time('mysql',true)))),true);
 if(is_wp_error($id)||!$id)$redirect('error');
 set_transient($key,1,10*MINUTE_IN_SECONDS);
 wp_mail(get_option('admin_email'),'New TUFF BEATZ audio application','A new application is awaiting review in WordPress: '.admin_url('post.php?post='.$id.'&action=edit'));
 $redirect('received');
}
add_action('admin_post_nopriv_tb_audio_apply','tb_audio_apply_submit');
add_action('admin_post_tb_audio_apply','tb_audio_apply_submit');
add_action('add_meta_boxes_tb_audio_apply',function(){add_meta_box('tb_audio_details','Student application','tb_audio_application_details','tb_audio_apply','normal','high');});
function tb_audio_application_details($post){if(!current_user_can('manage_options'))return;$d=get_post_meta($post->ID,'_tb_audio_data',true);if(!is_array($d))return;echo '<table class="widefat striped">';foreach($d as $k=>$v){if(!is_scalar($v))continue;echo '<tr><th>'.esc_html(ucwords(str_replace('_',' ',$k))).'</th><td>'.esc_html(substr($k,-6)==='_cents'?'$'.number_format((float)$v/100,2):$v).'</td></tr>';}echo '</table><p>Application only. No payment or ELEARNZ account has been created.</p>';}
