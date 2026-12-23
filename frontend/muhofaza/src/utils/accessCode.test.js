import { test } from 'node:test'
import assert from 'node:assert/strict'
import { normalizeAccessCode, formatAccessCode, isCompleteAccessCode } from './accessCode.js'

test('normalize uppercases and strips spaces and dashes', () => {
  assert.equal(normalizeAccessCode(' k7m4-qp2x '), 'K7M4QP2X')
})

test('format inserts a dash after four characters', () => {
  assert.equal(formatAccessCode('K7M4QP2X'), 'K7M4-QP2X')
  assert.equal(formatAccessCode('K7M'), 'K7M')
  assert.equal(formatAccessCode('K7M4'), 'K7M4')
})

test('complete code is 8 characters from the alphabet', () => {
  assert.equal(isCompleteAccessCode('k7m4-qp2x'), true)
  assert.equal(isCompleteAccessCode('K7M4QP2'), false)
  assert.equal(isCompleteAccessCode('K7M4QP20'), false)
})
