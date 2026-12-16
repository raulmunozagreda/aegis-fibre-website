import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'
import vm from 'node:vm'

const script = readFileSync(new URL('../public/js/menu.js', import.meta.url), 'utf8')

// Just enough of a page for menu.js: elements that know their parent, and clicks that go up
// from the element to the document. No library, so no real browser either.
function element(tag, className, parent) {
  const classes = new Set()
  const attributes = {}
  const listeners = []
  return {
    tag, className, parent, listeners,
    classList: {
      toggle: (name, on) => on ? classes.add(name) : classes.delete(name),
      contains: (name) => classes.has(name),
    },
    getAttribute: (name) => attributes[name],
    setAttribute: (name, value) => { attributes[name] = value },
    addEventListener: (type, listener) => listeners.push({ type, listener }),
    closest(selector) {
      for (let node = this; node; node = node.parent) {
        if (selector === node.tag || selector === `.${node.className}`) return node
      }
      return null
    },
    focus: () => {},
  }
}

// The header of app/views/partials/header.php, with its menu already opened by the button
function openMenu() {
  const document = element('#document', '')
  const header = element('header', 'site-header', document)
  const nav = element('nav', 'site-nav', header)
  const toggle = element('button', 'site-header__toggle', header)
  toggle.setAttribute('aria-expanded', 'false')
  document.getElementById = () => nav
  document.querySelector = (selector) => selector === '.site-header' ? header : toggle
  vm.runInNewContext(script, { document })

  const click = (target) => {
    const event = { target, detail: 1 }
    for (let node = target; node; node = node.parent) {
      node.listeners.filter((l) => l.type === 'click').forEach((l) => l.listener(event))
    }
  }
  click(toggle)
  return { header, nav, toggle, click }
}

test('001 R7: choosing any link of the header closes the mobile menu', () => {
  const links = [['a link of the menu', 'nav'], ['the logo', 'header'], ['the phone', 'header'], ['Contact us', 'header']]
  for (const [name, place] of links) {
    const page = openMenu()
    assert.equal(page.nav.classList.contains('is-open'), true)
    page.click(element('a', '', page[place]))
    assert.equal(page.nav.classList.contains('is-open'), false, name)
    assert.equal(page.toggle.getAttribute('aria-expanded'), 'false', name)
  }
})

test('001 R7: a click in the header that chooses nothing leaves the menu open', () => {
  const page = openMenu()
  page.click(page.nav)
  assert.equal(page.nav.classList.contains('is-open'), true)
})
