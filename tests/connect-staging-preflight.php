<?php
// Run via WP-CLI on the dedicated staging installation only.
if (!defined('WP_CLI') || !WP_CLI || !defined('ABSPATH')) exit(1);
$expected='https://staging.tuffbeatz.com';
$checks=[
    'staging environment'=>wp_get_environment_type()==='staging',
    'exact home URL'=>untrailingslashit(home_url())===$expected,
    'exact site URL'=>untrailingslashit(site_url())===$expected,
    'active theme'=>get_template()==='tuff-beatz',
    'search indexing disabled'=>(string)get_option('blog_public')==='0',
    'Connect loaded'=>function_exists('TuffBeatz\\Connect\\configuration'),
    'live Stripe secret absent'=>!defined('TB_AUDIO_STRIPE_SECRET')||(is_string(TB_AUDIO_STRIPE_SECRET)&&strpos(TB_AUDIO_STRIPE_SECRET,'sk_test_')===0),
];
$failed=false;
foreach($checks as $label=>$ok){WP_CLI::line(($ok?'PASS ':'FAIL ').$label);if(!$ok)$failed=true;}
if($failed) WP_CLI::error('Staging preflight failed.');
WP_CLI::success('Local configuration checks passed. External isolation, mail, TLS and backup checks remain mandatory.');
