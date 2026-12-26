# Botkontor chat widget — developer guide

[Botkontor](https://botkontor.com) is an AI chat for business websites: an AI
assistant answers visitors, and the business's team takes over in the same
chat when a person is needed. This repository is the public guide for
developers who put the Botkontor chat on a website.

- **[Embed the chat](docs/embedding.md):** one `<script>` tag, its options,
  and the JavaScript API (`open`, `close`, `identify`, `reset`).
- **[Signed-in visitors](docs/identity.md):** if people sign in on your site,
  your server can tell the chat who is writing. The team then sees the
  customer's name, email and phone, and the conversation continues on any
  device.
- **[The bot knows the page](docs/page-context.md):** a question on a product
  page is answered about that product. Which pages the bot reads by itself, and
  how to write pages it answers well from.
- **[Your own chat window](docs/chat-api.md):** your design, our answers. One
  request per message, the answer comes back as a stream. On every plan.
- **[Examples](examples/):** a [chat of your own](examples/own-chat/index.html); signing the visitor token in
  [Node.js](examples/node/server.js), [PHP](examples/php/token.php),
  [Python](examples/python/botkontor_token.py) and as a
  [WordPress plugin](examples/wordpress/botkontor-chat.php).

## Quick start

1. In the Botkontor dashboard open your bot, tab **Where it answers**, and copy the
   **Widget snippet**.
2. Paste it before `</body>` on every page:

   ```html
   <script src="https://cdn.botkontor.com/v2/chat.js"
           data-bot-key="bot_xxxxxxxx"
           async></script>
   ```

3. Optional: if visitors sign in on your site, create an **identity secret**
   in the same tab and follow [Signed-in visitors](docs/identity.md).

## How it works

```
your page ──<script>── cdn.botkontor.com/v2/chat.js   (button + frame)
                │
                └─<iframe>── https://{workspace}.kontor.bot/{bot}   (the chat)
                                   │
                                   └── https://api.botkontor.com   (AI, team, history)
```

The chat runs in an iframe on Botkontor's domain: your page's styles and
scripts cannot break it, and it cannot read your page. The button script tells it
the page's address (without the query string) and title, and the visible text of
the page if the bot's setting **Send the text of the page to the bot** is on
([details](docs/page-context.md)). The visitor token from
[Signed-in visitors](docs/identity.md) is passed to the iframe with
`postMessage`, never in a URL.

## Support

Questions and bug reports: open an issue in this repository. Botkontor
itself: [botkontor.com](https://botkontor.com).

## License

The guide and the examples are under the [MIT license](LICENSE): copy the
examples into your code freely.
