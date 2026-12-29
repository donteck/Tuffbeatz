<?php
define('ABSPATH',__DIR__);
require __DIR__.'/../tuff-beatz/inc/connect/certificate-render-data.php';
function render_check($ok){if(!$ok)exit(1);}
$r=['verified_issuance'=>true,'test'=>false,'status'=>'active','package'=>'professional','student_name'=>'Example Student','issued_on'=>'2026-12-11','reference'=>'TB-CERT-'.str_repeat('A',32),'public_consent'=>true];
$d=\TuffBeatz\Connect\certificate_render_data($r);
render_check(is_array($d)&&$d['student_name']==='Example Student'&&$d['verification_url']!==null);
render_check(\TuffBeatz\Connect\certificate_render_data(array_replace($r,['public_consent'=>false]))['verification_url']===null);
foreach(['test'=>true,'verified_issuance'=>false,'status'=>'revoked','issued_on'=>'2026-02-30','reference'=>'invalid','student_name'=>'','package'=>'unknown'] as $k=>$v) render_check(\TuffBeatz\Connect\certificate_render_data(array_replace($r,[$k=>$v]))===null);
echo "Nine certificate render fixtures passed\n";
