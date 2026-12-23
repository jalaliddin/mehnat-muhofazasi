import { test } from 'node:test'
import assert from 'node:assert/strict'
import { createFaceTracker } from './faceTracker.js'

function setup() {
  const log = []
  const t = createFaceTracker({
    onStart: (type, meta) => log.push(['start', type, meta]),
    onEnd: (type, meta, at) => log.push(['end', type, meta, at]),
  })
  return { t, log }
}

test('0 yuz 5000 ms: hech narsa', () => {
  const { t, log } = setup()
  for (let s = 0; s <= 5000; s += 1000) t.update(0, s)
  assert.deepEqual(log, [])
})

test('6000 ms: onStart bir marta', () => {
  const { t, log } = setup()
  for (let s = 0; s <= 8000; s += 2000) t.update(0, s)
  assert.deepEqual(log, [['start', 'face_missing', {}]])
})

test('10000 ms da yuz qaytsa onEnd', () => {
  const { t, log } = setup()
  for (let s = 0; s < 10000; s += 2000) t.update(0, s)
  t.update(1, 10000)
  assert.deepEqual(log[1], ['end', 'face_missing', { duration_ms: 10000 }, 0])
  assert.equal(log.length, 2)
})

test('4 s yuzsiz, 1 kadr yuz, 4 s yuzsiz: hodisa yo\'q', () => {
  const { t, log } = setup()
  for (let s = 0; s <= 4000; s += 2000) t.update(0, s)
  t.update(1, 6000)
  for (let s = 8000; s <= 12000; s += 2000) t.update(0, s)
  assert.deepEqual(log, [])
})

test('2 yuz 2000 ms: onStart multiple_faces', () => {
  const { t, log } = setup()
  t.update(2, 0)
  t.update(2, 2000)
  assert.deepEqual(log, [['start', 'multiple_faces', { count: 2 }]])
})

test('multiple_faces onEnd da eng ko\'p count', () => {
  const { t, log } = setup()
  t.update(2, 0)
  t.update(3, 2000)
  t.update(2, 4000)
  t.update(1, 6000)
  assert.deepEqual(log[1], ['end', 'multiple_faces', { count: 3, duration_ms: 6000 }, 0])
})

test('ochiq epizodni finish yopadi', () => {
  const { t, log } = setup()
  for (let s = 0; s <= 6000; s += 2000) t.update(0, s)
  t.finish(9000)
  assert.deepEqual(log[1], ['end', 'face_missing', { duration_ms: 9000 }, 0])
})

test('finish boshlanmagan epizodni yozmaydi', () => {
  const { t, log } = setup()
  t.update(0, 0)
  t.update(0, 2000)
  t.finish(3000)
  assert.deepEqual(log, [])
})

test('0 dan 2 yuzga o\'tish bitta seriyani yopib, boshqasini boshlaydi', () => {
  const { t, log } = setup()
  for (let s = 0; s <= 6000; s += 2000) t.update(0, s)
  t.update(2, 8000)
  t.update(2, 10000)
  assert.deepEqual(log.map((l) => l.slice(0, 2)), [
    ['start', 'face_missing'], ['end', 'face_missing'], ['start', 'multiple_faces'],
  ])
  assert.equal(log[1][3], 0)
})
