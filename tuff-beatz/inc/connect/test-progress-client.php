<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/progress-sync.php';
function validate_test_progress_response($data,$ref,$course_id) {
    if (!is_array($data)||($data['test']??null)!==true||($data['external_id']??null)!==$ref) return new \WP_Error('tb_progress_identity','Unexpected test identity.');
    $rows=validate_progress_snapshot($data);
    if (is_wp_error($rows)||count($rows)!==1||$rows[0]['course_id']!==$course_id) return new \WP_Error('tb_progress_course','Unexpected test course.');
    return $rows[0];
}
// Explicit administrator invocation only; no cron, persistence or student route.
function fetch_test_progress($ref,$course_id) {
    if (!current_user_can('manage_options')||wp_get_environment_type()!=='staging'||untrailingslashit(home_url())!=='https://staging.tuffbeatz.com'||!defined('TB_CONNECT_TEST_PROGRESS_ENABLED')||TB_CONNECT_TEST_PROGRESS_ENABLED!==true) return new \WP_Error('tb_progress_forbidden','Staging test access required.');
    if (!is_string($ref)||preg_match('/^tb-test-[a-f0-9]{32}$/D',$ref)!==1||!is_int($course_id)||$course_id<1) return new \WP_Error('tb_progress_input','Invalid synthetic identity or course.');
    $user=defined('TB_CONNECT_PROGRESS_USER')?TB_CONNECT_PROGRESS_USER:'';
    $password=defined('TB_CONNECT_PROGRESS_APP_PASSWORD')?TB_CONNECT_PROGRESS_APP_PASSWORD:'';
    if (!is_string($user)||!is_string($password)||trim($user)===''||trim($password)===''||strpos($user,':')!==false||preg_match('/[\r\n]/',$user.$password)) return new \WP_Error('tb_progress_credentials','Dedicated test credentials required.');
    $response=wp_safe_remote_post('https://staging.elearnz.com/wp-json/elearnz-connect/v1/test-progress',array(
        'headers'=>array('Authorization'=>'Basic '.base64_encode($user.':'.$password),'Content-Type'=>'application/json','Accept'=>'application/json'),
        'body'=>wp_json_encode(array('external_id'=>$ref,'course_id'=>$course_id)),
        'timeout'=>15,'redirection'=>0,'sslverify'=>true,'limit_response_size'=>65536
    ));
    if (is_wp_error($response)||wp_remote_retrieve_response_code($response)!==200) return new \WP_Error('tb_progress_unavailable','Test progress unavailable.');
    return validate_test_progress_response(json_decode(wp_remote_retrieve_body($response),true),$ref,$course_id);
}
