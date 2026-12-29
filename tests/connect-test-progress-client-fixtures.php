<?php
define('ABSPATH',__DIR__);
class WP_Error { public function __construct($code,$message) {} }
function is_wp_error($v){return $v instanceof WP_Error;}
require __DIR__.'/../tuff-beatz/inc/connect/test-progress-client.php';
use function TuffBeatz\Connect\validate_test_progress_response;
$ref='tb-test-'.str_repeat('a',32);
$d=['version'=>'1.0','test'=>true,'external_id'=>$ref,'courses'=>[['course_id'=>7,'total_lessons'=>3,'completed_lessons'=>2]]];
$r=validate_test_progress_response($d,$ref,7);
if (is_wp_error($r)||$r['percent']!==66) exit(1);
foreach ([['test'=>false],['external_id'=>'other'],['version'=>'2.0'],['courses'=>[]],['courses'=>[['course_id'=>8,'total_lessons'=>3,'completed_lessons'=>2]]],['courses'=>[['course_id'=>7,'total_lessons'=>3,'completed_lessons'=>4]]],['courses'=>array_merge($d['courses'],$d['courses'])]] as $change) {
    if (!is_wp_error(validate_test_progress_response(array_replace($d,$change),$ref,7))) exit(1);
}
echo "8 test progress client fixtures passed\n";
