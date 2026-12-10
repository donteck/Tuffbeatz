<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
// Pure eligibility helper, not an authorization or issuance mechanism.
// Inputs must eventually originate from independently verified academic records.
function certificate_eligibility($record, $minimum_score = 80) {
    if (!is_array($record) || !is_int($minimum_score) || $minimum_score < 0 || $minimum_score > 100) return new \WP_Error('tb_certificate_policy','Invalid eligibility policy.');
    $total = $record['total_lessons'] ?? null;
    $done = $record['completed_lessons'] ?? null;
    $score = $record['assessment_score'] ?? null;
    if (!is_int($total) || $total < 1 || !is_int($done) || $done < 0 || $done > $total || !is_int($score) || $score < 0 || $score > 100) return new \WP_Error('tb_certificate_record','Invalid academic record.');
    return $done === $total && $score >= $minimum_score && ($record['practical_passed'] ?? null) === true && ($record['instructor_approved'] ?? null) === true;
}
function certificate_reference_candidate() {
    // Random candidate only. Future persistence must enforce a unique index.
    return 'TB-CERT-' . strtoupper(bin2hex(random_bytes(16)));
}
