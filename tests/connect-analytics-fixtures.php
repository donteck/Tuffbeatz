<?php
define('ABSPATH',__DIR__);
class WP_Error {public function __construct($code,$message){}}
function is_wp_error($v){return $v instanceof WP_Error;}
$allowed=true;
function current_user_can($cap){return $GLOBALS['allowed']&&$cap==='manage_options';}
class FakeDB {
    public $posts='wp_posts',$last_error='',$ids=[1,2,3,4,5],$calls=0;
    function prepare($sql,...$args){if ($args!==['tb_audio_apply','private',5001]) throw new Exception('Unexpected query arguments');return $sql;}
    function get_col($sql){$this->calls++;return $this->ids;}
}
$wpdb=new FakeDB;
function get_post_meta($id,$key,$single){if ($key!=='_tb_audio_data'||$single!==true) throw new Exception('Unexpected metadata');return [1=>['package'=>'foundation'],2=>['package'=>'professional'],3=>['package'=>'elite'],4=>['package'=>'unknown'],5=>null][$id]??null;}
require __DIR__.'/../tuff-beatz/inc/connect/application-analytics.php';
use function TuffBeatz\Connect\application_package_metrics;
if (application_package_metrics()!==['foundation'=>1,'professional'=>1,'elite'=>1,'unclassified'=>2]) exit(1);
$allowed=false;$calls=$wpdb->calls;
if (!is_wp_error(application_package_metrics())||$wpdb->calls!==$calls) exit(1);
$allowed=true;$wpdb->ids=[];
if (application_package_metrics()!==['foundation'=>0,'professional'=>0,'elite'=>0,'unclassified'=>0]) exit(1);
$wpdb->ids=range(1,5001);
if (!is_wp_error(application_package_metrics())) exit(1);
$wpdb->ids=[];$wpdb->last_error='database error';
if (!is_wp_error(application_package_metrics())) exit(1);
$wpdb->last_error='';$wpdb->ids=null;
if (!is_wp_error(application_package_metrics())) exit(1);
echo "6 application analytics fixtures passed\n";
