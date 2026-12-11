<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/tuition-engine.php';
// Planning only: no Stripe API calls or subscription creation.
function test_billing_schedule($package,$months) {
    $q=tuition_quote($package,$months);
    if (is_wp_error($q)) return $q;
    return $q+array('test'=>true,'interval'=>'month','interval_count'=>$months,'iterations'=>$q['installment_count'],'end_behavior'=>'cancel');
}
// Call only AFTER a maintained Stripe SDK verifies the raw signed payload.
// Expected account must come from trusted endpoint/account configuration.
// This is not signature verification or durable event deduplication.
function test_invoice_event_envelope($event,$account) {
    if (!is_array($event)||!is_string($account)||preg_match('/^acct_[A-Za-z0-9]+$/D',$account)!==1) return null;
    if (($event['livemode']??null)!==false||($event['type']??null)!=='invoice.paid'||($event['account']??null)!==$account||($event['object']??null)!=='event') return null;
    $id=$event['id']??null;
    $invoice=$event['data']['object']??null;
    if (!is_string($id)||preg_match('/^evt_[A-Za-z0-9]+$/D',$id)!==1||!is_array($invoice)||($invoice['object']??null)!=='invoice'||($invoice['livemode']??null)!==false) return null;
    $iid=$invoice['id']??null;
    if (!is_string($iid)||preg_match('/^in_[A-Za-z0-9]+$/D',$iid)!==1) return null;
    return array('event_id'=>$id,'invoice_id'=>$iid,'account'=>$account);
}
