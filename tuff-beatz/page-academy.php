<?php
/** Template Name: TUFF BEATZ Academy */
if (!defined('ABSPATH')) exit;
get_header();
?>
<style>
.tb-academy{background:#090909;color:#f5f1e8;padding:clamp(28px,6vw,90px) 6%;line-height:1.65}.tb-academy h1{font-size:clamp(38px,7vw,88px);line-height:1.05;color:#e8c475;margin:20px 0}.tb-academy h2{color:#e8c475;font-size:clamp(24px,3vw,40px)}.tb-academy section{margin:55px 0}.tb-academy-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,250px),1fr));gap:20px}.tb-academy-grid article{border:1px solid #665333;padding:24px;background:#141310}.tb-academy a.tb-academy-cta{display:inline-block;background:#e8c475;color:#111;padding:14px 24px;font-weight:bold;text-decoration:none}.tb-academy a:focus-visible{outline:3px solid white;outline-offset:4px}
</style>
<main class="tb-academy">
<header><p>TUFF BEATZ / AUDIO EDUCATION SERIES</p><h1>Master the sound.<br>Build your legacy.</h1><p>Learn audio fundamentals, mixing and mastering with Emmanuel Tuffet, AKA TUFF BEATZ — Pro Tools Certified Engineer, SAE Miami.</p><a class="tb-academy-cta" href="#academy-curriculum">Explore the curriculum</a></header>
<section id="academy-curriculum"><h2>What you will learn</h2><div class="tb-academy-grid">
<?php foreach (array('Audio Fundamentals'=>'Frequency, phase, signal flow, headroom and gain staging.','Equalization'=>'Understand filters, frequency balance and corrective EQ.','Compression'=>'Explore threshold, ratio, attack, release and dynamic control.','Delay & Reverb'=>'Create depth, rhythmic movement and spatial balance.','Waves Plugins'=>'Apply processing concepts using Waves audio plugins.','Professional Mixing'=>'Session organization, balance, panning, automation and reference listening.','Mastering'=>'Tonal balance, limiting, loudness, true peaks and export quality.') as $title=>$description): ?>
<article><h3><?php echo esc_html($title); ?></h3><p><?php echo esc_html($description); ?></p></article>
<?php endforeach; ?>
</div></section>
<section><h2>Academy course catalog</h2><div class="tb-academy-grid">
<?php $courses=get_posts(array('post_type'=>'tb_academy_course','post_status'=>'publish','numberposts'=>-1,'orderby'=>'menu_order title','order'=>'ASC'));
if ($courses): foreach($courses as $course): ?>
<article><p><?php echo esc_html(get_post_meta($course->ID,'_tb_ac_code',true)); ?></p><h3><?php echo esc_html($course->post_title); ?></h3><p><?php echo esc_html(get_post_meta($course->ID,'_tb_ac_level',true)); ?></p><p><?php echo esc_html($course->post_excerpt); ?></p></article>
<?php endforeach; else: foreach(tb_academy_catalog() as $code=>$item): ?>
<article><p><?php echo esc_html($code); ?></p><h3><?php echo esc_html($item[0]); ?></h3><p><?php echo esc_html($item[1]); ?></p><p><?php echo esc_html($item[2]); ?></p></article>
<?php endforeach; endif; ?></div></section>
<section><h2>Choose your production environment</h2><div class="tb-academy-grid"><article><h3>Pro Tools</h3></article><article><h3>Logic Pro</h3></article><article><h3>Ableton Live</h3></article></div></section>
<section><h2>Meet your instructor</h2><p>Emmanuel Tuffet — AKA TUFF BEATZ. Pro Tools Certified Engineer, trained at SAE Miami.</p></section>
<section><h2>Interested in training?</h2><p>Contact TUFF BEATZ for course availability, tuition and scheduling information.</p><a class="tb-academy-cta" href="<?php echo esc_url(home_url('/contact/')); ?>">Request information</a></section>
<p>SOUND. PURPOSE. LEGACY.</p>
</main>
<?php get_footer(); ?>
