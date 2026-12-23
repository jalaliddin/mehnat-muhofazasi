import { test } from 'node:test'
import assert from 'node:assert/strict'
import { EVENT_LABELS, TRIGGER_LABELS } from './labels.js'

const CLIENT_EVENT_TYPES = [
  'tab_hidden', 'window_blur', 'fullscreen_exit', 'screen_share_ended', 'camera_ended',
  'face_missing', 'multiple_faces', 'second_monitor', 'copy_attempt', 'detector_unavailable',
]
const SERVER_EVENT_TYPES = ['resumed', 'device_changed', 'ip_changed', 'proctoring_lowered']

test('every client and server event type has a label', () => {
  for (const type of [...CLIENT_EVENT_TYPES, ...SERVER_EVENT_TYPES]) {
    assert.ok(EVENT_LABELS[type], type)
  }
})

test('every snapshot trigger has a label', () => {
  for (const trigger of ['selfie', 'periodic', 'event', 'blur']) {
    assert.ok(TRIGGER_LABELS[trigger], trigger)
  }
})
