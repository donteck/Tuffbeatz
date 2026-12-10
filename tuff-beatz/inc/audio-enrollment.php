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
 if(!$name||strlen($name)>120||!is_email($email)||strlen($email)>254||!isset($rates[$package],$discounts[$term])||!in_array($level,array('beginner','intermediate','advanced'),true)||!in_array($availability,array('Saturday 09:00-10:00 ET','Saturday 11:00-12:00 ET','Either Saturday session'),true)||!$zone||!$goals||strlen($availability)>300||strlen($zone)>100||strlen($goals)>2000||$get('ack')!=='yes')$redirect('invalid');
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

/* V4.5: private draft weekly scheduling; no live booking or access before enrollment. */
add_action('add_meta_boxes_tb_audio_apply',function(){add_meta_box('tb_audio_schedule','Weekly group lesson — draft schedule','tb_audio_schedule_box','tb_audio_apply','normal','default');});
function tb_audio_schedule_box($post){
 if(!current_user_can('manage_options'))return;
 $s=get_post_meta($post->ID,'_tb_audio_schedule',true);if(!is_array($s))$s=array();
 wp_nonce_field('tb_audio_schedule_'.$post->ID,'tb_audio_schedule_nonce');
 echo '<p>Plan one 60-minute weekly group session with Emmanuel Tuffet, up to 10 students per session. Draft reservations only; no student notification or confirmed booking.</p>';
 echo '<p><label>First session date <input type="date" name="tb_audio_start" value="'.esc_attr($s['date']??'').'"></label></p>';
 echo '<p><label>Saturday session <select name="tb_audio_time"><option value="">Select session</option><option value="09:00" '.selected($s['time']??'','09:00',false).'>9–10 AM Eastern</option><option value="11:00" '.selected($s['time']??'','11:00',false).'>11 AM–12 PM Eastern</option></select></label></p>';
 echo '<p><label>Instructor time zone <select name="tb_audio_zone">';
 foreach(array('America/New_York') as $z)echo '<option value="'.esc_attr($z).'" '.selected($s['zone']??'America/New_York',$z,false).'>'.esc_html($z).'</option>';
 echo '</select></label></p><p><label><input type="checkbox" name="tb_audio_clear" value="1"> Remove draft reservation</label></p>';
 if(!empty($s['date']))echo '<p>Draft: '.esc_html($s['date'].' '.$s['time'].' '.$s['zone']).' — 60 minutes weekly for 12 calendar months.</p>';
 $notice=get_transient('tb_audio_schedule_notice_'.get_current_user_id());if($notice){delete_transient('tb_audio_schedule_notice_'.get_current_user_id());echo '<p role="alert">'.esc_html($notice).'</p>';}
}
function tb_audio_schedule_intervals($s){
 try{
 $zone=new DateTimeZone($s['zone']);$start=DateTimeImmutable::createFromFormat('!Y-m-d H:i',$s['date'].' '.$s['time'],$zone);
 if(!$start||$start->format('Y-m-d H:i')!==$s['date'].' '.$s['time']||$start->format('N')!=='6'||$s['zone']!=='America/New_York'||!in_array($s['time'],array('09:00','11:00'),true))return array();
 $end=$start->modify('+12 months');$out=array();
 for($d=$start;$d<$end;$d=$d->modify('+1 week')){
 if($d->format('H:i')!==$s['time'])return array();
 $out[]=array($d->getTimestamp(),$d->getTimestamp()+3600);
 }return $out;
 }catch(Exception $e){return array();}
}
add_action('save_post_tb_audio_apply',function($id){
 if(!current_user_can('manage_options')||wp_is_post_revision($id)||wp_is_post_autosave($id)||!isset($_POST['tb_audio_schedule_nonce'])||!is_string($_POST['tb_audio_schedule_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tb_audio_schedule_nonce'])),'tb_audio_schedule_'.$id))return;
 $get=function($k){return isset($_POST[$k])&&is_string($_POST[$k])?sanitize_text_field(wp_unslash($_POST[$k])):'';};
 $notice=function($m){set_transient('tb_audio_schedule_notice_'.get_current_user_id(),$m,120);};
 if($get('tb_audio_clear')==='1'){delete_post_meta($id,'_tb_audio_schedule');$notice('Draft reservation removed.');return;}
 $s=array('date'=>$get('tb_audio_start'),'time'=>$get('tb_audio_time'),'zone'=>$get('tb_audio_zone'),'status'=>'draft');
 if(!$s['date']&&!$s['time'])return;
 if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$s['date'])||!preg_match('/^\d{2}:\d{2}$/D',$s['time'])||!in_array($s['zone'],DateTimeZone::listIdentifiers(),true)){$notice('Invalid date, time or zone. Existing draft unchanged.');return;}
 $slots=tb_audio_schedule_intervals($s);if(!$slots){$notice('Choose a Saturday at 9 AM or 11 AM Eastern.');return;}
 global $wpdb;
 $lock='tb_audio_schedule_'.md5($wpdb->prefix);
 if((int)$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 3)',$lock))!==1){$notice('Calendar busy. Try again.');return;}
 try{
 $others=get_posts(array('post_type'=>'tb_audio_apply','post_status'=>'private','posts_per_page'=>-1,'fields'=>'ids','post__not_in'=>array($id),'meta_key'=>'_tb_audio_schedule','suppress_filters'=>true));
 $counts=array_fill(0,count($slots),0);foreach($others as $other){$existing=get_post_meta($other,'_tb_audio_schedule',true);if(!is_array($existing))continue;foreach(tb_audio_schedule_intervals($existing) as $a){foreach($slots as $i=>$b){if($a[0]<$b[1]&&$b[0]<$a[1]&&++$counts[$i]>=10){$notice('Session capacity reached (10 students). Existing draft unchanged.');return;}}}}
 update_post_meta($id,'_tb_audio_schedule',$s);$notice('Draft weekly reservation saved. No confirmed enrollment or notification.');
 }finally{$wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)',$lock));}
});
add_action('admin_menu',function(){add_submenu_page('edit.php?post_type=tb_audio_apply','Instructor Calendar','Instructor Calendar','manage_options','tb-audio-calendar','tb_audio_calendar_page');});
function tb_audio_calendar_page(){
 if(!current_user_can('manage_options'))return;
 $rows=array();$now=time();$until=$now+30*DAY_IN_SECONDS;
 foreach(get_posts(array('post_type'=>'tb_audio_apply','post_status'=>'private','posts_per_page'=>-1,'meta_key'=>'_tb_audio_schedule')) as $p){
 $s=get_post_meta($p->ID,'_tb_audio_schedule',true);if(!is_array($s))continue;
 foreach(tb_audio_schedule_intervals($s) as $slot)if($slot[0]>=$now&&$slot[0]<$until)$rows[]=array($slot[0],$p->ID,$p->post_title);
 }
 usort($rows,function($a,$b){return $a[0]<=>$b[0];});
 echo '<div class="wrap"><h1>Instructor Calendar — next 30 days</h1><p>Draft reservations only. Maximum 10 students per session. Times shown in WordPress site time zone: '.esc_html(wp_timezone_string()).'.</p><table class="widefat striped"><thead><tr><th>Start</th><th>End</th><th>Application</th><th>Status</th></tr></thead><tbody>';
 foreach($rows as $r)echo '<tr><td>'.esc_html(wp_date('Y-m-d H:i',$r[0])).'</td><td>'.esc_html(wp_date('H:i',$r[0]+3600)).'</td><td><a href="'.esc_url(admin_url('post.php?post='.$r[1].'&action=edit')).'">'.esc_html($r[2]).'</a></td><td>Draft</td></tr>';
 if(!$rows)echo '<tr><td colspan="4">No upcoming draft reservations.</td></tr>';
 echo '</tbody></table></div>';
}

