# 002 · Private panel

**State:** approved by the user on 14/12/2026. Updated on 16/12/2026 to match what was built. The
text added in this update has not been approved by the user.

## Why

So that the owner reads and manages the messages of the contact form from the site itself,
without Workbench or phpMyAdmin. One single user: the owner.

## Requirements

**R1 · Login.** Only a password, because there is only one user.
- [x] Without logging in, no panel page shows anything: all of them lead to the login.
- [x] A wrong password gives one plain message.
- [x] After 5 wrong attempts from the same address, it is blocked for 15 minutes.
- [x] There is a button to log out, and the session closes after 30 minutes without use.
- [x] Changing the password closes the sessions already open.
- [x] While no password has been created, nobody gets in.
- [x] The password is not in git, in a chat or in the database. Only its hash is kept, in a
      server file that is not in git either. The owner creates it with a command, and nobody
      else needs to know it.

**R2 · List of messages.** Newest first: company, name, type of work, date and status.
- [x] It can be filtered by status, and each filter says how many there are.
- [x] New messages stand out, not only by colour.
- [x] With many messages, they are split into pages of 20.
- [x] With no messages, it says so.
- [x] Dates are shown in London time, in summer and in winter.

**R3 · One message.** Everything the contractor sent, with the language to reply in.
- [x] Phone and email can be clicked, to call or write.
- [x] Anything typed in the form is shown as text and never runs.
- [x] The email link cannot add hidden recipients.
- [x] The address of a message that does not exist leads to the list, which says so.

**R4 · Status.** New, contacted or closed.
- [x] It can be changed from the message, and the list shows the change.

**R5 · Delete.** Needed to keep what the privacy policy promises.
- [x] It asks for confirmation first, on a page that says which message it is.
- [x] Messages older than 12 months are marked, so the owner knows they are due. Nothing is
      deleted automatically: a message that became a job may have to be kept.

**R6 · Protection.**
- [x] Every change goes by POST with a CSRF token.
- [x] The panel only works over HTTPS, except on the user's own computer. Since 16/12/2026 the
      whole site does (spec 001, R14).
- [x] Browsers do not keep copies of its pages, and search engines are told not to list them.
- [x] No public page links to it.
- [x] If something fails, a plain page is shown, with no technical details.

**R7 · Use.** For a phone too, in the languages of the rest of the site.
- [x] At 375 px every panel page can be used without scrolling sideways.
- [x] Everything can be done with the keyboard.
- [x] Everything works with JS disabled.
- [x] Every page and notice is in English and Spanish, and switching language keeps the page.

## Out of scope

Several users, recovering the password by email (a new one is made with the command), notices
of new messages, private notes, exporting, replying from the panel, and job sheets.
