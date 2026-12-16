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

**Choosing a link closes it.** The listener is on the whole header, because a click on a link
travels up through its parents. The trap: "Contact us" is in the header but outside the menu. If
only the menu listened, the page would jump to Contact and the open menu would still be on top
of its heading. `tests/menu.test.mjs` checks this without a browser, by giving `menu.js` a very
small stand-in page.

**Without JS.** A one-line script in the `<head>` adds the class `js` to the page. If JS does
not run, the class is missing, and the CSS shows the links in a second row instead of hiding
them behind a button that would do nothing.

**The phone link: `phoneHref()`.** A `tel:` link keeps only digits and the `+`. In
`+44 (0)20 1234 5678` the `(0)` must go, because it is not dialled after a country prefix. In
`(0)20 1234 5678` there is no prefix and that 0 is needed. So it is only removed when the number
starts with `+` or `00`. The panel uses the same function for the numbers that contractors type.

## T4 · Photos

They are stored in `public/img/photos/` as WebP, which weighs much less than JPG. The main one
exists in two sizes, and `srcset` lets the browser choose: a phone does not download the big
one. `loading="lazy"` leaves the rest for when the visitor gets near them. The main photo does
not have it on purpose, because it is seen straight away.

`width` and `height` in the `<img>` do not fix its size: they tell the browser its shape, so
it keeps the gap and the text does not jump when the photo arrives.

## T5 · Home page

**One list of services.** `SERVICES`, in `helpers.php`, draws the three blocks. `WORK_TYPES` adds
"several" and is what the form shows and accepts.

**The button of each service** leads to `/?service=cabling#form`. The first part travels to
PHP, which selects the option; the part after `#` never leaves the browser, which uses it to
scroll. That is why it works without JS.

**The trap:** `?service=` can be changed by anyone in the address bar. `PageController` only
accepts it if it is in the list, and the third `true` in `in_array` compares without converting
types.

**`max(var(--gutter), (100% - 1200px) / 2 + ...)`** in `.section`: the background fills the
whole screen, but the content stays centred at 1200 px, with no extra `<div>`.

## T6 · The form reaches PHP

`ContactController::send()` goes through these, in this order:

**1. The trap.** There is a "Website" field that people cannot see. Simple bots fill in
everything, so if it has text, the request is thrown away. The bot is shown the thank-you page,
so it does not know it failed.

Next, `ContactValidator::clean()` keeps only the known fields and trims the spaces around each
one. It runs before anything is checked, so it must cope with whatever arrives. **The trap:**
the obvious pattern, `^x+|x+$` ("x at the start, or x at the end"), fails on a very long run of
spaces in the middle of a text. At every space of the run it tries again to reach the end, which
takes a very long time, or `preg_replace()` gives up and returns `null` without any warning, and
the request ended in an error. `x++` never gives back what it has taken, and `(?<!x)` only lets
it start at the first space of a run, so each run is read once.

**2. Too big.** PHP has a limit for what a form can send (`post_max_size`). Above it, PHP does
not cut the text: it throws the whole form away, and `$_POST` arrives empty, token included.
Without this check the visitor would be told that the form had expired. It is recognised by an
empty `$_POST` when the request says it had content (`CONTENT_LENGTH`), and it gets a notice
asking for a shorter message. What was typed cannot be shown again: PHP never handed it over.

**3. The CSRF token.** A browser sends a site's cookies even when the form is on *another*
site, so another page could send requests in the visitor's name. Our form carries a secret value
that is also kept in the session. The other page cannot read it, so its request is rejected.

**4. The rules**, in `ContactValidator`. It knows nothing about the database or HTML: text goes in
and an error code such as `phone_short` comes out. The message for each code is in `app/lang/`.

**5. The hourly limit**, explained further down.

**6. Saving**, in `ContactRequest`. The query carries `:name` instead of the value, and MySQL
receives the two separately. That is what stops SQL injection. If it fails, the visitor sees the
phone number and the technical reason goes only to the log.

**Why it redirects at the end.** If PHP showed the thank-you page directly, reloading would send
the form again. The 303 redirect makes the browser ask for a new page.

