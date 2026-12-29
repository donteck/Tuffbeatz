<?php
define('ABSPATH',__DIR__);
require __DIR__.'/../tuff-beatz/inc/connect/payment-verification.php';
$e=['session_id'=>'cs_test_fixture','customer_id'=>'cus_fixture','application_id'=>'42','amount_cents'=>29900];
$s=['id'=>'cs_test_fixture','customer'=>'cus_fixture','livemode'=>false,'mode'=>'payment','status'=>'complete','payment_status'=>'paid','currency'=>'usd','amount_total'=>29900,'metadata'=>['application_id'=>'42']];
function verify_fixture($ok){if(!$ok){fwrite(STDERR,"Payment fixture failed\n");exit(1);}}
verify_fixture(\TuffBeatz\Connect\verify_test_checkout($s,$e));
foreach(['id'=>'wrong','customer'=>'wrong','livemode'=>true,'mode'=>'subscription','status'=>'open','payment_status'=>'unpaid','currency'=>'eur','amount_total'=>1,'metadata'=>['application_id'=>'43']] as $k=>$v){
 $bad=$s;$bad[$k]=$v;verify_fixture(!\TuffBeatz\Connect\verify_test_checkout($bad,$e));
}
echo "Ten payment fixtures passed\n";
