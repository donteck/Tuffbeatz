<?php
define('ABSPATH',__DIR__);
require __DIR__.'/../tuff-beatz/inc/connect/oidc-transaction-policy.php';
use function TuffBeatz\Connect\oidc_transaction_candidate;
use function TuffBeatz\Connect\oidc_transaction_valid;
$r=oidc_transaction_candidate()+['created_at'=>1000,'consumed'=>false,'browser_binding'=>str_repeat('a',64)];
$s=$r['state'];$b=$r['browser_binding'];
if (!oidc_transaction_valid($r,$s,$b,1299)) exit(1);
if (oidc_transaction_valid($r,$s,$b,1300)||oidc_transaction_valid($r,$s,$b,999)||oidc_transaction_valid($r,$s,str_repeat('b',64),1100)||oidc_transaction_valid($r,str_repeat('x',43),$b,1100)) exit(1);
foreach (['consumed'=>true,'nonce'=>'','code_verifier'=>'bad','code_challenge'=>'bad','code_challenge_method'=>'plain'] as $k=>$v) {
    if (oidc_transaction_valid(array_replace($r,[$k=>$v]),$s,$b,1100)) exit(1);
}
echo "10 OIDC transaction fixtures passed\n";
