# 001 · The code, explained

In the order it runs, not in alphabetical order. Each task adds its part.

## T1 · From the URL to the page

Example: someone opens `/es/privacidad`.

**1. `public/index.php` — the only door.** The server sends every page request here. It loads
the app, asks the Router who answers and calls it. Only `public/` can be seen from the
browser, so nobody can open `config/` by typing its address. If everything were inside
`htdocs`, that would have to be blocked by hand.

**2. `app/bootstrap.php` — loads classes by themselves.** `spl_autoload_register` is called
the first time a class is used and looks for a file with its name. It replaces a long list of
`require`. The trap: the file must be named exactly like the class. Windows forgives
`router.php`; a Linux host does not.

**3. `app/routes.php` — the list of pages.** Each one has a name (`privacy`) and a URL per
language. The rest of the code uses the name, never the URL, so changing an address means
changing one line.

**4. `Router::match()`** finds the page and, with it, the language. The language comes from the
URL and not from the session, so a link sent by WhatsApp opens in the right language.

**5. `PageController` → `Controller::view()`.** The view is rendered first and kept in
`$content`; then the layout is rendered around it. `ob_start()` is what allows that: it keeps
what would be printed in a variable instead of sending it.

**6. `t('nav.how')` and `e()`.** `t()` brings the text in the current language and fails loudly
if it does not exist. `e()` turns `<script>` into harmless text. Every `<?= ?>` goes through
`e()`, and `tests/rules.test.php` fails if one does not.

**`company('phone')`** reads `config/company.php`. While a detail is `null`, the page shows
`[PENDING: phone]`, so it cannot be forgotten.

## T2 · Look

**Logo.** `public/img/logo.svg` was traced from the original image: the outline of each shape
was turned into coordinates. An SVG is drawn by the browser, so it is sharp at any size. The
original has a very slight gradient in the teal; the SVG uses one flat colour.

**Colours** are variables in `:root`, taken from the logo. `--teal-dark` exists because white
text on the logo's teal does not have enough contrast for small text.

**Font.** Figtree, stored in `public/fonts/` with its free licence. Loading it from Google would
send them each visitor's IP address.

## T3 · The fixed menu

**`position: sticky; top: 0`** keeps the bar at the top. Unlike `fixed`, it still takes up its
space, so the page does not slide under it at the start.

**The trap: `scroll-padding-top`.** When a link jumps to `#services`, the browser puts that
section at the very top of the screen, which is under the bar. This property, on `html`, tells
it to stop earlier.

**`menu.js`** only adds and removes the class `is-open`; the CSS does the rest. `aria-expanded`
tells screen readers whether the menu is open. Escape closes it and returns the focus to the
button.

**Without JS.** A one-line script in the `<head>` adds the class `js` to the page. If JS does
not run, the class is missing, and the CSS shows the links in a second row instead of hiding
them behind a button that would do nothing.
