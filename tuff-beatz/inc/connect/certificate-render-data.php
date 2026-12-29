<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/certificate-verification.php';
// Trusted issuance record only; caller must authorize owner/admin download.
// No PDF rendering, signing, issuance or public lookup.
function certificate_render_data($record) {
    if (!is_array($record)||($record['verified_issuance']??null)!==true||($record['test']??null)!==false||($record['status']??null)!=='active') return null;
    $titles=array('foundation'=>'Certificate in Music Production & Audio Engineering Fundamentals','professional'=>'Professional Certificate in Music Production & Audio Engineering','elite'=>'Advanced Professional Certificate in Music Production & Audio Engineering');
    $package=$record['package']??null;
    if (!is_string($package)||!isset($titles[$package])) return null;
    $name=$record['student_name']??null;
    $date=$record['issued_on']??null;
    $ref=$record['reference']??null;
    $url=certificate_verification_url($ref);
    if (!is_string($name)||trim($name)===''||strlen($name)>240||preg_match('//u',$name)!==1||preg_match('/[\x00-\x1f\x7f]/',$name)||!is_string($date)||preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$date,$m)!==1||!checkdate((int)$m[2],(int)$m[3],(int)$m[1])||$url===null) return null;
    return array('student_name'=>trim($name),'title'=>$titles[$package],'issued_on'=>$date,'reference'=>$ref,'verification_url'=>($record['public_consent']??null)===true?$url:null,'issuer'=>'TUFF BEATZ','instructor'=>'Emmanuel Tuffet');
}
