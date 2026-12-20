<?php
/**
 * Plugin Name: Botkontor Chat
 * Description: The Botkontor chat on every page; signed-in WordPress users are recognised by the chat.
 * Version: 1.0.0
 * License: MIT
 *
 * Install: put this file in wp-content/plugins/botkontor-chat/ and activate it.
 * In wp-config.php:
 *   define('BOTKONTOR_BOT_KEY', 'bot_xxxxxxxx');
 *   define('BOTKONTOR_IDENTITY_SECRET', '...'); // optional: dashboard → bot → Embed → Signed-in visitors
 */

if (!defined('ABSPATH')) {
    exit;
}

function botkontor_chat_b64url($data)
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

/** A one-hour token for the signed-in user, or '' for a visitor. */
function botkontor_chat_token()
{
    if (!defined('BOTKONTOR_IDENTITY_SECRET') || !is_user_logged_in()) {
        return '';
    }
    $user = wp_get_current_user();
    $now = time();
    $claims = [
        'sub' => 'wp:' . $user->ID,
        'iat' => $now,
        'exp' => $now + HOUR_IN_SECONDS,
        'name' => $user->display_name,
    ];
    // Only if every account's email on your site is confirmed:
    //   define('BOTKONTOR_SEND_EMAIL', true);
    if (defined('BOTKONTOR_SEND_EMAIL') && BOTKONTOR_SEND_EMAIL && $user->user_email) {
        $claims['email'] = $user->user_email;
    }
    $header = botkontor_chat_b64url(wp_json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $payload = botkontor_chat_b64url(wp_json_encode($claims, JSON_UNESCAPED_UNICODE));
    $signature = botkontor_chat_b64url(hash_hmac('sha256', "$header.$payload", BOTKONTOR_IDENTITY_SECRET, true));
    return "$header.$payload.$signature";
}

add_action('wp_footer', function () {
    if (!defined('BOTKONTOR_BOT_KEY')) {
        return;
    }
    $token = botkontor_chat_token();
    printf(
        '<script src="https://cdn.botkontor.com/v2/chat.js" data-bot-key="%s"%s async></script>',
        esc_attr(BOTKONTOR_BOT_KEY),
        $token ? ' data-identity-token="' . esc_attr($token) . '"' : ''
    );
    // Signed out on this page view but signed in before: the chat forgets them.
    if (!$token) {
        echo "<script>try{localStorage.getItem('bw2_who_" . esc_js(BOTKONTOR_BOT_KEY) . "')&&window.addEventListener('load',function(){window.Botkontor&&Botkontor('reset')})}catch(e){}</script>";
    }
});

// Pages for signed-in users must not be cached with someone else's token.
add_action('send_headers', function () {
    if (is_user_logged_in()) {
        nocache_headers();
    }
});