/* V4.5.3: administrator-managed course destination registry. Links are not enrollment credentials. */
function tb_audio_course_links(){
 $links=get_option('tb_audio_course_links',array());return is_array($links)?$links:array();
}
add_action('admin_menu',function(){add_submenu_page('edit.php?post_type=tb_audio_apply','ELEARNZ Course Links','ELEARNZ Course Links','manage_options','tb-audio-course-links','tb_audio_course_links_page');});
function tb_audio_course_links_page(){
 if(!current_user_can('manage_options'))return;
 $links=tb_audio_course_links();
 echo '<div class="wrap"><h1>TUFF BEATZ × ELEARNZ — Course Links</h1><p>Manage course destinations here. ELEARNZ remains responsible for authentication and course permissions. No student access is granted by saving a URL.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="tb_audio_save_links">';
 wp_nonce_field('tb_audio_save_links');
 foreach(array('foundation','professional','elite') as $key){echo '<h2>'.esc_html(ucfirst($key)).'</h2><p>Enter one ELEARNZ course URL per line.</p><textarea class="large-text" rows="5" name="'.esc_attr($key).'">'.esc_textarea(implode("\n",$links[$key]??array())).'</textarea>';}
 submit_button('Save course links');echo '</form></div>';
}
add_action('admin_post_tb_audio_save_links',function(){
 if(!current_user_can('manage_options'))wp_die('Forbidden');check_admin_referer('tb_audio_save_links');
 $links=array();$host=wp_parse_url(tb_audio_elearnz_url(),PHP_URL_HOST);
 foreach(array('foundation','professional','elite') as $key){
 $raw=isset($_POST[$key])&&is_string($_POST[$key])?wp_unslash($_POST[$key]):'';
 $links[$key]=array();
 foreach(preg_split('/\r\n|\r|\n/',$raw) as $line){
 if(trim($line)==='')continue;$url=esc_url_raw(trim($line),array('https'));
 if(!$host||wp_parse_url($url,PHP_URL_SCHEME)!=='https'||wp_parse_url($url,PHP_URL_HOST)!==$host||wp_parse_url($url,PHP_URL_USER)||wp_parse_url($url,PHP_URL_PASS))wp_die('Invalid course URL. Use HTTPS on the configured ELEARNZ host.');
 $links[$key][]=$url;
 }$links[$key]=array_values(array_unique($links[$key]));
 }
 update_option('tb_audio_course_links',$links,false);
 wp_safe_redirect(admin_url('edit.php?post_type=tb_audio_apply&page=tb-audio-course-links'));exit;
});
add_action('add_meta_boxes_tb_audio_apply',function(){add_meta_box('tb_audio_course_destinations','Assigned package — course destinations','tb_audio_course_destinations_box','tb_audio_apply','normal','default');});
function tb_audio_course_destinations_box($post){
 if(!current_user_can('manage_options'))return;
 $d=get_post_meta($post->ID,'_tb_audio_data',true);if(!is_array($d))return;
 $links=tb_audio_course_links();$host=wp_parse_url(tb_audio_elearnz_url(),PHP_URL_HOST);
 echo '<p>Administrator reference only. Student delivery requires verified live enrollment and ELEARNZ access permissions.</p>';
 foreach($links[$d['package']??'']??array() as $url){if(!$host||wp_parse_url($url,PHP_URL_HOST)!==$host)continue;echo '<p><a target="_blank" rel="noopener noreferrer" href="'.esc_url($url).'">'.esc_html($url).'</a></p>';}
 echo '<p><a href="'.esc_url(admin_url('edit.php?post_type=tb_audio_apply&page=tb-audio-course-links')).'">Manage package course links</a></p>';
}

