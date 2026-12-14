// PreToolUse hook for the agents in .claude/agents/. Limits what each one can
// write or run.
//
//   node guard.mjs edit  "pattern=effect" ...
//   node guard.mjs shell "pattern=effect" ...
//
// Arguments are written by hand in each agent's header. The last matching rule
// wins, and "*" matches everything. Effects: allow, ask, deny. If nothing matches,
// the hook stays silent and Claude Code's normal permission flow decides.
//
// In shell mode, an `allow` on a chained command (; && || | ` $( > <) drops to
// `ask`, so "npm test; rm -rf x" cannot slip through "npm test*". A `deny` is
// checked against every part of the command.

import { dirname, join, relative, isAbsolute } from 'node:path'
import { fileURLToPath } from 'node:url'

const root = join(dirname(fileURLToPath(import.meta.url)), '..', '..')
const [mode, ...rawRules] = process.argv.slice(2)
const rules = rawRules.map((r) => {
  const i = r.lastIndexOf('=')
  return { pattern: r.slice(0, i), effect: r.slice(i + 1) }
})

function toRegex(pattern, crossSlashes) {
  if (pattern === '*') return /^.*$/s
  let re = ''
  for (let i = 0; i < pattern.length; i++) {
    const c = pattern[i]
    if (c === '*' && pattern[i + 1] === '*') { re += '.*'; i++ }
    else if (c === '*') re += crossSlashes ? '.*' : '[^/]*'
    else re += c.replace(/[.+?^${}()|[\]\\]/g, '\\$&')
  }
  return new RegExp(`^${re}$`, 'is')
}

function decide(text, crossSlashes) {
  let match = null
  for (const r of rules) {
    if (toRegex(r.pattern, crossSlashes).test(text)) match = r
  }
  return match
}

function respond(effect, reason) {
  process.stdout.write(JSON.stringify({
    hookSpecificOutput: {
      hookEventName: 'PreToolUse',
      permissionDecision: effect,
      permissionDecisionReason: reason,
    },
  }))
  process.exit(0)
}

let input = ''
process.stdin.setEncoding('utf8')
process.stdin.on('data', (d) => { input += d })
process.stdin.on('end', () => {
  let data
  try { data = JSON.parse(input) } catch { respond('deny', 'guard: unreadable input') }
  const ti = data.tool_input ?? {}

  if (mode === 'edit') {
    const path = ti.file_path ?? ti.notebook_path
    if (!path) respond('deny', 'guard: write without a path')
    const abs = isAbsolute(path) ? path : join(data.cwd ?? root, path)
    let rel = relative(root, abs).replace(/\\/g, '/')
    // Outside the project only "*" may match, never an inner pattern
    if (rel.startsWith('..') || isAbsolute(rel)) rel = '\u0000' + rel
    const d = decide(rel, false)
    if (!d) process.exit(0)
    respond(d.effect, `edit ${rel.replace('\u0000', '')}: ${d.effect} by "${d.pattern}"`)
  }

  if (mode === 'shell') {
    const cmd = String(ti.command ?? '').trim()
    const parts = cmd.split(/\r?\n|;|&&|\|\||\|/).map((t) => t.trim()).filter(Boolean)
    for (const t of [cmd, ...parts]) {
      const d = decide(t, true)
      if (d?.effect === 'deny') respond('deny', `shell "${t}": deny by "${d.pattern}"`)
    }
    const d = decide(cmd, true)
    if (!d) process.exit(0)
    if (d.effect === 'allow' && d.pattern !== '*') {
      const rest = cmd.slice(d.pattern.split('*')[0].length)
      if (/[;&|`<>\n]|\$\(/.test(rest)) {
        respond('ask', `shell "${cmd}": matches "${d.pattern}" but is chained`)
      }
    }
    respond(d.effect, `shell "${cmd}": ${d.effect} by "${d.pattern}"`)
  }

  respond('deny', `guard: unknown mode "${mode}"`)
})
