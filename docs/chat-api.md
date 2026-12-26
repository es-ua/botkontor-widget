# Your own chat window

You do not have to use our chat window. Build your own, in your own design, and
let Botkontor answer: one request per message, the answer comes back as a
stream. The AI, the knowledge, the handover to your team, leads and
statistics are the same as in the widget.

It works on every plan, with the key of your bot. Messages count toward the
plan's monthly limit like those from the widget.

## Send a message

```
POST https://api.botkontor.com/api/widget/chat
Content-Type: application/json
X-Bot-Key: bot_xxxxxxxx
```

```json
{
  "message": "What does this cost?",
  "conversationId": "65c…",
  "language": "en",
  "page": {
    "url": "https://shop.example/winter-tyres",
    "title": "Winter tyre change",
    "text": "Winter tyre change from €49, about 40 minutes …"
  }
}
```

| Field | | |
|---|---|---|
| `message` | required | Up to 4,000 characters. |
| `conversationId` | from the second message on | The id from the first answer. Without it a new conversation begins. |
| `language` | optional | Language of the visitor, e.g. `navigator.language`. Used for messages of the system. |
| `page` | optional | Where the visitor is: `url`, `title` and `text`. See [The bot knows the page](page-context.md). |
| `identityToken` | optional | Who is signed in on your site. See [Signed-in visitors](identity.md). |

Do not send other fields: an unknown field is refused with status 400.

The key is in the snippet of your bot (dashboard → your bot → **Where it
answers** → **Website**). It is public: it lets people write to the bot and
nothing more.

## Read the answer

The answer is a stream of lines `data: {…}`, each with one JSON object. Look at
the fields that are there, and ignore what you do not know: new ones may come.

| Object | Meaning |
|---|---|
| `{"chunk": "From €49"}` | The next piece of the answer. Append it. |
| `{"chunk": "…", "buttons": ["Yes", "No"]}` | An answer with choices. Send the chosen text as the next message. |
| `{"status": "reading_page", "message": "…"}` | The bot reads this page for the first time. Show `message` until the answer begins. |
| `{"handover": true, "handoverStatus": "handover_pending", "totalMessages": 4}` | A person of the team takes over. There may be no text. See below. |
| `{"done": true, "conversationId": "65c…"}` | The end. Keep the id for the next message. |
| `{"error": "…", "message": "…"}` | No answer. `message`, if there is one, is written for the visitor. |

Errors you should expect: `message_limit_reached` (the plan's limit of the
month) and `too_many_messages` (see Limits). They come in the stream, with
status 200 or 201.

Answers may contain Markdown: bold text, lists and links, also plain addresses. Never put them into the page as HTML unchecked.

## Example

A complete chat in plain JavaScript: [examples/own-chat/index.html](../examples/own-chat/index.html).
The heart of it:

```js
let conversationId;

async function ask(message, onText) {
  const res = await fetch('https://api.botkontor.com/api/widget/chat', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-Bot-Key': 'bot_xxxxxxxx' },
    body: JSON.stringify({
      message,
      conversationId,
      language: navigator.language,
      page: {
        url: location.origin + location.pathname,
        title: document.title,
        text: document.querySelector('main')?.innerText.slice(0, 8000),
      },
    }),
  });
  if (!res.ok) throw new Error(`Botkontor: ${res.status}`);
  const reader = res.body.pipeThrough(new TextDecoderStream()).getReader();
  let answer = '';
  for (let rest = ''; ; ) {
    const { value, done } = await reader.read();
    if (done) return answer;
    const lines = (rest + value).split('\n');
    rest = lines.pop();
    for (const line of lines) {
      if (!line.startsWith('data:')) continue;
      const data = JSON.parse(line.slice(5));
      if (data.error) throw new Error(data.message || data.error);
      if (data.conversationId) conversationId = data.conversationId;
      if (data.chunk) onText((answer += data.chunk));
    }
  }
}
```

## When a person takes over

Then the bot is silent and your team answers in Botkontor. You notice it in two
ways:

- The stream says `handover`: the message went to the team at once.
- The bot itself called somebody during its answer. The stream does not say so.
  After each `done` ask once for
  `GET /api/widget/history?conversationId=65c…`, with the header `X-Bot-Key`:
  it has all messages, `handoverStatus` and `totalMessages`.

From then on ask for new messages every few seconds while the chat is open:

```
GET https://api.botkontor.com/api/widget/poll?conversationId=65c…&sinceIndex=4
X-Bot-Key: bot_xxxxxxxx
```

```json
{
  "messages": [{ "role": "operator", "content": "Hi, this is Jana.", "operatorName": "Jana", "createdAt": "…" }],
  "handoverStatus": "handover_active",
  "totalMessages": 5
}
```

- `sinceIndex` is the number of messages you already have: the last
  `totalMessages`.
- `handoverStatus` is `handover_pending` (nobody has taken it yet),
  `handover_active` (a person is there), and `bot` or `handover_closed` when the
  bot answers again.
- What the visitor writes meanwhile goes to the same `POST` as before.

`history` also shows an earlier conversation again after a page change.

For a signed-in visitor send the token to both as the header
`X-Identity-Token`.

## Limits

- One internet address may send 15 messages a minute and 100 an hour, and start
  20 new conversations an hour. So call the API **from the browser**: a server
  that asks for all its visitors is one address.
- If your bot has **Allowed domains**, browsers on other websites are refused.
  Without domains it answers on every website.
- With a Content Security Policy allow `connect-src https://api.botkontor.com`.

## What stays the same

What is described here is meant to be built on. We may add fields to the answers,
so ignore those you do not know. We do not remove or rename the described ones
without telling you here first.

## Tell people it is an AI

Our chat window labels the messages of the AI. In your own window that is your
part: say that an AI answers, and link your privacy policy.
