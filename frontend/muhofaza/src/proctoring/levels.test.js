import { test } from 'node:test'
import assert from 'node:assert/strict'
import { LEVELS, LEVEL_LABELS, lowerLevels, needsScreen, needsCamera } from './levels.js'

test('lowerLevels returns strictly lower levels, highest first', () => {
  assert.deepEqual(lowerLevels('screen_camera'), ['screen', 'none'])
  assert.deepEqual(lowerLevels('screen'), ['none'])
  assert.deepEqual(lowerLevels('none'), [])
})

test('lowerLevels of unknown level is empty', () => {
  assert.deepEqual(lowerLevels('x'), [])
})

test('needsScreen / needsCamera', () => {
  assert.equal(needsScreen('none'), false)
  assert.equal(needsScreen('screen'), true)
  assert.equal(needsScreen('screen_camera'), true)
  assert.equal(needsCamera('screen'), false)
  assert.equal(needsCamera('screen_camera'), true)
  assert.equal(needsCamera('none'), false)
})

test('every level has a label', () => {
  assert.deepEqual(LEVELS, ['none', 'screen', 'screen_camera'])
  assert.equal(LEVEL_LABELS.none, "Yo'q")
  assert.equal(LEVEL_LABELS.screen, 'Ekran')
  assert.equal(LEVEL_LABELS.screen_camera, 'Ekran va kamera')
})
