// Stop hook. If any project file is newer than STATUS.md, ask Claude to update it
// before finishing. Insists only once per turn.

import { existsSync, readdirSync, statSync } from 'node:fs'
import { dirname, join, relative } from 'node:path'
import { fileURLToPath } from 'node:url'

const root = join(dirname(fileURLToPath(import.meta.url)), '..', '..')
const WATCHED = ['app', 'public', 'sql', 'config', 'tests', 'docs']

function* files(dir) {
  if (!existsSync(dir)) return
  for (const f of readdirSync(dir, { withFileTypes: true })) {
    const path = join(dir, f.name)
    if (f.isDirectory()) yield* files(path)
    else yield path
  }
}

let input = ''
process.stdin.setEncoding('utf8')
process.stdin.on('data', (d) => { input += d })
process.stdin.on('end', () => {
  let data = {}
  try { data = JSON.parse(input) } catch { /* no data: check anyway */ }
  if (data.stop_hook_active) return

  const status = join(root, 'STATUS.md')
  const limit = existsSync(status) ? statSync(status).mtimeMs : 0
  const newer = WATCHED
    .flatMap((d) => [...files(join(root, d))])
    .filter((f) => statSync(f).mtimeMs > limit)
    .map((f) => relative(root, f).replace(/\\/g, '/'))
  if (newer.length === 0) return

  process.stdout.write(JSON.stringify({
    decision: 'block',
    reason: `STATUS.md is out of date. Changed after it: ${newer.slice(0, 8).join(', ')}. ` +
      'Update it (Now, Pending, Log) and finish.',
  }))
})
