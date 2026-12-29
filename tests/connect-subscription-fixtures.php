<?php
define('ABSPATH',__DIR__);
require __DIR__.'/../tuff-beatz/inc/connect/subscription-policy.php';
use function TuffBeatz\Connect\verify_test_subscription_invoice;
$expected=['id'=>'in_test','customer'=>'cus_test','subscription'=>'sub_test','account'=>'acct_test','amount_cents'=>29900];
$invoice=['id'=>'in_test','customer'=>'cus_test','subscription'=>'sub_test','account'=>'acct_test','livemode'=>false,'status'=>'paid','currency'=>'usd','amount_paid'=>29900,'amount_due'=>29900,'amount_remaining'=>0];
if (!verify_test_subscription_invoice($invoice,$expected)) exit(1);
foreach (['id'=>'in_other','customer'=>'cus_other','subscription'=>'sub_other','account'=>'acct_other','livemode'=>true,'status'=>'open','currency'=>'eur','amount_paid'=>29899,'amount_due'=>30000,'amount_remaining'=>1] as $k=>$v) {
    if (verify_test_subscription_invoice(array_replace($invoice,[$k=>$v]),$expected)) {fwrite(STDERR,"Unexpected acceptance: $k\n");exit(1);}
}
if (verify_test_subscription_invoice($invoice,array_replace($expected,['amount_cents'=>'29900']))) exit(1);
echo "12 subscription fixtures passed\n";