/* Connect V1.0: authenticated read-only catalog client. */
add_action('admin_menu',function(){add_submenu_page('edit.php?post_type=tb_audio_apply','ELEARNZ Connect','ELEARNZ Connect','manage_options','tb-audio-connect','tb_audio_connect_page');});
function tb_audio_connect_page(){
 if(!current_user_can('manage_options'))return;
 echo '<div class="wrap"><h1>ELEARNZ Connect V1.0</h1><p>Read-only catalog discovery. No student data is sent.</p><p>Environment: '.esc_html(tb_audio_elearnz_url()).'</p>';
 if(!defined('TB_AUDIO_ELEARNZ_USER')||!defined('TB_AUDIO_ELEARNZ_APP_PASSWORD')||!tb_audio_elearnz_url()){echo '<p>Connection credentials are not configured. Set TB_AUDIO_ELEARNZ_USER and TB_AUDIO_ELEARNZ_APP_PASSWORD in wp-config.php.</p></div>';return;}
 echo '<form method="post">';wp_nonce_field('tb_audio_catalog');echo '<label>Catalog page <input type="number" min="1" max="10000" name="catalog_page" value="1"></label> ';submit_button('Fetch course catalog','primary','fetch_catalog',false);echo '</form>';
 if(isset($_POST['fetch_catalog'])){
 check_admin_referer('tb_audio_catalog');
 $page=max(1,min(10000,absint($_POST['catalog_page']??1)));
 $url=add_query_arg('page',$page,trailingslashit(tb_audio_elearnz_url()).'wp-json/elearnz-connect/v1/courses');
 $res=wp_safe_remote_get($url,array('headers'=>array('Authorization'=>'Basic '.base64_encode(TB_AUDIO_ELEARNZ_USER.':'.TB_AUDIO_ELEARNZ_APP_PASSWORD)),'timeout'=>20,'redirection'=>0,'limit_response_size'=>1048576));
 if(is_wp_error($res)||wp_remote_retrieve_response_code($res)!==200){echo '<p>Connection failed. Check HTTPS, endpoint deployment and integration credentials.</p></div>';return;}
 $data=json_decode(wp_remote_retrieve_body($res),true);
 if(!is_array($data)||!isset($data['courses'])||!is_array($data['courses'])){echo '<p>Unexpected catalog response.</p></div>';return;}
 echo '<p>Connected. Page '.esc_html($page).' of '.esc_html((int)($data['total_pages']??0)).'.</p><table class="widefat striped"><thead><tr><th>ID</th><th>Course</th><th>URL</th></tr></thead><tbody>';
 foreach($data['courses'] as $c){if(!is_array($c)||!isset($c['id'],$c['title'],$c['url'])||!is_string($c['title'])||!is_string($c['url']))continue;if(wp_parse_url($c['url'],PHP_URL_HOST)!==wp_parse_url(tb_audio_elearnz_url(),PHP_URL_HOST)||wp_parse_url($c['url'],PHP_URL_SCHEME)!=='https')continue;echo '<tr><td>'.esc_html((int)$c['id']).'</td><td>'.esc_html($c['title']).'</td><td><a href="'.esc_url($c['url']).'" target="_blank" rel="noopener noreferrer">'.esc_html($c['url']).'</a></td></tr>';}
 echo '</tbody></table><p>Use ELEARNZ Course Links to assign destinations to packages.</p>';
 }echo '</div>';
}

