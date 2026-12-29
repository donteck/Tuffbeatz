<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
function audit_event($outcome, $status = 0) {
    if (!in_array($outcome, array('configuration_error', 'transport_error', 'http_error', 'invalid_response', 'success'), true)) return;
    // No URLs, credentials, response bodies or student identifiers are logged.
    if (defined('TB_CONNECT_AUDIT_LOG') && TB_CONNECT_AUDIT_LOG === true) {
        error_log('[TUFF BEATZ Connect] catalog ' . $outcome . ' HTTP ' . (int) $status);
    }
}
