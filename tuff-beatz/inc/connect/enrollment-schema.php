<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
// Schema definition only. No automatic migration or access grants.
function enrollment_schema() {
    global $wpdb;
    $p=$wpdb->prefix.'tb_connect_';
    $charset=$wpdb->get_charset_collate();
    return array(
        "CREATE TABLE {$p}enrollments (
id bigint unsigned NOT NULL AUTO_INCREMENT,
reference char(32) NOT NULL,
user_id bigint unsigned NOT NULL,
package varchar(20) NOT NULL,
status varchar(20) NOT NULL DEFAULT 'pending',
starts_at bigint unsigned NOT NULL,
expires_at bigint unsigned NOT NULL,
approved_by bigint unsigned DEFAULT NULL,
created_at bigint unsigned NOT NULL,
PRIMARY KEY  (id),
UNIQUE KEY reference (reference),
KEY student_status (user_id,status)
) ENGINE=InnoDB $charset;",
        "CREATE TABLE {$p}enrollment_courses (
enrollment_id bigint unsigned NOT NULL,
course_id bigint unsigned NOT NULL,
PRIMARY KEY  (enrollment_id,course_id)
) ENGINE=InnoDB $charset;",
        "CREATE TABLE {$p}enrollment_audit (
id bigint unsigned NOT NULL AUTO_INCREMENT,
enrollment_id bigint unsigned NOT NULL,
actor_id bigint unsigned NOT NULL,
event_type varchar(32) NOT NULL,
created_at bigint unsigned NOT NULL,
PRIMARY KEY  (id),
KEY enrollment_history (enrollment_id,id)
) ENGINE=InnoDB $charset;"
    );
}
function enrollment_schema_version() { return 1; }
