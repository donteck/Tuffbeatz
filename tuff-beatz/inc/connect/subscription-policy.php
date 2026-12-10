<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
// Inputs must be canonical server-fetched Stripe objects and trusted persisted
// expectations, after SDK webhook verification. No access grants or writes.
function verify_test_subscription_invoice($invoice,$expected) {
    if (!is_array($invoice)||!is_array($expected)) return false;
    foreach (array('id','customer','subscription','account') as $key) {
        if (!is_string($expected[$key]??null)||$expected[$key]===''||($invoice[$key]??null)!==$expected[$key]) return false;
    }
    $amount=$expected['amount_cents']??null;
    return is_int($amount)&&$amount>0
        && ($invoice['livemode']??null)===false
        && ($invoice['status']??null)==='paid'
        && ($invoice['currency']??null)==='usd'
        && ($invoice['amount_paid']??null)===$amount
        && ($invoice['amount_due']??null)===$amount
        && ($invoice['amount_remaining']??null)===0;
}
