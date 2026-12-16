# 002 · The code explained

In the order it runs. To try it: `http://localhost:8000/es/panel`.

## The door: `PrivateController` and `PanelController`

`index.php` creates the controller and then calls its method. The panel checks the session in the
**constructor**, so it always runs before any page. If each method had to check it, the day one
is added and the check is forgotten, that page would be open to everybody. A test visits every
panel address without a session to make sure.

`PrivateController` also does what the login and the panel share: telling the browser not to
keep copies, and catching any failure without showing technical details.

## The password: `tools/panel-password.php` and `Auth`

**A hash is not encryption.** It cannot be turned back into the password. `password_verify()`
repeats the calculation with what was typed and compares. It is slow on purpose: it does not matter
for one login, but it does for someone trying millions.

**The order of the attempts.** The attempt is written down *before* checking the password. If it
were afterwards, a hundred requests sent at the same time would all find the counter at zero.
This is called a race condition.

**Session fixation.** `session_regenerate_id(true)` changes the session number at login. If someone
had managed to give the owner a number they already knew, it would be of no use.

The session also keeps a mark made from the hash. When the password changes, the mark no longer
matches and every open session closes.

## The list: `ContactRequest::page()`

`LIMIT` only accepts numbers, and `execute([...])` sends everything as text. That is why those two
values go with `bindValue(..., PDO::PARAM_INT)`.

The whole row can be clicked, but there is only one link: its `::after` covers the row. A screen
reader reads one link per message, not five.

## The message

**The `mailto:` trap.** `a?bcc=b@example.com` passes as an email address, but in a link it means
"write to *a* with a hidden copy to *b*". `emailHref()` encodes the `?`. `e()` is not enough here:
it protects the HTML, not what the link means.

**Time.** The host's clock is in another country. The database now always works in UTC, and
`londonTime()` converts when showing, with summer time included.

## Changing and deleting

They are always POST with the CSRF token. The delete link only opens a page that asks: some
browsers open links in advance, and a link that deleted would do it without anyone clicking.

**Long names on a phone.** A company name typed without spaces is one long word, and on the delete
page it made the whole page scroll sideways. `overflow-wrap: anywhere` on `.panel-main` lets the
browser break it, and everything inside the panel inherits it. `break-word` looks the same but is
not enough inside a grid or a flex row: only `anywhere` also lets those shrink.

In the local database, the user of the site can only change the `status` column:
`GRANT UPDATE (status)`. Permissions can be given column by column. On the free host there is a
single user with every permission.

## Tests

`tests/panel.test.php` needs no database. `tests/submit.php` makes the whole trip against the real
one: sends a message, logs in, changes it, deletes it and tries to get in without permission. It
uses a password of its own, so it does not need the real one, and leaves no rows.
