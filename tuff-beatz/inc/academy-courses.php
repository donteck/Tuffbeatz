<?php
if (!defined('ABSPATH')) exit;
add_action('init', function(){
 register_post_type('tb_academy_course', array('label'=>'Academy Courses','public'=>false,'show_ui'=>true,'show_in_rest'=>false,'menu_icon'=>'dashicons-welcome-learn-more','supports'=>array('title','editor','excerpt','thumbnail','page-attributes'),'capability_type'=>'post','map_meta_cap'=>true));
 register_post_type('tb_academy_lesson', array('label'=>'Academy Lessons','public'=>false,'show_ui'=>true,'show_in_rest'=>false,'show_in_menu'=>'edit.php?post_type=tb_academy_course','supports'=>array('title','editor','page-attributes'),'capability_type'=>'post','map_meta_cap'=>true));
});
function tb_academy_catalog(){
 return array(
 'TB-AEF-101'=>array('Audio Engineering Fundamentals','Beginner','Sound waves; frequency and phase; signal flow; gain staging; digital audio; critical listening'),
 'TB-WAV-102'=>array('Waves Plugins Engineering','Beginner–Advanced','EQ; compression; saturation; delay; reverb; metering'),
 'TB-MIX-201'=>array('Professional Mixing Engineering','Intermediate','Session preparation; balance; panning; dynamics; automation; mix delivery'),
 'TB-MST-301'=>array('Professional Mastering Engineering','Advanced','Reference listening; tonal balance; limiting; loudness; true peak; quality control'),
 'TB-PT-101'=>array('Avid Pro Tools Training','Beginner–Advanced','Session setup; recording; editing; routing; automation; bounce'),
 'TB-LP-101'=>array('Apple Logic Pro Training','Beginner–Advanced','Project setup; audio and MIDI; editing; routing; mixing; export'),
 'TB-AL-101'=>array('Ableton Live Training','Beginner–Advanced','Session and Arrangement views; recording; warping; routing; mixing; export'));
}
add_action('add_meta_boxes',function(){
 add_meta_box('tb_academy_course_details','Course details',function($p){
 wp_nonce_field('tb_academy_save','tb_academy_nonce');
 foreach(array('code'=>'Course code','level'=>'Level','duration'=>'Duration','tuition'=>'Tuition','prerequisites'=>'Prerequisites') as $k=>$label){
 echo '<p><label for="tb_ac_'.$k.'">'.esc_html($label).'</label><br><input class="widefat" id="tb_ac_'.$k.'" name="tb_ac_'.$k.'" value="'.esc_attr(get_post_meta($p->ID,'_tb_ac_'.$k,true)).'"></p>';
 }
 },'tb_academy_course');
 add_meta_box('tb_academy_lesson_course','Parent course',function($p){
 wp_nonce_field('tb_academy_save','tb_academy_nonce');
 $selected=(int)get_post_meta($p->ID,'_tb_ac_course',true);
 echo '<select name="tb_ac_course"><option value="0">Unassigned</option>';
 foreach(get_posts(array('post_type'=>'tb_academy_course','post_status'=>array('publish','draft','private'),'numberposts'=>-1)) as $c){
 if(current_user_can('edit_post',$c->ID)) echo '<option value="'.esc_attr($c->ID).'" '.selected($selected,$c->ID,false).'>'.esc_html($c->post_title).'</option>';
 }
 echo '</select><p>Use Order in Page Attributes to sequence lessons.</p>';
 },'tb_academy_lesson');
});
function tb_academy_save_details($id){
 if(wp_is_post_revision($id)||wp_is_post_autosave($id)||!current_user_can('edit_post',$id)||!isset($_POST['tb_academy_nonce'])||!is_string($_POST['tb_academy_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tb_academy_nonce'])),'tb_academy_save')) return;
 if(get_post_type($id)==='tb_academy_course'){
 foreach(array('code','level','duration','tuition','prerequisites') as $k){$f='tb_ac_'.$k;if(isset($_POST[$f])&&is_string($_POST[$f])) update_post_meta($id,'_'.$f,sanitize_text_field(wp_unslash($_POST[$f])));}
 } elseif(isset($_POST['tb_ac_course'])&&is_string($_POST['tb_ac_course'])){
 $c=absint($_POST['tb_ac_course']);if(!$c||(get_post_type($c)==='tb_academy_course'&&current_user_can('edit_post',$c))) update_post_meta($id,'_tb_ac_course',$c);
 }
}
add_action('save_post_tb_academy_course','tb_academy_save_details');
add_action('save_post_tb_academy_lesson','tb_academy_save_details');
