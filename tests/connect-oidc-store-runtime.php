<?php
if (!defined('WP_CLI')||!WP_CLI) exit(1);
require_once get_template_directory().'/inc/connect/oidc-transaction-store.php';
use function TuffBeatz\Connect\oidc_store_create;
use function TuffBeatz\Connect\oidc_store_consume;
use function TuffBeatz\Connect\oidc_store_key;
$binding=hash('sha256',random_bytes(32));
$now=time();
$record=oidc_store_create($binding,$now);
if (!$record) WP_CLI::error('Transaction creation failed');
try {
    if (oidc_store_consume($record['state'],str_repeat('0',64),$now)!==null) throw new RuntimeException('Wrong browser accepted');
    if (oidc_store_consume($record['state'],$binding,$now+300)!==null) throw new RuntimeException('Expired transaction accepted');
    if (oidc_store_consume($record['state'],$binding,$now)!==$record) throw new RuntimeException('Valid transaction rejected');
    if (oidc_store_consume($record['state'],$binding,$now)!==null) throw new RuntimeException('Replay accepted');
} finally {delete_option(oidc_store_key($record['state']));}
WP_CLI::success('Four OIDC transaction consumption checks passed.');
