import { test } from 'node:test'
import assert from 'node:assert/strict'
import { createEventQueue } from './eventQueue.js'

function setup(opts = {}) {
  const t = { now: 1000 }
  const calls = []
  const q = createEventQueue({
    send: async (body) => {
      calls.push(body)
      return { saved: body.events.length }
    },
    now: () => t.now,
    ...opts,
  })
  return { t, calls, q }
}

test('120 ta hodisa 50, 50, 20 bo\'lib ketadi', async () => {
  const { q, calls } = setup()
  for (let i = 0; i < 120; i++) q.push('tab_hidden')
  await q.flush()
  assert.deepEqual(calls.map((c) => c.events.length), [50, 50, 20])
})

test('age_ms yuborish paytida hisoblanadi', async () => {
  const { q, t, calls } = setup()
  q.push('tab_hidden')
  t.now = 6000
  await q.flush()
  assert.equal(calls[0].events[0].age_ms, 5000)
  assert.deepEqual(calls[0].events[0].meta, {})
})

test('at berilsa age_ms undan hisoblanadi', async () => {
  const { q, t, calls } = setup()
  q.push('window_blur', { duration_ms: 1 }, { at: 500 })
  t.now = 6000
  await q.flush()
  assert.equal(calls[0].events[0].age_ms, 5500)
  assert.equal(calls[0].events[0].type, 'window_blur')
})

test('send rad etilsa flush resolve bo\'ladi, keyingisi qayta yuboradi', async () => {
  let fail = true
  const calls = []
  const { q } = setup({
    send: async (body) => {
      calls.push(body)
      if (fail) throw new Error('500')
      return { saved: body.events.length }
    },
  })
  q.push('a')
  q.push('b')
  await q.flush()
  fail = false
  await q.flush()
  assert.equal(calls.length, 2)
  assert.deepEqual(calls[1].events.map((e) => e.type), ['a', 'b'])
})

test('urgent flush kutmasdan send qiladi', () => {
  const { q, calls } = setup()
  q.push('camera_ended', {}, { urgent: true })
  assert.equal(calls.length, 1)
})

test('javobdagi daraja onLevel ga beriladi', async () => {
  const levels = []
  const { q } = setup({
    send: async () => ({ saved: 1, proctoring: 'screen' }),
    onLevel: (l) => levels.push(l),
  })
  q.push('a')
  await q.flush()
  assert.deepEqual(levels, ['screen'])
})

test('501-chi push eng eskisini tashlaydi', async () => {
  const { q, calls } = setup()
  for (let i = 0; i < 501; i++) q.push('t', { i })
  await q.flush()
  const all = calls.flatMap((c) => c.events)
  assert.equal(all.length, 500)
  assert.equal(all[0].meta.i, 1)
})

test('parallel flush bir hodisani ikki marta yubormaydi', async () => {
  const { q, calls } = setup()
  q.push('a')
  await Promise.all([q.flush(), q.flush()])
  assert.equal(calls.length, 1)
})

test('start/stop: interval flush qiladi, stop oxirgi flush', async () => {
  let fn = null
  let cleared = null
  const { q, calls } = setup({
    setInterval: (f, ms) => { fn = f; assert.equal(ms, 5000); return 7 },
    clearInterval: (id) => { cleared = id },
  })
  q.start()
  q.push('a')
  await fn()
  assert.equal(calls.length, 1)
  q.push('b')
  await q.stop()
  assert.equal(cleared, 7)
  assert.equal(calls.length, 2)
})
