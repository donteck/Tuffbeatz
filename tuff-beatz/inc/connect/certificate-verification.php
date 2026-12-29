<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
// Pure helpers; no issuance, database lookup, public route or PDF rendering.
function certificate_verification_url($reference) {
    if (!is_string($reference)||preg_match('/^TB-CERT-[A-F0-9]{32}$/D',$reference)!==1) return null;
    return 'https://tuffbeatz.com/verify-certificate/?ref='.rawurlencode($reference);
}
function certificate_public_record($record) {
    if (!is_array($record)||($record['verified_issuance']??null)!==true||($record['public_consent']??null)!==true||($record['test']??null)!==false) return null;
    $ref=$record['reference']??null;
    if (certificate_verification_url($ref)===null) return null;
    $status=$record['status']??null;
    if (!in_array($status,array('active','revoked','replaced'),true)) return null;
    $out=array('reference'=>$ref,'status'=>$status);
    if ($status!=='active') return $out;
    $package=$record['package']??null;
    if (!in_array($package,array('foundation','professional','elite'),true)) return null;
    $out['package']=$package;
    return $out;
}
