// Opens and closes the mobile menu. On wide screens the button is hidden by the CSS.

const toggle = document.querySelector('.site-header__toggle')
const nav = document.getElementById('site-nav')

function setOpen(open) {
  nav.classList.toggle('is-open', open)
  // Screen readers announce "expanded" or "collapsed" from this attribute
  toggle.setAttribute('aria-expanded', String(open))
}

toggle.addEventListener('click', (event) => {
  const open = toggle.getAttribute('aria-expanded') === 'false'
  setOpen(open)
  // The links come before the button in the HTML, so Tab would skip them. detail is 0 when
  // the click comes from the keyboard.
  if (open && event.detail === 0) nav.querySelector('a').focus()
})

// The whole header, not only the menu: "Contact us" is outside it, and the open menu would
// stay over the section it leads to.
document.querySelector('.site-header').addEventListener('click', (event) => {
  if (event.target.closest('a')) setOpen(false)
})

document.addEventListener('click', (event) => {
  if (!event.target.closest('.site-header')) setOpen(false)
})

document.addEventListener('keydown', (event) => {
  if (event.key === 'Escape' && nav.classList.contains('is-open')) {
    setOpen(false)
    // Otherwise the focus would stay on a link that is no longer visible
    toggle.focus()
  }
})
