import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'
import { errorFor, isShownWhileTyping } from '../public/js/validation.js'

const cases = JSON.parse(readFileSync(new URL('form-cases.json', import.meta.url), 'utf8'))

for (const [field, list] of Object.entries(cases)) {
  test(`JS accepts and rejects the shared cases of "${field}"`, () => {
    for (const { value, repeat = 1, error } of list) {
      assert.equal(errorFor(field, value.repeat(repeat)), error, JSON.stringify(value) + ` × ${repeat}`)
    }
  })
}

test('only what typing more cannot fix is shown while typing', () => {
  assert.equal(isShownWhileTyping('phone_chars'), true)
  assert.equal(isShownWhileTyping('message_long'), true)
  assert.equal(isShownWhileTyping('phone_short'), false)
  assert.equal(isShownWhileTyping('email_invalid'), false)
  assert.equal(isShownWhileTyping('name_required'), false)
})
