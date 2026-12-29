<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/oidc-primitives.php';
// Caller must load trusted server-side transaction and atomically consume it
// before token exchange. Browser binding must originate in a secure session.
function oidc_transaction_valid($record,$state,$browser_binding,$now) {
    if (!is_array($record)||!is_int($now)||$now<0) return false;
    $created=$record['created_at']??null;
    if (!is_int($created)||$created<0||$created>$now||$now-$created>=300||($record['consumed']??null)!==false) return false;
    $binding=$record['browser_binding']??null;
    if (!is_string($binding)||!is_string($browser_binding)||preg_match('/^[a-f0-9]{64}$/D',$binding)!==1||!hash_equals($binding,$browser_binding)) return false;
    if (!oidc_state_matches($record['state']??null,$state)) return false;
    foreach (array('nonce','code_verifier') as $key) {
        if (!is_string($record[$key]??null)||preg_match('/^[A-Za-z0-9_-]{43}$/D',$record[$key])!==1) return false;
    }
    return ($record['code_challenge_method']??null)==='S256'
        && ($record['code_challenge']??null)===oidc_base64url(hash('sha256',$record['code_verifier'],true));
}
