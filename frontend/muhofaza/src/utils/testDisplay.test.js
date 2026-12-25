import { test } from 'node:test'
import assert from 'node:assert/strict'
import { FONT_SIZES, readPrefs, writePrefs, translate } from './testDisplay.js'

function memoryStorage(values = {}) {
  const data = { ...values }
  return {
    data,
    getItem: key => (key in data ? data[key] : null),
    setItem: (key, value) => {
      data[key] = String(value)
    },
  }
}

test('shrift darajalari', () => {
  assert.deepEqual(FONT_SIZES, [16, 20, 24])
})

test('readPrefs standart', () => {
  assert.deepEqual(readPrefs({ getItem: () => null }), { script: 'latn', fontLevel: 0 })
})

test('readPrefs saqlangan', () => {
  const storage = memoryStorage({ 'test.script': 'cyrl', 'test.fontLevel': '2' })
  assert.deepEqual(readPrefs(storage), { script: 'cyrl', fontLevel: 2 })
})

test("readPrefs noto'g'ri qiymat", () => {
  const storage = memoryStorage({ 'test.script': 'xx', 'test.fontLevel': '7' })
  assert.deepEqual(readPrefs(storage), { script: 'latn', fontLevel: 0 })
})

test('readPrefs storage xato beradi', () => {
  const throwing = {
    getItem: () => {
      throw new Error('SecurityError')
    },
  }
  assert.deepEqual(readPrefs(throwing), { script: 'latn', fontLevel: 0 })
  assert.deepEqual(readPrefs(undefined), { script: 'latn', fontLevel: 0 })
})

test('writePrefs', () => {
  const storage = memoryStorage()
  writePrefs(storage, { script: 'cyrl', fontLevel: 1 })
  assert.equal(storage.data['test.script'], 'cyrl')
  assert.equal(storage.data['test.fontLevel'], '1')
  const throwing = {
    setItem: () => {
      throw new Error('QuotaExceededError')
    },
  }
  assert.doesNotThrow(() => writePrefs(throwing, { script: 'latn', fontLevel: 0 }))
  assert.doesNotThrow(() => writePrefs(undefined, { script: 'latn', fontLevel: 0 }))
})

test('translate', () => {
  assert.equal(translate('latn', 'Testni boshlash'), 'Testni boshlash')
  assert.equal(translate('cyrl', 'Testni boshlash'), 'Тестни бошлаш')
  assert.equal(translate('cyrl', null), '')
  assert.equal(translate('latn', null), '')
})