/* Connect V1.1: synthetic identity test, never sends real applicant information. */
add_action('admin_menu',function(){add_submenu_page('edit.php?post_type=tb_audio_apply','ELEARNZ Identity Test','ELEARNZ Identity Test','manage_options','tb-audio-identity-test','tb_audio_identity_test_page');});
function tb_audio_identity_test_page(){
 if(!current_user_can('manage_options'))return;
 echo '<div class="wrap"><h1>ELEARNZ Identity Test</h1><p>Creates or retrieves one synthetic subscriber on staging only. No applicant information, live enrollment or course access is transferred.</p>';
 if(!defined('TB_AUDIO_ELEARNZ_USER')||!defined('TB_AUDIO_ELEARNZ_APP_PASSWORD')||wp_parse_url(tb_audio_elearnz_url(),PHP_URL_HOST)!=='staging.elearnz.com'){echo '<p>Staging credentials required.</p></div>';return;}
 echo '<form method="post">';wp_nonce_field('tb_audio_identity_test');submit_button('Run synthetic identity test','primary','tb_identity_test');echo '</form>';
 if(isset($_POST['tb_identity_test'])){
 check_admin_referer('tb_audio_identity_test');
 $ref=get_option('tb_audio_synthetic_ref','');if(!is_string($ref)||!preg_match('/^tb-test-[a-f0-9]{32}$/D',$ref)){$ref='tb-test-'.str_replace('-','',wp_generate_uuid4());add_option('tb_audio_synthetic_ref',$ref,'',false);$ref=get_option('tb_audio_synthetic_ref',$ref);}
 $res=wp_safe_remote_post('https://staging.elearnz.com/wp-json/elearnz-connect/v1/students',array('headers'=>array('Authorization'=>'Basic '.base64_encode(TB_AUDIO_ELEARNZ_USER.':'.TB_AUDIO_ELEARNZ_APP_PASSWORD),'Content-Type'=>'application/json'),'body'=>wp_json_encode(array('external_id'=>$ref,'email'=>$ref.'@example.com','name'=>'TUFF BEATZ Integration Test')),'timeout'=>20,'redirection'=>0,'limit_response_size'=>65536));
 $data=is_wp_error($res)?null:json_decode(wp_remote_retrieve_body($res),true);
 if(is_wp_error($res)||wp_remote_retrieve_response_code($res)!==200||!is_array($data)||($data['external_id']??'')!==$ref||($data['test']??false)!==true||empty($data['student_id']))echo '<p>Test failed. Check staging configuration, permissions and deployment.</p>';
 else{update_option('tb_audio_synthetic_student_id',absint($data['student_id']),false);echo '<p>Test identity mapped to ELEARNZ user ID '.esc_html(absint($data['student_id'])).'. No course access granted.</p>';}
 }echo '</div>';
}

