<?php
define('ABSPATH', __DIR__);
class WP_Error { public function __construct($code,$message) {} }
require __DIR__.'/../tuff-beatz/inc/connect/tuition-engine.php';
require __DIR__.'/../tuff-beatz/inc/connect/progress-sync.php';
require __DIR__.'/../tuff-beatz/inc/connect/certificate-engine.php';
function check($condition,$label) { if (!$condition) { fwrite(STDERR,"FAIL: ".$label.PHP_EOL); exit(1); } echo "PASS: ".$label.PHP_EOL; }
$expected=['foundation'=>[9900,28215,53460,100980],'professional'=>[29900,85215,161460,304980],'elite'=>[49900,142215,269460,508980]];
foreach ($expected as $package=>$amounts) foreach ([1,3,6,12] as $i=>$term) {
 $q=\TuffBeatz\Connect\tuition_quote($package,$term);
 check(is_array($q)&&$q['installment_cents']===$amounts[$i]&&$q['annual_cents']===$amounts[$i]*intdiv(12,$term)&&$q['installment_count']===intdiv(12,$term),$package.' '.$term);
}
check(\TuffBeatz\Connect\tuition_quote('invalid',1) instanceof WP_Error,'invalid package');
check(\TuffBeatz\Connect\tuition_quote('elite',0) instanceof WP_Error,'invalid term');
$row=['course_id'=>1,'total_lessons'=>10,'completed_lessons'=>7];
$p=\TuffBeatz\Connect\validate_progress_snapshot(['version'=>'1.0','courses'=>[$row]]);
check(is_array($p)&&$p[0]['percent']===70,'progress percentage');
check(\TuffBeatz\Connect\validate_progress_snapshot(['version'=>'1.0','courses'=>[$row,$row]]) instanceof WP_Error,'duplicate course');
$row['completed_lessons']=11;
check(\TuffBeatz\Connect\validate_progress_snapshot(['version'=>'1.0','courses'=>[$row]]) instanceof WP_Error,'impossible progress');
$r=['total_lessons'=>10,'completed_lessons'=>10,'assessment_score'=>80,'practical_passed'=>true,'instructor_approved'=>true];
check(\TuffBeatz\Connect\certificate_eligibility($r)===true,'eligible certificate');
$r['instructor_approved']=false;
check(\TuffBeatz\Connect\certificate_eligibility($r)===false,'missing approval');
$r['total_lessons']=0;
check(\TuffBeatz\Connect\certificate_eligibility($r) instanceof WP_Error,'empty curriculum');
check((bool)preg_match('/^TB-CERT-[A-F0-9]{32}$/D',\TuffBeatz\Connect\certificate_reference_candidate()),'reference format');
