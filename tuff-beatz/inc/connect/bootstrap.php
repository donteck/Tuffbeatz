<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
require_once __DIR__ . '/configuration.php';
require_once __DIR__ . '/audit-logger.php';
require_once __DIR__ . '/api-client.php';
// Foundation only: no automatic network requests, enrollment or payment hooks.

require_once __DIR__ . '/student-dashboard.php';

require_once __DIR__ . '/academy-admin.php';