/* Connect V1.2: environment-scoped catalog and explicit package mapping. */
function tb_audio_mapping_host(){ $url=tb_audio_elearnz_url();return wp_parse_url($url,PHP_URL_SCHEME)==='https'?strtolower((string)wp_parse_url($url,PHP_URL_HOST)):''; }
function tb_audio_mapping_state(){
 $state=get_option('tb_audio_mapping_v12',array());$host=tb_audio_mapping_host();
 return $host&&is_array($state)&&($state['host']??'')===$host?$state:array('host'=>$host,'catalog'=>array(),'packages'=>array(),'pages'=>array());
}
add_action('admin_menu',function(){add_submenu_page('edit.php?post_type=tb_audio_apply','ELEARNZ Package Mapping','ELEARNZ Package Mapping','manage_options','tb-audio-mapping','tb_audio_mapping_page');});
function tb_audio_mapping_page(){
 if(!current_user_can('manage_options'))return;
 $state=tb_audio_mapping_state();$host=$state['host'];$message='';
 if(isset($_POST['tb_mapping_action'])){
 check_admin_referer('tb_audio_mapping');$action=sanitize_key(wp_unslash($_POST['tb_mapping_action']));
 if(!$host){$message='Configure an HTTPS ELEARNZ environment.';}
 elseif($action==='fetch'){
 if(!defined('TB_AUDIO_ELEARNZ_USER')||!defined('TB_AUDIO_ELEARNZ_APP_PASSWORD')){$message='Configure API credentials first.';}
 else{
 $page=max(1,min(10000,absint($_POST['catalog_page']??1)));
 $url=add_query_arg('page',$page,trailingslashit(tb_audio_elearnz_url()).'wp-json/elearnz-connect/v1/courses');
 $res=wp_safe_remote_get($url,array('headers'=>array('Authorization'=>'Basic '.base64_encode(TB_AUDIO_ELEARNZ_USER.':'.TB_AUDIO_ELEARNZ_APP_PASSWORD)),'timeout'=>20,'redirection'=>0,'limit_response_size'=>1048576));
 $d=is_wp_error($res)?null:json_decode(wp_remote_retrieve_body($res),true);
 if(is_wp_error($res)||wp_remote_retrieve_response_code($res)!==200||!is_array($d)||($d['version']??'')!=='1.0'||(int)($d['page']??0)!==$page||!is_array($d['courses']??null)){$message='Catalog request failed; existing mapping unchanged.';}
 else{
 foreach($d['courses'] as $c){
 if(!is_array($c)||!is_int($c['id']??null)||$c['id']<1||!is_string($c['title']??null)||!is_string($c['url']??null))continue;
 $u=esc_url_raw($c['url'],array('https'));if(wp_parse_url($u,PHP_URL_SCHEME)!=='https'||wp_parse_url($u,PHP_URL_HOST)!==$host||wp_parse_url($u,PHP_URL_USER)||wp_parse_url($u,PHP_URL_PASS))continue;
 $state['catalog'][$c['id']]=array('id'=>$c['id'],'title'=>sanitize_text_field($c['title']),'url'=>$u,'seen'=>time());
 }
 $state['pages'][$page]=time();$state['total_pages']=absint($d['total_pages']??0);update_option('tb_audio_mapping_v12',$state,false);$message='Catalog page imported. Previously discovered courses are retained; verify publication before enrollment.';
 }
 }}
 elseif($action==='save'){
 $packages=array();foreach(array('foundation','professional','elite') as $key){
 $raw=$_POST['courses'][$key]??array();$packages[$key]=array();
 if(is_array($raw))foreach($raw as $id){if(!is_scalar($id))continue;$id=absint($id);if(isset($state['catalog'][$id]))$packages[$key][]=$id;}
 $packages[$key]=array_values(array_unique($packages[$key]));
 }
 $state['packages']=$packages;update_option('tb_audio_mapping_v12',$state,false);$message='Package mappings saved. No student access granted.';
 }}
 echo '<div class="wrap"><h1>ELEARNZ Package Mapping V1.2</h1><p>Environment: '.esc_html($host).'. Administrator-only mapping; no enrollment or access changes.</p>';
 if($message)echo '<p>'.esc_html($message).'</p>';
 echo '<form method="post">';wp_nonce_field('tb_audio_mapping');echo '<input type="hidden" name="tb_mapping_action" value="fetch"><label>Catalog page <input type="number" min="1" max="10000" name="catalog_page" value="1"></label> ';submit_button('Import catalog page','primary','submit',false);echo '</form><p>Discovered courses: '.count($state['catalog']).'. Catalog pages: '.esc_html($state['total_pages']??'unknown').'.</p>';
 if($state['catalog']){
 echo '<form method="post">';wp_nonce_field('tb_audio_mapping');echo '<input type="hidden" name="tb_mapping_action" value="save"><table class="widefat striped"><thead><tr><th>Course</th><th>Foundation</th><th>Professional</th><th>Elite</th></tr></thead><tbody>';
 foreach($state['catalog'] as $c){echo '<tr><td><a href="'.esc_url($c['url']).'" target="_blank" rel="noopener noreferrer">'.esc_html($c['title']).'</a> (#'.absint($c['id']).')</td>';
 foreach(array('foundation','professional','elite') as $key)echo '<td><input type="checkbox" aria-label="'.esc_attr($key.' '.$c['title']).'" name="courses['.esc_attr($key).'][]" value="'.absint($c['id']).'" '.checked(in_array($c['id'],$state['packages'][$key]??array(),true),true,false).'></td>';
 echo '</tr>';}
 echo '</tbody></table>';submit_button('Save package mappings');echo '</form>';
 }echo '</div>';
}
function tb_audio_mapped_courses($package){
 $s=tb_audio_mapping_state();$out=array();foreach($s['packages'][$package]??array() as $id)if(isset($s['catalog'][$id]))$out[]=$s['catalog'][$id];return $out;
}
add_action('add_meta_boxes_tb_audio_apply',function(){add_meta_box('tb_audio_mapped_courses','ELEARNZ mapped courses (V1.2)','tb_audio_mapped_courses_box','tb_audio_apply','normal','default');});
function tb_audio_mapped_courses_box($post){
 if(!current_user_can('manage_options'))return;$d=get_post_meta($post->ID,'_tb_audio_data',true);if(!is_array($d))return;
 echo '<p>Package catalog mapping preview only. No enrollment granted.</p>';
 foreach(tb_audio_mapped_courses($d['package']??'') as $c)echo '<p><a href="'.esc_url($c['url']).'" target="_blank" rel="noopener noreferrer">'.esc_html($c['title']).'</a> (#'.absint($c['id']).')</p>';
 echo '<p><a href="'.esc_url(admin_url('edit.php?post_type=tb_audio_apply&page=tb-audio-mapping')).'">Manage mappings</a></p>';
}

