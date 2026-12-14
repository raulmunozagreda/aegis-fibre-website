// Dynamic parts of the home page. Nothing here is needed to read it or to use the form.

// 1. Sections that appear as they are reached -----------------------------

const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches

if (!calm) {
  const appearing = new IntersectionObserver((entries) => {
    for (const entry of entries) {
      if (!entry.isIntersecting) continue
      entry.target.classList.remove('is-waiting')
      appearing.unobserve(entry.target) // only the first time
    }
  }, { rootMargin: '0px 0px -10% 0px' })

  for (const block of document.querySelectorAll('.service, .section > h2, .section > .lead, .contact > *')) {
    // What is already on screen is left alone: hiding it now would be a flash
    if (block.getBoundingClientRect().top < window.innerHeight) continue
    // The class is added here and not in the HTML: if this file fails, nothing stays hidden
    block.classList.add('can-appear', 'is-waiting')
    appearing.observe(block)
  }
}

// 2. The menu marks the section being viewed --------------------------------

const links = new Map()
for (const link of document.querySelectorAll('.site-nav a[href*="#"]')) {
  const section = document.querySelector(link.hash)
  if (section) links.set(section, link)
}

// The margins leave a thin strip near the middle of the screen. The section that crosses it
// is the current one, so there is never more than one.
const viewing = new IntersectionObserver((entries) => {
  for (const { target, isIntersecting } of entries) {
    if (isIntersecting) links.get(target).setAttribute('aria-current', 'location')
    else links.get(target).removeAttribute('aria-current')
  }
}, { rootMargin: '-45% 0px -54% 0px' })

links.forEach((_, section) => viewing.observe(section))
