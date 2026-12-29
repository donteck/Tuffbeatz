<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
// Pure policy helper only. Inputs must originate from independently verified server records.
// Never use request parameters or synthetic enrollment results as evidence.
function enrollment_policy($record,$course_id,$now) {
    if (!is_array($record) || !is_int($course_id) || $course_id<1 || !is_int($now) || $now<1) return false;
    foreach (array('identity_verified','entitlement_verified','administrator_approved') as $key)
        if (($record[$key]??null)!==true) return false;
    if (($record['environment']??null)!=='production' || ($record['status']??null)!=='active' || ($record['test']??null)!==false) return false;
    if (!in_array($record['package']??null,array('foundation','professional','elite'),true)) return false;
    $start=$record['starts_at']??null; $end=$record['expires_at']??null;
    if (!is_int($start)||!is_int($end)||$start<1||$end<=$start||$now<$start||$now>=$end) return false;
    $ids=$record['course_ids']??null;
    if (!is_array($ids)||!count($ids)||count($ids)>1000) return false;
    foreach ($ids as $id) if (!is_int($id)||$id<1) return false;
    return in_array($course_id,$ids,true);
}
