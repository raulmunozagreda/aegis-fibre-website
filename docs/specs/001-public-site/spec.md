# 001 · Public site and contact form

**State:** approved by the user on 14/12/2026. Changed the same day with their answers: the
customers are fibre contractors, there are no quotes, and the form is a contact form. R13 was
asked for on 14/12/2026, and R14 and R15 on 16/12/2026.

Updated on 16/12/2026 to match what was built. The text added in this update, R16 included, has
not been approved by the user.

## Why

So that a fibre contractor looking for a team sees that the company does the work it needs and
gets in touch. Every message is stored in the database. The company does not work for households.

## Requirements

**R1 · Home page.** Explains what the company does and leads to the form.
- [x] At 375 px, the "Contact us" button is visible without scrolling.
- [x] The phone number is a `tel:` link that starts the call on a mobile.

**R13 · About us.** Who the company is, after the first screen (asked by the user, 14/12/2026).
- [x] It comes after the first screen, in both languages, and the menu leads to it.
- [x] Every fact comes from the user or from the company register. No years, figures, projects or
      certificates until they are given.

**R2 · Services.** Three: plans, TRR and A55 · cabling, blowing and splicing · installations for the
contractor's customers, in homes and businesses.
- [x] Each one explains what it includes and has a button that opens the form with that
      service already selected.

**R3 · Form.** Company, name, phone, email, type of work and message (optional). The type of work
is one of the three services, or several of them.
- [x] A valid submission creates one row in the database, with its date and status `new`.
- [x] A confirmation is shown afterwards, and reloading the page does not send it again.

**R4 · Server-side errors.** This is the validation that counts: the browser one can be
skipped.
- [x] Without a required field nothing is stored, and the error appears next to its field.
- [x] When there are errors, what the user had typed is still there.
- [x] A type of work that is not on the list is rejected.
- [x] A submission too big to be received gets a notice that says so.
- [x] If the database fails, a normal message with the phone number is shown, with no
      technical details.

**R5 · Protection.**
- [x] Without a valid CSRF token, the submission is rejected.
- [x] A form rejected for that reason keeps what was typed and asks to send it again.
- [x] An invisible trap field discards submissions from simple bots.
- [x] `<script>` typed into a field is shown as text and does not run.

**R6 · Privacy.**
- [x] It cannot be sent without accepting the privacy policy, and the box is not pre-ticked.
- [x] There are legal information and privacy pages, linked from every public page.
- [x] The legal information has room for what a UK Ltd must show: legal name, registration
      number, place of registration and registered office.

**R7 · Always-visible menu.** Fixed top bar with the logo, About us, Services, How we work, the language,
the phone and the "Contact us" button, which leads to the contact section.
- [x] It stays visible while scrolling, on every public page.
- [x] Clicking a link scrolls to its section, and the bar does not cover the heading.
- [x] At 375 px the links fold into a menu button; the phone and "Contact us" stay visible.
- [x] The mobile menu can also be opened and closed with the keyboard, and closes when a link
      is chosen.

**R8 · Contact.** Section at the end of the home page, reached from the menu: phone, email,
working area and the form.
- [x] Phone and email can be clicked (`tel:` and `mailto:`).

**R9 · Dynamic page with JS.** No libraries.
- [x] On the home page, the bands of the shield slide in from under the navy. (They replace the
      fibre line first drawn over the photo, 14/12/2026.)
- [x] Sections appear smoothly as they are reached.
- [x] The menu marks the section being viewed.
- [x] With JS disabled, all the content can be read and the form can be sent.
- [x] With "reduce motion" on in the system, there are no animations.

**R10 · English and Spanish.** English at `/`, Spanish at `/es`.
- [x] The language switch is in the menu and leads to the same page in the other language.
- [x] Texts, form errors, confirmation and legal pages exist in both.
- [x] A test fails if a text exists in one language and not in the other.
- [x] Every public page states its language and its version in the other, for search engines.
- [x] An address that does not exist gives a "not found" page, in the language of the address.

**R11 · Photos.** Photos by others, with a licence that is free for commercial use, until there
are the company's own.
- [x] The author, link and licence of every photo are written down.
- [x] Where a licence asks for it, they are also shown on the legal information page.
- [x] No text suggests that they show the company's work, team or customers.
- [x] All of them are stored on the site, not linked from another page.

**R12 · Live validation with JS.** The user sees what is wrong while filling in the form.
- [x] What is already wrong is flagged while typing: letters in the phone, text too long.
- [x] What may be unfinished is flagged on leaving the field: incomplete email, short phone,
      empty required field.
- [x] The error goes away as soon as it is fixed, and the field is marked as correct.
- [x] The message says how to fix it, in the page's language, and does not rely on colour
      alone.
- [x] Submitting with errors does not send, and the cursor goes to the first wrong field.
- [x] A screen reader reads the error of each field. (Checked in Chrome's accessibility tree:
      each field is exposed as invalid, with its message. Not tried with a screen reader.)
- [x] JS and the server accept and reject the same things.

**R14 · HTTPS and headers** (asked by the user, 16/12/2026).
- [x] A visit without HTTPS is sent to HTTPS, at the site's own address as set for the company,
      never at the one the visit asks for. Not with PHP's own server, used while developing.
- [x] Over HTTPS, pages send HSTS.
- [x] Every page sends headers that stop framing and type guessing, and limit the referrer,
      whether or not the host adds them.

**R15 · Limit of the form** (asked by the user, 16/12/2026).
- [x] At most 5 messages an hour from the same connection. The next one is not stored and the
      phone number is shown.
- [x] Forms with mistakes do not count, and the privacy policy says the address is kept.
- [x] If the check itself cannot run, the message is still received.

**R16 · Test version.** The site can be uploaded to a host to try it, without publishing it.
- [x] Only the public part can be reached from the browser, not the code or the settings.
- [x] Search engines are told not to list it, unless it is prepared as public.
- [x] It cannot be prepared as public while a text of the site is marked as pending.
- [x] No password goes in what is prepared for the upload.

## Out of scope

Quotes, and anything aimed at households.

Detailing how the company works step by step: it is only mentioned (14/12/2026).

Email notifications, online prices and a blog.

Publishing the site: for now there is only a test version (R16).

Reading and managing the messages from the site is spec 002, the private panel.

## Details pending from the user

- [PENDING: country, cookie and logs of the host, only if the site is published]
- [PENDING: own photos, to replace the ones in use]
- [PENDING: facts for "About us": since when, people in the team, projects and areas done, metres
  or installations, certificates and insurance]
- A vector original of the logo, if there is one
