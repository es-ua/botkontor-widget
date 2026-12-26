# Signed-in visitors

If people sign in on your website, your site can tell the Botkontor chat who
is writing. Then:

- the team sees the customer's **name, email and phone** in the conversation
  and in the contact card, marked as confirmed by your site;
- the AI assistant knows it talks to a known customer: tools that need a
  verified customer work without asking for a confirmation code;
- the **conversation continues** on the phone, the laptop, after clearing the
  browser: Botkontor finds this person's last conversation of the past 30 days;
- nobody else on a shared computer sees this person's chat after they sign
  out.

Visitors who are not signed in keep chatting anonymously, as before.

## How it works

```
 browser                        your server                    Botkontor
 ───────                        ───────────                    ─────────
 page loads ──────────────────▶ user is signed in?
                                sign a short JWT with
            ◀────────────────── the identity secret
 Botkontor('identify', token)
 chat iframe ◀─ postMessage ──  (token never in a URL)
 visitor writes ───────────────────────────────────────────▶ checks signature,
                                                              links the contact
```

1. Your **server** signs a short token (JWT, HS256) with your workspace's
   **identity secret**. The secret never leaves your server.
2. Your **page** hands the token to the widget.
3. **Botkontor** checks the signature with each message. A token that fails
   any check is ignored: the visitor simply stays anonymous.

## 1. Create the identity secret

Botkontor dashboard → your bot → **Where it answers** → **Signed-in visitors** →
**Create secret**. Only the workspace's owner and admins can manage it.

- One secret per workspace: it works for all the workspace's bots.
- Store it like a password, e.g. in an environment variable
  `BOTKONTOR_IDENTITY_SECRET`. **Never** put it in page code, a mobile app or
  a public repository.
- **New secret** replaces it at once: the old one stops working. Use it if the
  secret may have leaked. **Turn off** stops recognising visitors.

## 2. Sign the token on your server

A JWT signed with **HS256** and the identity secret.

| Claim | Required | Value |
|---|---|---|
| `sub` | yes | Your user's id: stable, unique, at most 128 characters. Not the email (it can change). |
| `iat` | yes | Issued at, Unix seconds. |
| `exp` | yes | Expires, Unix seconds. At most **24 hours** after `iat`; **1 hour** is recommended. |
| `name` | no | Display name, at most 120 characters. |
| `email` | no | The user's email. Only if your site has confirmed it. |
| `phone` | no | In E.164 format, e.g. `+4915112345678`. Only if your site has confirmed it. |

Do **not** set the claims `type` or `iss: "mapko.net"`: such tokens are
rejected (they are reserved for Botkontor's own sign-in).

Node.js with [`jsonwebtoken`](https://www.npmjs.com/package/jsonwebtoken):

```js
const jwt = require('jsonwebtoken');

function botkontorToken(user) {
  return jwt.sign(
    { sub: String(user.id), name: user.name, email: user.email },
    process.env.BOTKONTOR_IDENTITY_SECRET,
    { algorithm: 'HS256', expiresIn: '1h' },
  );
}
```

More: [Node.js / Express](../examples/node/server.js),
[PHP](../examples/php/token.php), [Python](../examples/python/botkontor_token.py),
[WordPress](../examples/wordpress/botkontor-chat.php).

Send only what you know to be true: Botkontor marks the email and phone as
confirmed and fills them into the contact card. It never overwrites a value
the team has already entered.

## 3. Hand the token to the widget

**Server-rendered page**: put the token on the script tag.

```html
<script src="https://cdn.botkontor.com/v2/chat.js"
        data-bot-key="bot_xxxxxxxx"
        data-identity-token="<?= htmlspecialchars($token) ?>"
        async></script>
```

**Single-page app**: fetch it from your API and call `identify`. Use the
stub from [Embed the chat](embedding.md#javascript-api) if the call may come
before the script has loaded.

```js
const { token } = await fetch('/api/botkontor-token', { method: 'POST' }).then((r) => r.json());
Botkontor('identify', token);
```

**Sign-out**: call `reset`, so the next person on this browser does not see
the chat.

```js
Botkontor('reset');
```

**Keep it fresh**: get a new token and call `identify` again before the old
one expires, e.g. every 50 minutes for a one-hour token. The same person with
a new token keeps their chat; another person starts a new one.

## What happens on Botkontor's side

- **Contact.** Each signed-in user becomes one contact of your workspace,
  found by your `sub`. Name, email and phone fill empty fields only.
- **Conversation.** It belongs to this person. With a valid token for them it
  opens on any device; without one, nobody can read it, not even from the same
  browser.
- **Signing in mid-chat.** A visitor who chatted anonymously and then signs in
  keeps that conversation: it becomes theirs.
- **Token runs out.** The visitor is treated as anonymous and a new
  conversation starts. Refresh the token in time (step 3).
- **Identity level.** The team sees the visitor as *verified*, with the method
  "site token". Tools that need a verified customer work without asking the
  visitor for a code.

## Security checklist

- [ ] The secret is only on your server, in an environment variable or a
      secrets store.
- [ ] Tokens are signed only for the user of the current session, on a route
      that requires sign-in.
- [ ] `exp` is short (1 hour recommended, 24 hours at most).
- [ ] `sub` is your internal user id, not something the visitor can choose.
- [ ] Email and phone go in only when your site has confirmed them.
- [ ] `Botkontor('reset')` runs on sign-out.

## Troubleshooting

The chat works but the visitor stays anonymous: the token was ignored. Check:

1. The secret is the current one (after **New secret** the old one stops at
   once) and of the workspace the bot belongs to.
2. The algorithm is HS256.
3. `exp − iat` is at most 24 hours, and your server's clock is right (±30 s).
4. `sub` is a non-empty string.
5. No `type` claim, and `iss` is not `mapko.net`.

Decode a token you signed at [jwt.io](https://jwt.io) **with a test secret**
(never paste the real one into a website).

## Mapko

On business pages at `{business}.mapko.net`, Mapko itself is the site: a
signed-in Mapko user is recognised in the business's chat without any setup,
by name only (no email).
