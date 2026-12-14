// Opens and closes the mobile menu. On wide screens the button is hidden by the CSS.

const toggle = document.querySelector('.site-header__toggle')
const nav = document.getElementById('site-nav')

function setOpen(open) {
  nav.classList.toggle('is-open', open)
  // Screen readers announce "expanded" or "collapsed" from this attribute
  toggle.setAttribute('aria-expanded', String(open))
}

toggle.addEventListener('click', () => {
  setOpen(toggle.getAttribute('aria-expanded') === 'false')
})

nav.addEventListener('click', (event) => {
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
