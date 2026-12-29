<?php
define('ABSPATH',__DIR__);
class WP_Error { public function __construct($code,$message) {} }
require __DIR__.'/../tuff-beatz/inc/connect/progress-sync.php';
foreach ([[0,0,null],[3,1,33],[3,3,100],[3,0,0]] as $case) {
 $r=\TuffBeatz\Connect\validate_progress_snapshot(['version'=>'1.0','courses'=>[['course_id'=>1,'total_lessons'=>$case[0],'completed_lessons'=>$case[1]]]]);
 if (!is_array($r)||!array_key_exists('percent',$r[0])||$r[0]['percent']!==$case[2]) { fwrite(STDERR,"Progress fixture failed\n"); exit(1); }
}
echo "Four progress boundary fixtures passed\n";
