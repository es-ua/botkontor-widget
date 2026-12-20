<?php
// Botkontor chat: tell the chat who is signed in (docs/identity.md).
// Plain PHP 7.4+, no library needed. With firebase/php-jwt:
//   JWT::encode($claims, $secret, 'HS256');

function botkontor_b64url(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

/**
 * A one-hour token for the signed-in user.
 *
 * @param array $user ['id' => ..., 'name' => ..., 'email' => ... (only if confirmed), 'phone' => ... (E.164, only if confirmed)]
 */
function botkontor_token(array $user, string $secret, int $lifetime = 3600): string
{
    $now = time();
    $claims = ['sub' => (string) $user['id'], 'iat' => $now, 'exp' => $now + $lifetime];
    foreach (['name', 'email', 'phone'] as $key) {
        if (!empty($user[$key])) {
            $claims[$key] = (string) $user[$key];
        }
    }
    $header = botkontor_b64url(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $payload = botkontor_b64url(json_encode($claims, JSON_UNESCAPED_UNICODE));
    $signature = botkontor_b64url(hash_hmac('sha256', "$header.$payload", $secret, true));
    return "$header.$payload.$signature";
}

/* In your template, for a signed-in user:

<?php $token = botkontor_token($currentUser, getenv('BOTKONTOR_IDENTITY_SECRET')); ?>
<script src="https://cdn.botkontor.com/v2/chat.js"
        data-bot-key="bot_xxxxxxxx"
        data-identity-token="<?= htmlspecialchars($token, ENT_QUOTES) ?>"
        async></script>

On the page after sign-out: <script>Botkontor('reset')</script>
*/
