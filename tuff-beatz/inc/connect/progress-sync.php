<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
// Pure validation only. No remote calls or persistence until the LMS contract is verified.
function validate_progress_snapshot($data) {
    if (!is_array($data) || ($data['version'] ?? null) !== '1.0' || !is_array($data['courses'] ?? null) || count($data['courses']) > 1000) return new \WP_Error('tb_progress_schema','Invalid progress snapshot.');
    $out = array();
    foreach ($data['courses'] as $row) {
        if (!is_array($row)) return new \WP_Error('tb_progress_row','Invalid course record.');
        $id = $row['course_id'] ?? null;
        $total = $row['total_lessons'] ?? null;
        $done = $row['completed_lessons'] ?? null;
        if (!is_int($id) || $id < 1 || isset($out[$id]) || !is_int($total) || $total < 0 || $total > 1000000 || !is_int($done) || $done < 0 || $done > $total) return new \WP_Error('tb_progress_counts','Invalid course counts.');
        $out[$id] = array('course_id'=>$id,'total_lessons'=>$total,'completed_lessons'=>$done,'percent'=>$total ? (int)floor(100*$done/$total) : null);
    }
    return array_values($out);
}
