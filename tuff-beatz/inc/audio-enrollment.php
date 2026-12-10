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

/* V4.3: administrator-approved, finite installment Checkout. Test mode only until reviewed. */
function tb_audio_stripe_request($method,$endpoint,$body=array(),$idem=''){
 if(!defined('TB_AUDIO_STRIPE_SECRET')||strpos(TB_AUDIO_STRIPE_SECRET,'sk_test_')!==0)return new WP_Error('stripe_config','Configure a Stripe test secret in wp-config.php.');
 $headers=array('Authorization'=>'Bearer '.TB_AUDIO_STRIPE_SECRET);
 if($idem)$headers['Idempotency-Key']=$idem;
 $args=array('method'=>$method,'headers'=>$headers,'timeout'=>25,'redirection'=>0);
 if($method==='POST')$args['body']=$body;
 $res=wp_remote_request('https://api.stripe.com/v1/'.$endpoint,$args);
 if(is_wp_error($res))return $res;
 $data=json_decode(wp_remote_retrieve_body($res),true);
 if(wp_remote_retrieve_response_code($res)!==200||!is_array($data))return new WP_Error('stripe_api','Stripe request failed. Check the Stripe dashboard.');
 return $data;
}
add_action('add_meta_boxes_tb_audio_apply',function(){add_meta_box('tb_audio_payment','Stripe tuition — test mode','tb_audio_payment_box','tb_audio_apply','normal','high');});
function tb_audio_payment_box($post){
 if(!current_user_can('manage_options'))return;
 $d=get_post_meta($post->ID,'_tb_audio_data',true);if(!is_array($d))return;
 $ledger=get_post_meta($post->ID,'_tb_audio_test_ledger',true);if(!is_array($ledger))$ledger=array();
 $session=get_post_meta($post->ID,'_tb_audio_test_session',true);
 echo '<p>Test payments only. No real tuition is collected and no student access is granted.</p><p>Verified test installments: '.esc_html(count($ledger)).' / '.esc_html(12/max(1,(int)$d['term'])).'</p>';
 if(is_array($session)&&!empty($session['url']))echo '<p><a target="_blank" rel="noopener noreferrer" href="'.esc_url($session['url']).'">Open current test checkout</a></p>';
 $notice=get_transient('tb_audio_pay_notice_'.get_current_user_id());if($notice){delete_transient('tb_audio_pay_notice_'.get_current_user_id());echo '<p>'.esc_html($notice).'</p>';}
 foreach(array('create'=>'Approve and create next test checkout','verify'=>'Verify current test payment') as $op=>$label){
 $url=wp_nonce_url(add_query_arg(array('action'=>'tb_audio_payment','id'=>$post->ID,'op'=>$op),admin_url('admin-post.php')),'tb_audio_payment_'.$post->ID.'_'.$op);
 echo '<p><a class="button" href="'.esc_url($url).'">'.esc_html($label).'</a></p>';
 }
}
add_action('admin_post_tb_audio_payment',function(){
 if(!current_user_can('manage_options'))wp_die('Forbidden',403);
 $id=isset($_GET['id'])?absint($_GET['id']):0;$op=isset($_GET['op'])&&is_string($_GET['op'])?sanitize_key($_GET['op']):'';
 if(get_post_type($id)!=='tb_audio_apply'||!in_array($op,array('create','verify'),true))wp_die('Invalid application');
 check_admin_referer('tb_audio_payment_'.$id.'_'.$op);
 $done=function($message)use($id){set_transient('tb_audio_pay_notice_'.get_current_user_id(),$message,60);wp_safe_redirect(admin_url('post.php?post='.$id.'&action=edit'));exit;};
 $d=get_post_meta($id,'_tb_audio_data',true);$rates=array('foundation'=>99,'professional'=>299,'elite'=>499);$discount=array(1=>0,3=>5,6=>10,12=>15);
 if(!is_array($d)||!isset($rates[$d['package']],$discount[(int)$d['term']])||!is_email($d['email']))$done('Invalid application data.');
 $term=(int)$d['term'];$amount=$rates[$d['package']]*$term*(100-$discount[$term]);$limit=12/$term;
 $ledger=get_post_meta($id,'_tb_audio_test_ledger',true);if(!is_array($ledger))$ledger=array();
 $session=get_post_meta($id,'_tb_audio_test_session',true);
 if($op==='create'){
 if(count($ledger)>=$limit)$done('All test installments verified.');
 if(is_array($session)&&!empty($session['id']))$done('Verify the existing checkout before creating another.');
 $number=count($ledger)+1;
 $data=tb_audio_stripe_request('POST','checkout/sessions',array('mode'=>'payment','payment_method_types'=>array('card'),'customer_email'=>$d['email'],'client_reference_id'=>(string)$id,'line_items'=>array(array('quantity'=>1,'price_data'=>array('currency'=>'usd','unit_amount'=>$amount,'product_data'=>array('name'=>'TUFF BEATZ '.ucfirst($d['package']).' test installment '.$number.' of '.$limit)))),'metadata'=>array('application_id'=>(string)$id,'installment'=>(string)$number),'success_url'=>home_url('/learn-audio/?payment=test-return#la-enroll'),'cancel_url'=>home_url('/learn-audio/#la-enroll')),'tb-audio-test-'.$id.'-'.$number);
 if(is_wp_error($data))$done($data->get_error_message());
 if(empty($data['id'])||empty($data['url'])||!empty($data['livemode'])||wp_parse_url($data['url'],PHP_URL_HOST)!=='checkout.stripe.com')$done('Unexpected Stripe response.');
 update_post_meta($id,'_tb_audio_test_session',array('id'=>$data['id'],'url'=>$data['url'],'number'=>$number));
 $done('Test checkout created. Open the link above.');
 }
 if(!is_array($session)||empty($session['id']))$done('No active test checkout.');
 $data=tb_audio_stripe_request('GET','checkout/sessions/'.rawurlencode($session['id']));
 if(is_wp_error($data))$done($data->get_error_message());
 if(!empty($data['livemode'])||($data['payment_status']??'')!=='paid'||($data['status']??'')!=='complete'||($data['currency']??'')!=='usd'||(int)($data['amount_total']??0)!==$amount||($data['metadata']['application_id']??'')!==(string)$id||($data['metadata']['installment']??'')!==(string)$session['number'])$done('Payment is not verified. No access granted.');
 if(!isset($ledger[$session['id']])){$ledger[$session['id']]=array('amount_cents'=>$amount,'verified_at'=>current_time('mysql',true));update_post_meta($id,'_tb_audio_test_ledger',$ledger);}
 delete_post_meta($id,'_tb_audio_test_session');
 $done('Test installment verified. No live enrollment activated.');
});

