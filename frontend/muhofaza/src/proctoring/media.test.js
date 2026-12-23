import { test } from 'node:test'
import assert from 'node:assert/strict'
import {
  cameraErrorMessage, screenErrorMessage,
  CAMERA_NOT_FOUND, CAMERA_DENIED, CAMERA_FAILED, SCREEN_NOT_MONITOR, SCREEN_DENIED,
} from './media.js'

test('kamera xatolari xabarga aylanadi', () => {
  assert.equal(cameraErrorMessage({ name: 'NotFoundError' }), CAMERA_NOT_FOUND)
  assert.equal(cameraErrorMessage({ name: 'OverconstrainedError' }), CAMERA_NOT_FOUND)
  assert.equal(cameraErrorMessage({ name: 'NotAllowedError' }), CAMERA_DENIED)
  assert.equal(cameraErrorMessage({ name: 'NotReadableError' }), CAMERA_FAILED)
  assert.equal(cameraErrorMessage(null), CAMERA_FAILED)
})

test('ekran xatolari xabarga aylanadi', () => {
  assert.equal(screenErrorMessage(new Error('NOT_MONITOR')), SCREEN_NOT_MONITOR)
  assert.equal(screenErrorMessage({ name: 'NotAllowedError' }), SCREEN_DENIED)
})
