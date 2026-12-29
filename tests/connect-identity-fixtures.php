<?php
define('ABSPATH',__DIR__);
function get_user_by($field,$id){return $id===7?(object)['roles'=>['subscriber']]:($id===8?(object)['roles'=>['administrator']]:false);}
function is_super_admin($id){return false;}
function user_can($user,$cap){return false;}
require __DIR__.'/../tuff-beatz/inc/connect/oidc-identity.php';
$i='https://identity.example.invalid';$c=['iss'=>$i,'sub'=>'student-1'];$m=['issuer'=>$i,'subject'=>'student-1','approved'=>true,'status'=>'active','user_id'=>7];
function identity_check($ok){if(!$ok)exit(1);}
identity_check(\TuffBeatz\Connect\oidc_mapped_student($c,$m,$i)===7);
foreach(['issuer'=>'https://other.example.invalid','subject'=>'other','approved'=>false,'status'=>'revoked','user_id'=>8] as $k=>$v) identity_check(\TuffBeatz\Connect\oidc_mapped_student($c,array_replace($m,[$k=>$v]),$i)===null);
identity_check(\TuffBeatz\Connect\oidc_mapped_student(['iss'=>$i,'email'=>'student@example.invalid'],$m,$i)===null);
echo "Seven identity fixtures passed\n";
