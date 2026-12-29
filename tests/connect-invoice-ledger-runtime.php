<?php
if (!defined('WP_CLI')||!WP_CLI||wp_get_environment_type()!=='local'||getenv('TB_DISPOSABLE_TEST_DB')!=='yes') exit(1);
require_once get_template_directory().'/inc/connect/test-invoice-ledger.php';
use function TuffBeatz\Connect\record_disposable_test_invoice;
$admin=get_user_by('login','connect_admin');
if (!$admin) WP_CLI::error('Missing fixture administrator');
$expected=array('id'=>'in_'.bin2hex(random_bytes(16)),'customer'=>'cus_fixture','subscription'=>'sub_fixture','account'=>'acct_fixture','amount_cents'=>9900);
$invoice=array_intersect_key($expected,array_flip(array('id','customer','subscription','account')))+array('livemode'=>false,'status'=>'paid','currency'=>'usd','amount_paid'=>9900,'amount_due'=>9900,'amount_remaining'=>0);
$key='tb_fixture_invoice_'.hash('sha256',$expected['account'].':'.$expected['id']);
try {
 wp_set_current_user(0);
 if (!is_wp_error(record_disposable_test_invoice($invoice,$expected))) throw new RuntimeException('Unauthorized write');
 wp_set_current_user($admin->ID);
 if (record_disposable_test_invoice($invoice,$expected)!=='recorded') throw new RuntimeException('Insert failed');
 if (record_disposable_test_invoice($invoice,$expected)!=='duplicate') throw new RuntimeException('Duplicate not detected');
 $bad=$invoice;$bad['livemode']=true;
 if (!is_wp_error(record_disposable_test_invoice($bad,$expected))) throw new RuntimeException('Live invoice accepted');
 $bad=$invoice;$bad['amount_paid']=1;
 if (!is_wp_error(record_disposable_test_invoice($bad,$expected))) throw new RuntimeException('Wrong amount accepted');
 $changed=$expected;$changed['amount_cents']=19900;
 $bad=$invoice;$bad['amount_paid']=19900;$bad['amount_due']=19900;
 if (!is_wp_error(record_disposable_test_invoice($bad,$changed))) throw new RuntimeException('Conflicting replay accepted');
 $stored=get_option($key);
 if (!is_array($stored)||$stored['amount_cents']!==9900||$stored['fixture']!==true) throw new RuntimeException('Original record changed');
} finally {delete_option($key);wp_set_current_user(0);}
WP_CLI::success('Seven synthetic invoice ledger checks passed.');
