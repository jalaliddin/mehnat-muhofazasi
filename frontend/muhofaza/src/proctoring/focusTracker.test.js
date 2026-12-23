import { test } from 'node:test'
import assert from 'node:assert/strict'
import { createFocusTracker } from './focusTracker.js'

function setup() {
  const log = []
  let blurStarts = 0
  const t = createFocusTracker({
    onEvent: (type, meta, at) => log.push([type, meta, at]),
    onBlurStart: () => { blurStarts++ },
  })
  return { t, log, blurStarts: () => blurStarts }
}

test('hidden/visible: tab_hidden', () => {
  const { t, log } = setup()
  t.hidden(0)
  t.visible(3000)
  assert.deepEqual(log, [['tab_hidden', { duration_ms: 3000 }, 0]])
})

test('blur/focus: window_blur', () => {
  const { t, log } = setup()
  t.blur(0)
  t.focus(2000)
  assert.deepEqual(log, [['window_blur', { duration_ms: 2000 }, 0]])
})

test('blur, hidden, visible, focus: faqat tab_hidden', () => {
  const { t, log } = setup()
  t.blur(0)
  t.hidden(100)
  t.visible(900)
  t.focus(1000)
  assert.deepEqual(log, [['tab_hidden', { duration_ms: 800 }, 100]])
})

test('blur onBlurStart ni chaqiradi', () => {
  const { t, blurStarts } = setup()
  t.blur(0)
  assert.equal(blurStarts(), 1)
})

test('focus blursiz hech narsa qilmaydi', () => {
  const { t, log } = setup()
  t.focus(100)
  t.visible(100)
  assert.deepEqual(log, [])
})
