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

`ContactController::send()` checks four things, in this order:

**1. The trap.** There is a "Website" field that people cannot see. Simple bots fill in
everything, so if it has text, the request is thrown away. The bot is shown the thank-you page,
so it does not know it failed.

**2. The CSRF token.** Your browser sends its cookies to our site even when
the form is on *another* site, so another page could send requests in your name. Our form
carries a secret value that is also kept in the session. The other page cannot read it, so its
request is rejected.

**3. The rules**, in `ContactValidator`. It knows nothing about the database or HTML: text goes in
and an error code such as `phone_short` comes out. The message for each code is in `app/lang/`.

**4. Saving**, in `ContactRequest`. The query carries `:name` instead of the value, and MySQL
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

**`sql/schema.sql`** creates the table and a user for the site. That user can only `SELECT` and
`INSERT`: if someone got in through the site, they could not delete requests or see other
databases. With `root` they could do anything.

**`ENUM('new', 'contacted', 'closed')`**: MySQL itself rejects any other value, even if the PHP
had a mistake. The phone is text and not a number because a number loses the `+` and the zeros at
the start.

**`Database::connection()`** connects only when it is needed, so opening the home page does not
touch MySQL. `config/config.php` has the password and is not in git.

**The trap:** `utf8mb4`. MySQL's old `utf8` cannot store emojis, and a message with one would be
lost.

**`tests/submit.php`** makes the whole trip with the real database. It is separate from the other
tests because it leaves a row behind, which the site's user is not allowed to delete.

## T9 · Dynamic parts

**The fibre line** is an SVG on top of the photo, and it is animated with CSS only. The trick:
`stroke-dasharray: 1` turns the line into a single dash as long as itself, and
`stroke-dashoffset` pushes it out of sight. Bringing the offset back to 0 looks like drawing.

**The trap:** the photo is cropped differently on each screen. The SVG uses the photo's own
coordinates (1600 × 1400) and is cropped the same way: `slice` and `YMax` in the SVG are the
`cover` and `100%` of the photo. If the photo changes, the path has to be drawn again.

**`IntersectionObserver`**, in `animations.js`, is the browser telling us when something enters
the screen. The old way was to listen to every scroll movement and measure, which makes phones
slow. It is used twice: to show the sections and to mark the menu.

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

**Changing a table that already exists.** `schema.sql` creates everything from scratch, so it is
no use once the database exists. Each later change goes in a numbered file in `sql/`, which takes an existing
database from one version to the next. This is called a migration.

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

The package tells search engines not to list the site. Only `--public` removes that, and it refuses
while any text still has a `[PENDING`.

`.htaccess` files are settings for Apache, the server most hosts use. PHP's own server, the one
used while developing, ignores them, so they were tested with a temporary Apache.

On a free host the database has a single user with every permission, not our limited one.

## HTTPS and headers

`index.php` does both before starting the session. A visit over HTTP is answered with a 308 to
HTTPS. 308 and not 301 because it keeps a POST as a POST.

**The trap:** the address to go to is not taken from the `Host` header of the request, which the
visitor writes, but from `company.php`. Otherwise someone could make our site redirect to theirs.

**HSTS** tells the browser to go straight to HTTPS for a year. It is hard to take back: if the
certificate failed, those browsers would not open the site over HTTP.

The headers come from PHP because not every host has the Apache module that `.htaccess` needs.
Images and CSS do not go through PHP, so they get neither the headers nor the redirect.

## The limit of the form: `FormLimit` and `FormAttempt`

Five messages an hour from the same address. Only a form that is about to be saved counts. As in
the login, the attempt is written down **before** counting, so requests sent at the same time see
each other.

If the check itself fails, the message goes through: losing a customer is worse than some spam.
The login does the opposite. The catch is that without the table there is no limit and only the
error log says so.

An IP address is personal data, which is why the privacy policy mentions it.
