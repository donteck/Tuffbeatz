<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
// Pure calculation; does not charge, create a subscription or grant access.
function tuition_quote($package, $months) {
    $rates = array('foundation'=>99,'professional'=>299,'elite'=>499);
    $discounts = array(1=>0,3=>5,6=>10,12=>15);
    if (!is_string($package) || !is_int($months) || !isset($rates[$package],$discounts[$months])) return new \WP_Error('tb_tuition_input','Invalid tuition package or term.');
    $amount = $rates[$package]*$months*(100-$discounts[$months]);
    $count = intdiv(12,$months);
    return array('currency'=>'usd','package'=>$package,'months'=>$months,'discount_percent'=>$discounts[$months],'installment_cents'=>$amount,'installment_count'=>$count,'annual_cents'=>$amount*$count);
}
