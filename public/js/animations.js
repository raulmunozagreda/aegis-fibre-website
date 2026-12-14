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

  for (const block of document.querySelectorAll('.service__text, .services > h2, .section > h2, .eyebrow, .about > *, .section > .lead, .contact > *')) {
    // What is already on screen is left alone: hiding it now would be a flash
    if (block.getBoundingClientRect().top < window.innerHeight) continue
    // The class is added here and not in the HTML: if this file fails, nothing stays hidden
    block.classList.add('can-appear', 'is-waiting')
    appearing.observe(block)
  }
}

// 2. The menu marks the section being viewed --------------------------------

const links = new Map()
for (const link of document.querySelectorAll('.site-header a[href*="#"]')) {
  const section = document.querySelector(link.hash)
  if (section) links.set(section, link)
}

// The current section is the last one whose top has gone above a line near the top of the
// window. The end of the page is a special case: on tall windows the last section never gets
// that far up.
function markCurrent() {
  const line = Math.min(window.innerHeight * 0.3, 300)
  const atEnd = window.scrollY > 0 && window.scrollY + window.innerHeight >= document.documentElement.scrollHeight - 2
  const sections = [...links.keys()]
  const current = atEnd ? sections.at(-1) : sections.findLast((section) => section.getBoundingClientRect().top <= line)
  links.forEach((link, section) => {
    if (section === current) link.setAttribute('aria-current', 'location')
    else link.removeAttribute('aria-current')
  })
}

if (links.size > 0) {
  window.addEventListener('scroll', markCurrent, { passive: true })
  window.addEventListener('resize', markCurrent)
  markCurrent()
}
