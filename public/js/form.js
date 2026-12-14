// Live messages of the contact form.

import { errorFor, isShownWhileTyping } from './validation.js'

const form = document.getElementById('form')
const button = form.querySelector('button[type="submit"]')
const messages = JSON.parse(form.dataset.messages)
const fields = ['company', 'name', 'phone', 'email', 'service', 'message', 'privacy']
  .map((name) => form.elements[name])
const visited = new Set() // fields the user has already left

// Turns off the browser's own messages, which would appear on top of ours
form.noValidate = true

function valueOf(field) {
  if (field.type === 'checkbox') return field.checked ? field.value : ''
  return field.value
}

// Paints the state of a field. Returns true if it is right.
function check(field) {
  const error = errorFor(field.name, valueOf(field))
  const show = error !== null && (visited.has(field) || isShownWhileTyping(error))
  const box = field.closest('.field')
  const text = document.getElementById(`${field.name}-error`)
  const message = show ? messages[error] : ''

  box.classList.toggle('is-wrong', show)
  box.classList.toggle('is-right', error === null && valueOf(field).trim() !== '')
  field.setAttribute('aria-invalid', String(show))
  // Writing the same text again would make screen readers repeat it on every key
  if (text.textContent !== message) text.textContent = message
  return error === null
}

// Leaving a field can show its error and move the form down. If that happens between pressing
// the mouse and releasing it, the button is no longer under the pointer and the click is lost.
// So while the mouse is down, the fields wait here.
let pressing = false
const waiting = new Set()

function leave(field) {
  visited.add(field)
  check(field)
}

function release() {
  pressing = false
  // setTimeout lets the click happen first
  setTimeout(() => {
    waiting.forEach(leave)
    waiting.clear()
  })
}

document.addEventListener('mousedown', () => { pressing = true }, true)
document.addEventListener('mouseup', release, true)
document.addEventListener('dragend', release, true) // a drag ends without mouseup

for (const field of fields) {
  // What PHP marked as wrong stays marked until it is fixed
  if (field.getAttribute('aria-invalid') === 'true') visited.add(field)

  field.addEventListener('input', () => check(field))
  field.addEventListener('blur', () => {
    if (pressing) waiting.add(field)
    else leave(field)
  })
}

form.addEventListener('submit', (event) => {
  fields.forEach((field) => visited.add(field))
  const wrong = fields.filter((field) => !check(field))
  if (wrong.length > 0) {
    event.preventDefault()
    wrong[0].focus()
    return
  }
  button.disabled = true // a double click would send the request twice
})

// Coming back with the browser's Back button can restore the page with the button off
window.addEventListener('pageshow', () => { button.disabled = false })

// After an error from PHP, go to the first wrong field. It waits for the page to load because
// the #form in the address takes the focus away while loading.
const firstWrong = fields.find((field) => visited.has(field))
if (firstWrong) window.addEventListener('load', () => setTimeout(() => firstWrong.focus()))
