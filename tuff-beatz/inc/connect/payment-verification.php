<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
// Pure comparison only. Session must be retrieved server-side from Stripe using
// a trusted test account; expected values must come from persisted local records.
// This does not authenticate webhooks, write a ledger or authorize enrollment.
function verify_test_checkout($session,$expected) {
    if (!is_array($session)||!is_array($expected)) return false;
    foreach (array('session_id','customer_id','application_id') as $key)
        if (!isset($expected[$key])||!is_string($expected[$key])||$expected[$key]==='') return false;
    if (!isset($expected['amount_cents'])||!is_int($expected['amount_cents'])||$expected['amount_cents']<1) return false;
    return ($session['id']??null)===$expected['session_id']
        && ($session['customer']??null)===$expected['customer_id']
        && ($session['livemode']??null)===false
        && ($session['mode']??null)==='payment'
        && ($session['status']??null)==='complete'
        && ($session['payment_status']??null)==='paid'
        && ($session['currency']??null)==='usd'
        && ($session['amount_total']??null)===$expected['amount_cents']
        && is_array($session['metadata']??null)
        && ($session['metadata']['application_id']??null)===$expected['application_id'];
}