/* Connect V1.3: administrator-triggered synthetic package enrollment test. */
add_action('admin_menu',function(){add_submenu_page('edit.php?post_type=tb_audio_apply','ELEARNZ Enrollment Test','ELEARNZ Enrollment Test','manage_options','tb-audio-enrollment-test','tb_audio_enrollment_test_page');});
function tb_audio_enrollment_test_page(){
 if(!current_user_can('manage_options'))return;
 echo '<div class="wrap"><h1>ELEARNZ Enrollment Test V1.3</h1><p>Staging only. Adds mapped courses to the synthetic account; no real student or payment is involved. Repeated tests retain prior course assignments.</p>';
 $ref=get_option('tb_audio_synthetic_ref','');$uid=absint(get_option('tb_audio_synthetic_student_id',0));
 if(tb_audio_mapping_host()!=='staging.elearnz.com'||!defined('TB_AUDIO_ELEARNZ_USER')||!defined('TB_AUDIO_ELEARNZ_APP_PASSWORD')||!is_string($ref)||!preg_match('/^tb-test-[a-f0-9]{32}$/D',$ref)||!$uid){echo '<p>Complete the staging identity test and configure credentials first.</p></div>';return;}
 echo '<form method="post">';wp_nonce_field('tb_audio_enrollment_test');echo '<label>Package <select name="package">';
 foreach(array('foundation','professional','elite') as $key)echo '<option value="'.esc_attr($key).'">'.esc_html(ucfirst($key)).' ('.count(tb_audio_mapped_courses($key)).' mapped courses)</option>';
 echo '</select></label>';submit_button('Run synthetic enrollment test','primary','tb_enrollment_test');echo '</form>';
 if(isset($_POST['tb_enrollment_test'])){
 check_admin_referer('tb_audio_enrollment_test');$key=sanitize_key(wp_unslash($_POST['package']??''));
 if(!in_array($key,array('foundation','professional','elite'),true)){echo '<p>Invalid package.</p></div>';return;}
 $ids=array_values(array_map('intval',array_column(tb_audio_mapped_courses($key),'id')));
 if(!$ids||count($ids)>100){echo '<p>Map between 1 and 100 courses first.</p></div>';return;}
 $res=wp_safe_remote_post('https://staging.elearnz.com/wp-json/elearnz-connect/v1/test-enrollments',array('headers'=>array('Authorization'=>'Basic '.base64_encode(TB_AUDIO_ELEARNZ_USER.':'.TB_AUDIO_ELEARNZ_APP_PASSWORD),'Content-Type'=>'application/json'),'body'=>wp_json_encode(array('external_id'=>$ref,'course_ids'=>$ids)),'timeout'=>20,'redirection'=>0,'limit_response_size'=>262144));
 $d=is_wp_error($res)?null:json_decode(wp_remote_retrieve_body($res),true);
 if(is_wp_error($res)||wp_remote_retrieve_response_code($res)!==200||!is_array($d)||($d['test']??false)!==true||($d['external_id']??'')!==$ref||(int)($d['student_id']??0)!==$uid||!is_array($d['courses']??null)){echo '<p>Test not verified. Check permissions, identity and published courses.</p></div>';return;}
 $returned=array();foreach($d['courses'] as $c){if(!is_array($c)||!is_int($c['id']??null)||!is_string($c['url']??null)||wp_parse_url($c['url'],PHP_URL_SCHEME)!=='https'||wp_parse_url($c['url'],PHP_URL_HOST)!=='staging.elearnz.com')continue;$returned[$c['id']]=$c['url'];}
 if(count($returned)!==count($ids)||array_diff($ids,array_keys($returned))){echo '<p>Returned course assignments could not be verified.</p></div>';return;}
 update_option('tb_audio_last_enrollment_test',array('package'=>$key,'student_id'=>$uid,'courses'=>$returned,'verified_at'=>time()),false);
 echo '<p>Verified synthetic enrollment response. Course links:</p>';foreach($returned as $id=>$url)echo '<p><a href="'.esc_url($url).'" target="_blank" rel="noopener noreferrer">Course #'.absint($id).'</a></p>';
 }echo '</div>';
}