/* V4.4: ELEARNZ integration readiness. No test payment grants access. */
function tb_audio_elearnz_url(){
 $configured=defined('TB_AUDIO_ELEARNZ_URL')?TB_AUDIO_ELEARNZ_URL:'https://staging.elearnz.com/';
 if(!is_string($configured))return '';
 $url=esc_url_raw($configured,array('https'));
 return wp_parse_url($url,PHP_URL_SCHEME)==='https'&&wp_parse_url($url,PHP_URL_HOST)?$url:'';
}
add_action('add_meta_boxes_tb_audio_apply',function(){
 add_meta_box('tb_audio_elearnz','ELEARNZ learning platform','tb_audio_elearnz_box','tb_audio_apply','normal','default');
});
function tb_audio_elearnz_box($post){
 if(!current_user_can('manage_options'))return;
 $d=get_post_meta($post->ID,'_tb_audio_data',true);if(!is_array($d))return;
 $url=tb_audio_elearnz_url();
 echo '<p><strong>Platform configuration:</strong> '.esc_html($url?'Platform URL configured: '.$url:'Invalid platform URL').'</p>';
 echo '<p>Current staging: https://staging.elearnz.com/ — planned production: https://elearnz.com/. Set TB_AUDIO_ELEARNZ_URL in wp-config.php to switch environments after validation.</p>';
 echo '<p><strong>Requested program:</strong> '.esc_html(ucfirst($d['package']??'')).'</p>';
 echo '<p><strong>Provisioning:</strong> Not enabled. A verified live payment and authenticated ELEARNZ enrollment API are required.</p>';
 echo '<p>Stripe test installments never activate educational access. No student credentials or personal information are transmitted by this integration.</p>';
 if($url)echo '<p><a class="button" target="_blank" rel="noopener noreferrer" href="'.esc_url($url).'">Open ELEARNZ platform</a></p>';
}
