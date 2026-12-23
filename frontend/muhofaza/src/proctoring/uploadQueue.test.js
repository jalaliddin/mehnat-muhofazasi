import { test } from 'node:test'
import assert from 'node:assert/strict'
import { createUploadQueue } from './uploadQueue.js'

const wait = async () => {}
const err = (status) => Object.assign(new Error('x'), { response: { status } })

test('2 marta 500, keyin muvaffaqiyat: 3 chaqiriq', async () => {
  let n = 0
  const q = createUploadQueue({ upload: async () => { if (++n < 3) throw err(500) }, wait })
  q.add({})
  await q.drain()
  assert.equal(n, 3)
})

test('doim 500: 4 chaqiriq, drain resolve', async () => {
  let n = 0
  const q = createUploadQueue({ upload: async () => { n++; throw err(500) }, wait })
  q.add({})
  await q.drain()
  assert.equal(n, 4)
})

test('422 qayta urinilmaydi', async () => {
  let n = 0
  const q = createUploadQueue({ upload: async () => { n++; throw err(422) }, wait })
  q.add({})
  await q.drain()
  assert.equal(n, 1)
})

test('11 ta kutayotgan: birinchisi tashlanadi', async () => {
  const seen = []
  const q = createUploadQueue({ upload: async (i) => { seen.push(i) }, wait })
  for (let i = 1; i <= 11; i++) q.add(i)
  await q.drain()
  assert.equal(seen.length, 10)
  assert.ok(!seen.includes(1))
  assert.deepEqual(seen, [2, 3, 4, 5, 6, 7, 8, 9, 10, 11])
})

test('backoff 1000 * urinish', async () => {
  const waits = []
  const q = createUploadQueue({
    upload: async () => { throw err(500) },
    wait: async (ms) => { waits.push(ms) },
  })
  q.add({})
  await q.drain()
  assert.deepEqual(waits, [1000, 2000, 3000])
})

test('xato ketma-ket yuklashni to\'xtatmaydi', async () => {
  const seen = []
  const q = createUploadQueue({
    upload: async (i) => { seen.push(i); if (i === 1) throw err(422) },
    wait,
  })
  q.add(1)
  q.add(2)
  await q.drain()
  assert.deepEqual(seen, [1, 2])
})
