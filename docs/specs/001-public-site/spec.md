# 001 · Public site and contact form

**State:** approved by the user on 14/12/2026. Changed the same day with their answers: the
customers are fibre contractors, there are no quotes, and the form is a contact form.

## Why

So that a fibre contractor looking for a team sees that the company does the work it needs and
gets in touch. Every message is stored in the database. The company does not work for households.

## Requirements

**R1 · Home page.** Explains what the company does and leads to the form.
- [ ] At 375 px, the "Contact us" button is visible without scrolling.
- [ ] The phone number is a `tel:` link that starts the call on a mobile.

**R13 · About us.** Who the company is, after the first screen (asked by the user, 14/12/2026).
- [ ] Every fact comes from the user or from the company register. No years, figures, projects or
      certificates until they are given.

**R2 · Services.** Three: plans, TRR and A55 · cabling, blowing and splicing · installations for the
contractor's customers, in homes and businesses.
- [ ] Each one explains what it includes and has a button that opens the form with that
      service already selected.

**R3 · Form.** Company, name, phone, email, type of work and message (optional). The type of work
is one of the three services, or several of them.
- [ ] A valid submission creates one row in the database, with its date and status `new`.
- [ ] A confirmation is shown afterwards, and reloading the page does not send it again.

**R4 · Server-side errors.** This is the validation that counts: the browser one can be
skipped.
- [ ] Without a required field nothing is stored, and the error appears next to its field.
- [ ] When there are errors, what the user had typed is still there.
- [ ] A type of work that is not on the list is rejected.
- [ ] If the database fails, a normal message with the phone number is shown, with no
      technical details.

**R5 · Protection.**
- [ ] Without a valid CSRF token, the submission is rejected.
- [ ] An invisible trap field discards submissions from simple bots.
- [ ] `<script>` typed into a field is shown as text and does not run.

**R6 · Privacy.**
- [ ] It cannot be sent without accepting the privacy policy, and the box is not pre-ticked.
- [ ] There are legal information and privacy pages, linked from every page.
- [ ] The legal information has room for what a UK Ltd must show: legal name, registration
      number, place of registration and registered office.

**R7 · Always-visible menu.** Fixed top bar with the logo, About us, Services, How we work, the language,
the phone and the "Contact us" button, which leads to the contact section.
- [ ] It stays visible while scrolling, on every page.
- [ ] Clicking a link scrolls to its section, and the bar does not cover the heading.
- [ ] At 375 px the links fold into a menu button; the phone and "Contact us" stay visible.
- [ ] The mobile menu can also be opened and closed with the keyboard, and closes when a link
      is chosen.

**R8 · Contact.** Section at the end of the home page, reached from the menu: phone, email,
working area and the form.
- [ ] Phone and email can be clicked (`tel:` and `mailto:`).

**R9 · Dynamic page with JS.** No libraries.
- [ ] On the home page, the bands of the shield slide in from under the navy. (They replace the
      fibre line drawn over the photo, which the user did not like, 14/12/2026.)
- [ ] Sections appear smoothly as they are reached.
- [ ] The menu marks the section being viewed.
- [ ] With JS disabled, all the content can be read and the form can be sent.
- [ ] With "reduce motion" on in the system, there are no animations.

**R10 · English and Spanish.** English at `/`, Spanish at `/es`.
- [ ] The language switch is in the menu and leads to the same page in the other language.
- [ ] Texts, form errors, confirmation and legal pages exist in both.
- [ ] A test fails if a text exists in one language and not in the other.
- [ ] Every page states its language and its version in the other, for search engines.

**R11 · Photos.** From stock sites with a licence that is free for commercial use, until there
are the company's own.
- [ ] The author, link and licence of every photo are written down.
- [ ] No text suggests that they show the company's work, team or customers.
- [ ] All of them are stored on the site, not linked from another page.

**R12 · Live validation with JS.** The user sees what is wrong while filling in the form.
- [ ] What is already wrong is flagged while typing: letters in the phone, text too long.
- [ ] What may be unfinished is flagged on leaving the field: incomplete email, short phone,
      empty required field.
- [ ] The error goes away as soon as it is fixed, and the field is marked as correct.
- [ ] The message says how to fix it, in the page's language, and does not rely on colour
      alone.
- [ ] Submitting with errors does not send, and the cursor goes to the first wrong field.
- [ ] A screen reader reads the error of each field.
- [ ] JS and the server accept and reject the same things.

**R14 · HTTPS and headers** (asked by the user, 16/12/2026).
- [ ] A visit without HTTPS is sent to HTTPS, at the host written in `company.php`, except with
      PHP's own server.
- [ ] Over HTTPS, pages send HSTS.
- [ ] Every page sends from PHP headers that stop framing and type guessing, and limit the
      referrer.

**R15 · Limit of the form** (asked by the user, 16/12/2026).
- [ ] At most 5 messages an hour from the same connection. The next one is not stored and the
      phone number is shown.
- [ ] Forms with mistakes do not count, and the privacy policy says the address is kept.

## Out of scope

Quotes, and anything aimed at households.

Detailing how the company works step by step: the user wants it only mentioned (14/12/2026).

Login and panel (next spec), email notifications, online prices, blog and putting the site on
a host. Until there is a panel, messages are read in Workbench.

## Details pending from the user

- Country, cookie and logs of the host (InfinityFree), only if the site is published
- Own photos, to replace the stock ones
