<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
// Primitives only: not an OIDC client, session store or token validator.
function oidc_base64url($bytes) {
    return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
}
function oidc_transaction_candidate() {
    $verifier = oidc_base64url(random_bytes(32));
    return array(
        'state'=>oidc_base64url(random_bytes(32)),
        'nonce'=>oidc_base64url(random_bytes(32)),
        'code_verifier'=>$verifier,
        'code_challenge'=>oidc_base64url(hash('sha256',$verifier,true)),
        'code_challenge_method'=>'S256'
    );
}
function oidc_state_matches($expected,$received) {
    return is_string($expected) && is_string($received)
        && preg_match('/^[A-Za-z0-9_-]{43}$/D',$expected) === 1
        && hash_equals($expected,$received);
}
