import { test } from 'node:test'
import assert from 'node:assert/strict'
import { getDeviceId } from './deviceId.js'

const fakeStorage = () => {
  const data = {}
  return { getItem: k => (k in data ? data[k] : null), setItem: (k, v) => { data[k] = v }, data }
}

test('same storage returns the same id, stored under mm_device_id', () => {
  const s = fakeStorage()
  const a = getDeviceId(s)
  assert.equal(getDeviceId(s), a)
  assert.equal(s.data.mm_device_id, a)
})

test('a new storage gets a different id', () => {
  assert.notEqual(getDeviceId(fakeStorage()), getDeviceId(fakeStorage()))
})

test('works when crypto.randomUUID is unavailable (insecure context)', () => {
  const original = globalThis.crypto.randomUUID
  Object.defineProperty(globalThis.crypto, 'randomUUID', { value: undefined, configurable: true, writable: true })
  try {
    const s = fakeStorage()
    const a = getDeviceId(s)
    assert.match(a, /^[0-9a-f]{32}$/)
    assert.equal(getDeviceId(s), a)
    assert.notEqual(getDeviceId(fakeStorage()), a)
  } finally {
    Object.defineProperty(globalThis.crypto, 'randomUUID', { value: original, configurable: true, writable: true })
  }
})
