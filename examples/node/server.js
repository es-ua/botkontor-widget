// Botkontor chat: tell the chat who is signed in (docs/identity.md).
// npm install express jsonwebtoken
const express = require('express');
const jwt = require('jsonwebtoken');

const app = express();
const SECRET = process.env.BOTKONTOR_IDENTITY_SECRET; // dashboard → bot → Embed → Signed-in visitors

// Your own session middleware sets req.user; this stands in for it.
function requireUser(req, res, next) {
  if (!req.user) return res.status(401).json({ error: 'signed out' });
  next();
}

/** A one-hour token for the user of this session. */
function botkontorToken(user) {
  return jwt.sign(
    {
      sub: String(user.id), // your internal user id, never the email
      name: user.name,
      ...(user.emailVerified ? { email: user.email } : {}),
      ...(user.phoneVerified ? { phone: user.phone } : {}), // E.164: +4915112345678
    },
    SECRET,
    { algorithm: 'HS256', expiresIn: '1h' },
  );
}

// The page calls this, then Botkontor('identify', token).
app.post('/api/botkontor-token', requireUser, (req, res) => {
  res.set('Cache-Control', 'no-store');
  res.json({ token: botkontorToken(req.user) });
});

module.exports = { app, botkontorToken };

/* In the page:

<script>
  window.Botkontor = window.Botkontor || function () {
    (window.Botkontor.q = window.Botkontor.q || []).push(arguments);
  };
  async function identify() {
    const r = await fetch('/api/botkontor-token', { method: 'POST', credentials: 'same-origin' });
    if (!r.ok) return; // not signed in: the chat stays anonymous
    Botkontor('identify', (await r.json()).token);
    setTimeout(identify, 50 * 60 * 1000); // fresh token before the hour is over
  }
  identify();
  // on sign-out: Botkontor('reset');
</script>
<script src="https://cdn.botkontor.com/v2/chat.js" data-bot-key="bot_xxxxxxxx" async></script>

*/