**The trap with errors:** the form is drawn again with what was typed, so that text goes back to
the page. Without `e()`, a name containing `<script>` would run.

## T7 · Live messages

**`validation.js`** has the rules and does not touch the page. **`form.js`** listens to the
fields and paints. Keeping them apart is what allows testing the rules without a browser.

**When each message appears.** `isShownWhileTyping()` decides. A letter in the phone is wrong
from the first moment. "Too short" is not: everyone starts with a short number, so it waits until
the user leaves the field. From then on it is checked on every key, and goes away when fixed.

**The rules are written twice**, in PHP and JS, and that is dangerous: one could be changed and
the other forgotten. `tests/form-cases.json` is a list of good and bad values that both must
answer the same. If they drift apart, a test fails.

**The trap:** in JS, `'😀'.length` is 2 and PHP counts 1. That is why it uses
`[...value].length`.

**For screen readers:** `aria-invalid` says the field is wrong, `aria-describedby` links it to
its message and `aria-live` reads the message when it appears.

## T8 · The database

**`sql/schema.sql`** creates the database, its three tables (the messages, the attempts to log
into the panel and the attempts of the form) and a user for the site. In the messages that user
can `SELECT`, `INSERT`, `DELETE` and `UPDATE` one column, `status`; in the other two tables,
`SELECT`, `INSERT` and `DELETE`. So whoever got in through the site could not rewrite what a
contractor wrote, change the tables or see other databases, although they could delete messages,
because the panel needs that. With `root` they could do anything.

**`ENUM('new', 'contacted', 'closed')`**: MySQL itself rejects any other value, even if the PHP
had a mistake. The phone is text and not a number because a number loses the `+` and the zeros at
the start.

**`Database::connection()`** connects only when it is needed, so opening the home page does not
touch MySQL. `config/config.php` has the password and is not in git.

**The trap:** `utf8mb4`. MySQL's old `utf8` cannot store emojis, and a message with one would be
lost.

**`tests/submit.php`** makes the whole trip with the real database: it sends a made-up message,
manages it in the panel and deletes what it wrote. It is separate from the other tests because it
needs MySQL running.

## T9 · Dynamic parts

**The bands of the shield** on the home photo slide in from under the navy, with CSS only.
`@keyframes sweep-in` says where each band starts (well to the left and transparent) and the
browser moves it to its normal place. A different `animation-delay` for each one makes them
arrive one after another, and `backwards` keeps a band hidden while it waits. The trap:
`:nth-of-type` counts every `path` of the drawing, the navy curve included, so the first band is
number 2.

**`IntersectionObserver`**, in `animations.js`, is the browser telling us when something enters
the screen. It is used to show the sections as they are reached.

**The mark in the menu** works differently: on every `scroll` and `resize` it looks for the last
section whose top has gone past a line near the top of the window.

**The rule behind it all:** the normal state is the finished one. JS adds the class that hides
a block, so if the file fails, nothing stays hidden. And with "reduce motion" on in the system,
the animations do not exist at all: some people get dizzy with them.

## T10 · Legal pages

**`legal.php`** shows what GOV.UK asks of a Ltd's website: registered name, number, where it is
registered, registered office, and that it is a limited company. The details come from
`config/company.php`, and a test fails if one of them is missing.

**`privacy.php`** goes through a list of parts (`who`, `what`, `why`...) and prints the texts of
each one, so both languages always have the same structure. It says only what the site really
does: if the form asks for something new, or analytics are added, **this page has to change**.

**The only cookie** is the session one, which the CSRF token needs. It is strictly necessary, so
the law does not ask for a cookie banner.

## T12 · Changes after the first review

**Changing a database that already exists.** `schema.sql` creates everything from scratch, so it
is no use once the database exists. Each later change is a numbered file in `sql/` that goes from
the old version to the new one, such as `sql/004-form-limit.sql`, which adds the table of the
form limit. This is called a migration.

**The trap with `?:`.** `$message ?: null` looks like "if it is empty, null", but for PHP the
text `"0"` also counts as empty. A message with just a 0 was lost. Now it compares with `''`.

