<?php
if (!defined('WP_CLI')||WP_CLI!==true||!defined('ABSPATH')) exit(1);
require_once get_template_directory().'/inc/connect/enrollment-migration.php';
$result=\TuffBeatz\Connect\install_disposable_enrollment_schema();
if (is_wp_error($result)) WP_CLI::error($result->get_error_message());
WP_CLI::success('Three enrollment tables created in disposable local database. No access granted. Discard database after rehearsal.');
