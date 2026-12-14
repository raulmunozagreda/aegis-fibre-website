# 002 · Private panel

**State:** approved by the user on 14/12/2026.

## Why

So that the owner reads and manages the messages of the contact form from the site itself,
without Workbench or phpMyAdmin. One single user: the owner.

## Requirements

**R1 · Login.** Only a password, because there is only one user.
- [ ] Without logging in, no panel page shows anything: all of them lead to the login.
- [ ] A wrong password gives one plain message.
- [ ] After 5 wrong attempts from the same address, it is blocked for 15 minutes.
- [ ] There is a button to log out, and the session closes after 30 minutes without use.
- [ ] The password is not in git, in the chat or in the database: only its hash, in
      `config/panel.php`, which is not in git either. The user creates it with a command and Claude never sees it.

**R2 · List of messages.** Newest first: company, name, type of work, date and status.
- [ ] It can be filtered by status, and each filter says how many there are.
- [ ] New messages stand out, not only by colour.
- [ ] With many messages, they are split into pages of 20.
- [ ] With no messages, it says so.

**R3 · One message.** Everything the contractor sent, with the language to reply in.
- [ ] Phone and email can be clicked, to call or write.
- [ ] Anything typed in the form is shown as text and never runs.

**R4 · Status.** New, contacted or closed.
- [ ] It can be changed from the message, and the list shows the change.

**R5 · Delete.** Needed to keep what the privacy policy promises.
- [ ] It asks for confirmation first, on a page that says which message it is.
- [ ] Messages older than 12 months are marked, so the owner knows they are due. Nothing is
      deleted automatically: a message that became a job may have to be kept.

**R6 · Protection.**
- [ ] Every change goes by POST with a CSRF token.
- [ ] The panel only works over HTTPS, except on the user's own computer.
- [ ] Browsers do not keep copies of its pages, and search engines are told not to list them.
- [ ] No public page links to it.

**R7 · Use.** Works at 375 px, with the keyboard and without JS. English and Spanish, like the
rest of the site.

## Out of scope

Several users, recovering the password by email (a new one is made with the command), notices
of new messages, private notes, exporting, replying from the panel, and job sheets.
