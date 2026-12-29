<?php
if (!defined('WP_CLI')||!WP_CLI||wp_get_environment_type()!=='local'||getenv('TB_DISPOSABLE_TEST_DB')!=='yes') exit(1);
require_once '/usr/share/php/tcpdf/tcpdf.php';
require_once get_template_directory().'/inc/connect/certificate-pdf.php';
use function TuffBeatz\Connect\certificate_pdf_bytes;
$record=array('verified_issuance'=>true,'test'=>false,'status'=>'active','package'=>'elite','student_name'=>'Synthetic Fixture — Not a Credential','issued_on'=>'2026-12-11','reference'=>'TB-CERT-'.strtoupper(bin2hex(random_bytes(16))),'public_consent'=>true);
$dir=getenv('RUNNER_TEMP');
if (!$dir||!is_dir($dir)) WP_CLI::error('Missing disposable output directory');
foreach (array(true,false) as $consent) {
 $record['public_consent']=$consent;
 $pdf=certificate_pdf_bytes($record);
 if (!is_string($pdf)||substr($pdf,0,5)!=='%PDF-'||strlen($pdf)<1000) WP_CLI::error('PDF rendering failed');
 $file=$dir.'/connect-certificate-'.($consent?'public':'private').'.pdf';
 if (file_put_contents($file,$pdf)!==strlen($pdf)) WP_CLI::error('PDF write failed');
}
$record['status']='revoked';
if (!is_wp_error(certificate_pdf_bytes($record))) WP_CLI::error('Revoked credential rendered');
WP_CLI::success('Two PDF rendering checks and revoked credential rejection passed.');
