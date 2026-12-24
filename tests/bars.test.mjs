import assert from 'node:assert/strict'
import test from 'node:test'
import { barWidth } from '../public/js/bars.js'

test('the biggest value takes the whole width and zero has no bar', () => {
  assert.equal(barWidth(10, 10, 280), 280)
  assert.equal(barWidth(5, 10, 280), 140)
  assert.equal(barWidth(0, 10, 280), 0)
  assert.equal(barWidth(1, 1000, 280), 2)
})
