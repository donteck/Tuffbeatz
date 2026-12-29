<?php
namespace TuffBeatz\Connect;
if (!defined('ABSPATH')) exit;
// Only call after maintained OIDC client has cryptographically validated token,
// issuer, audience, nonce and expiry. Never pass decoded unverified JWT claims.
// This helper does not establish a WordPress session.
function oidc_mapped_student($claims,$mapping,$issuer) {
    if (!is_array($claims)||!is_array($mapping)||!is_string($issuer)||strpos($issuer,'https://')!==0) return null;
    if (($claims['iss']??null)!==$issuer||($mapping['issuer']??null)!==$issuer) return null;
    $subject=$claims['sub']??null;
    if (!is_string($subject)||$subject===''||strlen($subject)>255||($mapping['subject']??null)!==$subject) return null;
    if (($mapping['approved']??null)!==true||($mapping['status']??null)!=='active') return null;
    $id=$mapping['user_id']??null;
    if (!is_int($id)||$id<1) return null;
    $user=get_user_by('id',$id);
    if (!$user||$user->roles!==array('subscriber')||is_super_admin($id)||user_can($user,'manage_options')||user_can($user,'edit_posts')||user_can($user,'promote_users')) return null;
    return $id;
}
