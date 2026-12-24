// Draws the charts of the summary as SVG, with the figures that the server gives as JSON.
// The tables of the page are already there: if this fails, nothing is lost.

import { barWidth } from './bars.js'

const summary = document.querySelector('.summary')
const WIDTH = 266 // the narrowest card, so the text is never shrunk
const ROW = 40

// textContent and setAttribute only: nothing from the server is read as HTML
function draw(name, attributes, text) {
  const node = document.createElementNS('http://www.w3.org/2000/svg', name)
  for (const [key, value] of Object.entries(attributes)) node.setAttribute(key, value)
  if (text !== undefined) node.textContent = text
  return node
}

// Hidden from screen readers, which read the table that stays behind it
function chart({ rows }) {
  const max = Math.max(...rows.map((row) => row.value))
  const svg = draw('svg', {
    class: 'chart', viewBox: `0 0 ${WIDTH} ${rows.length * ROW}`, 'aria-hidden': 'true',
  })
  rows.forEach((row, i) => {
    const top = i * ROW
    svg.append(
      draw('text', { x: 0, y: top + 14 }, row.label),
      // 40: room for the figure after the longest bar
      draw('rect', { x: 0, y: top + 20, height: 14, rx: 3, width: barWidth(row.value, max, WIDTH - 40) }),
      draw('text', { x: barWidth(row.value, max, WIDTH - 40) + 8, y: top + 32 }, row.value),
    )
  })
  return svg
}

function say(text) {
  for (const box of summary.querySelectorAll('[data-chart]')) box.textContent = text
}

async function load() {
  say(summary.dataset.loading)
  try {
    const response = await fetch(summary.dataset.source, { headers: { Accept: 'application/json' } })
    if (!response.ok) throw new Error(`status ${response.status}`)
    const { charts } = await response.json()
    for (const data of charts) {
      const box = summary.querySelector(`[data-chart="${data.id}"]`)
      if (data.rows.some((row) => row.value > 0)) {
        box.replaceChildren(chart(data))
        // Out of sight but not gone: it is how the chart is read without seeing it
        box.nextElementSibling.classList.add('visually-hidden')
      } else {
        box.textContent = summary.dataset.empty
      }
    }
  } catch {
    say(summary.dataset.error)
  }
}

if (summary) load()
