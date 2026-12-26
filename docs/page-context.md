# The bot knows the page

The chat tells the bot which page of your website the visitor is writing from.
A visitor on the page of a product who asks "What does this cost?" gets the
price of that product, without being asked "Which one do you mean?".

It works with the normal [snippet](embedding.md) and with
[your own chat window](chat-api.md).

## What happens

1. With each message the chat sends the page's **address** (host and path, no
   query string) and its **`<title>`**.
2. The bot takes short questions to be about this page. If the visitor names
   something else, the answer is about that.
3. The bot gets the **text** of the page in one of the two ways below.
4. The team sees the page above the conversation.

## Two ways to the text of the page

Both are switches of the bot: dashboard → your bot → **Where it answers** →
**The page a visitor is on**.

| | Send the text of the page | Learn new pages by itself |
|---|---|---|
| Where the text comes from | the visitor's browser, with the question | Botkontor opens the page on your website |
| Works for | every page, also in a web app or behind a sign-in | public pages of a website in the bot's knowledge |
| The first visitor waits | no | a few seconds |
| The bot remembers the page | no, for this conversation only | yes, for everybody |
| New bots | on | off |
| Bots older than these switches | off | on |

With both on, the answer uses the text from the browser, and the page is learned
behind it. Pages that are already in the bot's knowledge are used in any case.

## Send the text of the page

The widget reads what the visitor sees, at most 8,000 characters:

- the element with the attribute **`data-botkontor-page`**, if there is one;
- otherwise `<main>`;
- otherwise the whole page without `<nav>`, `<header>`, `<footer>` and `<aside>`.

It leaves out what is hidden and what people type into fields. Leave out more
with **`data-botkontor-ignore`**:

```html
<main>
  <h1>Winter tyre change</h1>
  <p>From €49, about 40 minutes.</p>
  <section data-botkontor-ignore>Your last orders …</section>
</main>
```

With your own chat window send it yourself as `page.text`. It is taken whatever
the switch says.

The text goes to the AI together with the question. It is not stored with the
conversation and never becomes part of the bot's knowledge, because a browser can
send anything. If it contradicts the bot's knowledge, for example on a price,
the bot is told to trust its knowledge.

## Learn new pages by itself

For websites that do not send the text. A page the bot has never read is read when
the first visitor asks from it. That visitor waits a few seconds longer, about 8
at most. From then on the page is in the bot's knowledge, for all visitors and on
all pages.

While the page is being read, the chat tells the visitor so, in their language
(German, English, Russian or Ukrainian, otherwise English): "I am reading this
page for the first time and learning it, so this answer takes a little longer."
The line disappears when the answer begins. It is not kept in the conversation.

If reading takes longer, the bot answers from what it knows and is told to say
openly that it does not know the details of this page. The page is there for the
next question.

A page that is already known is read again when somebody asks from it and the
last reading is more than a day old. Nobody waits for that: this answer still
uses the old text, the next one the new text.

### Which pages are read

A page is read by itself only if all of this is true:

- It is on a website that was added to the bot's knowledge as **Website**.
  `www` or not makes no difference; other subdomains are other websites.
- The website **shows it to everybody**: the sitemap names it, or the page the
  source starts with links to it. The sitemap is looked for in `robots.txt`
  (`Sitemap:`), then at `/sitemap.xml`.
- It has no `<meta name="robots" content="noindex">`.
- The rules of the source allow it (**Only these pages**, **Not these pages**).
- Nobody has switched the page off or deleted it in the dashboard.

So a page meant for one person, like an order or an invitation with a code in
its address, is not learned as long as neither the sitemap nor the start page
links to it.

Botkontor opens the page itself, without the visitor's cookies: it sees what a
stranger sees. For one website it reads at most 100 pages a day this way, and
keeps at most 300 pages learned from questions.

## What you can do for good answers

- Give each page **its own clear `<title>`**: "Winter tyre change, from €49"
  says more than "Services".
- Keep `sitemap.xml` up to date, so new pages are found.
- Put what matters into the **text** of the page: price, duration, conditions.
  The bot does not read pictures, and it leaves out `<nav>`, `<header>` and
  `<footer>` unless the source says otherwise.
- Put it near the top: the bot gets the first 8,000 characters of the page's
  text directly. The rest it finds by searching.
- In a single-page app, change the address (`history.pushState`) **and**
  `document.title` with each view. The chat reads both when a message is
  sent.

## A button on the page

Open the chat from the place where the question comes up. The bot already knows
the page:

```html
<button onclick="Botkontor('open')">Ask about this product</button>
```

## Privacy

The query string and the part after `#` are never sent. The address and the
title are kept with the conversation and deleted with it. Do not put personal
data into page titles or paths.

With **Send the text of the page** on, the visible text goes to Botkontor and to the
AI provider of the bot with each question. Do not switch it on for pages that show
personal data, or mark those parts with `data-botkontor-ignore`.
