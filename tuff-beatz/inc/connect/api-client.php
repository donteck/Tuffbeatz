<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
function fetch_catalog($page = 1) {
    if (!current_user_can('manage_options')) return new \WP_Error('tb_connect_forbidden', 'Access denied.');
    if (!is_int($page) || $page < 1 || $page > 10000) return new \WP_Error('tb_connect_page', 'Invalid catalog page.');
    $config = configuration();
    if (is_wp_error($config)) { audit_event('configuration_error'); return $config; }
    $url = add_query_arg('page', $page, $config['origin'] . '/wp-json/elearnz-connect/v1/courses');
    $response = wp_safe_remote_get($url, array(
        'headers' => array('Authorization' => 'Basic ' . base64_encode($config['user'] . ':' . $config['password']), 'Accept' => 'application/json'),
        'timeout' => 20, 'redirection' => 0, 'sslverify' => true, 'limit_response_size' => 1048576
    ));
    if (is_wp_error($response)) { audit_event('transport_error'); return new \WP_Error('tb_connect_transport', 'Catalog connection failed.'); }
    $status = wp_remote_retrieve_response_code($response);
    if ($status !== 200) { audit_event('http_error', $status); return new \WP_Error('tb_connect_http', 'Catalog request failed.'); }
    $data = json_decode(wp_remote_retrieve_body($response), true);
    if (!is_array($data) || ($data['version'] ?? '') !== '1.0' || (int) ($data['page'] ?? 0) !== $page || !is_array($data['courses'] ?? null)) {
        audit_event('invalid_response', $status); return new \WP_Error('tb_connect_response', 'Unexpected catalog response.');
    }
    $courses = array();
    foreach ($data['courses'] as $course) {
        if (!is_array($course) || !is_int($course['id'] ?? null) || $course['id'] < 1 || !is_string($course['title'] ?? null) || !is_string($course['url'] ?? null)) continue;
        $url = esc_url_raw($course['url'], array('https'));
        $parts = wp_parse_url($url);
        if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || ($parts['host'] ?? '') !== 'staging.elearnz.com' || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) continue;
        $courses[$course['id']] = array('id' => $course['id'], 'title' => sanitize_text_field($course['title']), 'url' => $url);
    }
    audit_event('success', $status);
    return array('page' => $page, 'total_pages' => absint($data['total_pages'] ?? 0), 'courses' => array_values($courses));
}
