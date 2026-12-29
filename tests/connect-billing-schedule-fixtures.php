<?php
define('ABSPATH',__DIR__);
class WP_Error {public function __construct($code,$message){}}
function is_wp_error($v){return $v instanceof WP_Error;}
require __DIR__.'/../tuff-beatz/inc/connect/billing-schedule.php';
use function TuffBeatz\Connect\test_billing_schedule;
use function TuffBeatz\Connect\test_invoice_event_envelope;
foreach (['foundation'=>99,'professional'=>299,'elite'=>499] as $p=>$rate) {
    foreach ([1=>0,3=>5,6=>10,12=>15] as $m=>$discount) {
        $r=test_billing_schedule($p,$m);
        if (is_wp_error($r)||$r['iterations']*$r['interval_count']!==12||$r['annual_cents']!==$rate*12*(100-$discount)||$r['end_behavior']!=='cancel'||$r['test']!==true) exit(1);
    }
}
if (!is_wp_error(test_billing_schedule('elite',2))) exit(1);
$e=['id'=>'evt_123','object'=>'event','type'=>'invoice.paid','livemode'=>false,'account'=>'acct_123','data'=>['object'=>['id'=>'in_123','object'=>'invoice','livemode'=>false]]];
if (test_invoice_event_envelope($e,'acct_123')!==['event_id'=>'evt_123','invoice_id'=>'in_123','account'=>'acct_123']) exit(1);
foreach (['livemode'=>true,'type'=>'invoice.payment_failed','account'=>'acct_456','id'=>'bad','object'=>'other','data'=>[]] as $k=>$v) {
    if (test_invoice_event_envelope(array_replace($e,[$k=>$v]),'acct_123')!==null) exit(1);
}
echo "20 billing schedule and event fixtures passed\n";
