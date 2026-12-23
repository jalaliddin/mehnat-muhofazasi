import { test } from 'node:test'
import assert from 'node:assert/strict'
import { cameraSnapshotDelay, curtainState, errorReason } from './rules.js'

test('cameraSnapshotDelay stays within 45–60 s', () => {
  assert.equal(cameraSnapshotDelay(() => 0), 45000)
  assert.equal(cameraSnapshotDelay(() => 0.5), 52500)
  assert.equal(cameraSnapshotDelay(() => 0.999999999), 60000)
  for (let i = 0; i < 200; i++) {
    const ms = cameraSnapshotDelay()
    assert.ok(Number.isInteger(ms) && ms >= 45000 && ms <= 60000, String(ms))
  }
})

test('curtainState is null when everything needed works', () => {
  assert.equal(curtainState('screen_camera', { camera: true, screen: true, fullscreen: true }), null)
  assert.equal(curtainState('screen', { camera: false, screen: true, fullscreen: true }), null)
  assert.equal(curtainState('none', { camera: false, screen: false, fullscreen: false }), null)
})

test('curtainState lists missing reasons in camera, screen, fullscreen order', () => {
  assert.deepEqual(
    curtainState('screen_camera', { camera: false, screen: false, fullscreen: false }),
    { reasons: ['camera', 'screen', 'fullscreen'] },
  )
  assert.deepEqual(curtainState('screen_camera', { camera: false, screen: true, fullscreen: true }), { reasons: ['camera'] })
  assert.deepEqual(curtainState('screen_camera', { camera: true, screen: true, fullscreen: false }), { reasons: ['fullscreen'] })
})

test('curtainState drops the camera reason below screen_camera', () => {
  assert.deepEqual(
    curtainState('screen', { camera: false, screen: false, fullscreen: false }),
    { reasons: ['screen', 'fullscreen'] },
  )
})

test('curtainState of an unknown level asks for nothing', () => {
  assert.equal(curtainState(undefined, { camera: false, screen: false, fullscreen: false }), null)
})

test('errorReason trims the message and caps its length', () => {
  assert.equal(errorReason(new Error('  wasm failed \n')), 'wasm failed')
  assert.equal(errorReason('plain text'), 'plain text')
  assert.equal(errorReason(new Error('x'.repeat(500))).length, 200)
  assert.equal(errorReason(null), 'unknown')
  assert.equal(errorReason(new Error('   ')), 'unknown')
})
