<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
function configuration() {
    $url = defined('TB_AUDIO_ELEARNZ_URL') ? TB_AUDIO_ELEARNZ_URL : 'https://staging.elearnz.com/';
    $parts = is_string($url) ? wp_parse_url($url) : false;
    if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || ($parts['host'] ?? '') !== 'staging.elearnz.com' || isset($parts['user'], $parts['pass']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['port']) || isset($parts['query']) || isset($parts['fragment']) || !in_array($parts['path'] ?? '', array('', '/'), true)) {
        return new \WP_Error('tb_connect_environment', 'Only the approved staging origin is enabled.');
    }
    $user = defined('TB_AUDIO_ELEARNZ_USER') ? TB_AUDIO_ELEARNZ_USER : '';
    $password = defined('TB_AUDIO_ELEARNZ_APP_PASSWORD') ? TB_AUDIO_ELEARNZ_APP_PASSWORD : '';
    if (!is_string($user) || !is_string($password) || trim($user) === '' || trim($password) === '' || strpos($user, ':') !== false || preg_match('/[\r\n]/', $user . $password)) {
        return new \WP_Error('tb_connect_credentials', 'Staging credentials are not configured.');
    }
    return array('origin' => 'https://staging.elearnz.com', 'user' => $user, 'password' => $password);
}