**The email rule** used `\s` (any space), which does not cover exactly the same characters in PHP
and JS. Now it lists the ones it accepts, and the shared cases check the three that failed.

**`/contact` with GET** leads back to the form. After an error that address stays in the bar, and
opening it again used to give a 404.

## T11 · Changes after the full review

**The lost click.** A browser only sends a click if the mouse is pressed and released over the
same element. Leaving a field showed its error, the form moved down, and the button was no
longer under the pointer. Now the error waits until the mouse is released.

**The marked section** was the one crossing the middle of the screen. On tall windows a short
section never got there. Now it is the last one that has gone past a line near the top, and
Contact when the page ends.

## The design of the shield

Asked by the user: more personality, closer to their logo.

**One drawing for everything.** `partials/sweep.php` is an SVG with the curve and the three bands.
`preserveAspectRatio="none"` lets it stretch to the size of each photo, so the same file is used
on the home photo and on the three services, on a phone and on a large screen.

**It is turned, not mirrored.** When the photo is on the left the curve must go on the other side.
A mirror would make the bands lean the opposite way to the logo; `rotate(180deg)` keeps the slope.

**The background colour** of the curve comes from a CSS variable, `--sweep`. Each service sets its
own, and the SVG inside picks it up.

`logo-light.svg` and `shield-dark.svg` are the same drawings as `logo.svg` and `shield.svg`, with
the colours changed so that they can be seen on navy.

## Uploading it to a host

`deploy/package.php` makes `dist/`, with exactly what has to be uploaded. Free hosts show the
whole uploaded folder to the browser, so a `.htaccess` sends every request into `public/`, and
`app/` and `config/` have a second lock of their own. The password is never in the package.

The package tells search engines not to list the site. Only `--public` removes that, and it
refuses while the site would show a `[PENDING`, which can happen in two ways: it is written in a
text of `app/lang/`, or a detail in `config/company.php` is still `null` and `company()` prints
`[PENDING: ...]` by itself. `tests/package.test.php` runs a copy of the script in a temporary
folder, so the real `dist/` is not touched.

`.htaccess` files are settings for Apache, the server most hosts use. PHP's own server, the one
used while developing, ignores them, so the rules of the package were tried on a temporary
Apache. The later change to the headers, below, was checked on the host.

On a free host the database has a single user with every permission, not our limited one.

## HTTPS and headers

`index.php` does both before starting the session. A visit over HTTP is answered with a 308 to
HTTPS. 308 and not 301 because it keeps a POST as a POST.

**The trap:** the address to go to is not taken from the `Host` header of the request, which the
visitor writes, but from `company.php`. Otherwise someone could make our site redirect to theirs.

**HSTS** tells the browser to go straight to HTTPS for a year. It is hard to take back: if the
certificate failed, those browsers would not open the site over HTTP.

The headers come from PHP because not every host has the Apache module that `.htaccess` needs.
Images, CSS, JS and fonts do not go through PHP: where the host has that module, `.htaccess`
gives them three of the headers (`X-Content-Type-Options`, `X-Frame-Options` and
`Referrer-Policy`). They get no `Content-Security-Policy`, no HSTS and no redirect to HTTPS.

**The trap:** `.htaccess` must not add those three to the pages too. On some hosts Apache keeps
what PHP sends apart from what `.htaccess` sets, and each header arrives twice.
`<FilesMatch "(?<!\.php)$">` means "any file whose name does not end in `.php`". No Apache runs
in the tests: `tests/rules.test.php` only reads the file and tries that pattern on every file of
`public/`. On the host it was checked after uploading: a page, CSS, JavaScript, an image and a font
get each header once.

## The limit of the form: `FormLimit` and `FormAttempt`

Five messages an hour from the same address. Only a form that is about to be saved counts. As in
the login, the attempt is written down **before** counting, so requests sent at the same time see
each other.

If the check itself fails, the message goes through: losing a customer is worse than some spam.
The login does the opposite. The catch is that without the table there is no limit and only the
error log says so.

An IP address is personal data, which is why the privacy policy mentions it.
