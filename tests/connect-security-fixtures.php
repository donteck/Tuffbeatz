<?php
define('ABSPATH',__DIR__);
foreach (['enrollment-policy','certificate-verification','oidc-primitives'] as $file) require __DIR__.'/../tuff-beatz/inc/connect/'.$file.'.php';
function check_security($ok){if(!$ok){fwrite(STDERR,"Security fixture failed\n");exit(1);}}
$r=['identity_verified'=>true,'entitlement_verified'=>true,'administrator_approved'=>true,'environment'=>'production','status'=>'active','test'=>false,'package'=>'elite','starts_at'=>100,'expires_at'=>200,'course_ids'=>[7]];
check_security(\TuffBeatz\Connect\enrollment_policy($r,7,100));
check_security(!\TuffBeatz\Connect\enrollment_policy($r,7,200));
check_security(!\TuffBeatz\Connect\enrollment_policy($r,8,150));
foreach(['identity_verified'=>false,'entitlement_verified'=>false,'administrator_approved'=>false,'test'=>true,'status'=>'revoked','environment'=>'staging'] as $k=>$v) check_security(!\TuffBeatz\Connect\enrollment_policy(array_replace($r,[$k=>$v]),7,150));
$c=['reference'=>'TB-CERT-'.str_repeat('A',32),'verified_issuance'=>true,'public_consent'=>true,'test'=>false,'status'=>'active','package'=>'elite','name'=>'Private'];
check_security(\TuffBeatz\Connect\certificate_public_record($c)===['reference'=>$c['reference'],'status'=>'active','package'=>'elite']);
check_security(\TuffBeatz\Connect\certificate_public_record(array_replace($c,['public_consent'=>false]))===null);
check_security(\TuffBeatz\Connect\certificate_public_record(array_replace($c,['status'=>'revoked']))===['reference'=>$c['reference'],'status'=>'revoked']);
check_security(\TuffBeatz\Connect\certificate_verification_url('invalid')===null);
$t=\TuffBeatz\Connect\oidc_transaction_candidate();
check_security(\TuffBeatz\Connect\oidc_state_matches($t['state'],$t['state']));
check_security(!\TuffBeatz\Connect\oidc_state_matches($t['state'],'wrong'));
check_security($t['code_challenge']===rtrim(strtr(base64_encode(hash('sha256',$t['code_verifier'],true)),'+/','-_'),'='));
echo "16 security fixtures passed\n";
