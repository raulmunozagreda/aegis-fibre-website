// Live messages of the quote form.

import { errorFor, isShownWhileTyping } from './validation.js'

const form = document.getElementById('quote')
const button = form.querySelector('button[type="submit"]')
const messages = JSON.parse(form.dataset.messages)
const fields = ['name', 'phone', 'email', 'service', 'location', 'message', 'privacy']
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

for (const field of fields) {
  // What PHP marked as wrong stays marked until it is fixed
  if (field.getAttribute('aria-invalid') === 'true') visited.add(field)

  field.addEventListener('input', () => check(field))
  field.addEventListener('blur', () => {
    visited.add(field)
    check(field)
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

fields.find((field) => visited.has(field))?.focus()
