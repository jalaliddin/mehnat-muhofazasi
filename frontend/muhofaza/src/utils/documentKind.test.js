import { test } from 'node:test'
import assert from 'node:assert/strict'
import { KIND_OPTIONS, GRADE_OPTIONS, kindNoun, kindTitle, kindPossessive, kindFilePrefix } from './documentKind.js'

test('kindNoun: known and missing kind', () => {
  assert.equal(kindNoun('guvohnoma'), 'guvohnoma')
  assert.equal(kindNoun('certificate'), 'sertifikat')
  assert.equal(kindNoun(undefined), 'sertifikat')
  assert.equal(kindNoun(null), 'sertifikat')
  assert.equal(kindNoun('boshqa'), 'sertifikat')
})

test('kindTitle: capitalised noun', () => {
  assert.equal(kindTitle('certificate'), 'Sertifikat')
  assert.equal(kindTitle('guvohnoma'), 'Guvohnoma')
  assert.equal(kindTitle(''), 'Sertifikat')
})

test('kindPossessive: suffix follows the last letter', () => {
  assert.equal(kindPossessive('certificate'), 'sertifikati')
  assert.equal(kindPossessive('guvohnoma'), 'guvohnomasi')
  assert.equal(kindPossessive(undefined), 'sertifikati')
})

test('kindFilePrefix: singular and plural', () => {
  assert.equal(kindFilePrefix('guvohnoma'), 'guvohnoma')
  assert.equal(kindFilePrefix('guvohnoma', true), 'guvohnomalar')
  assert.equal(kindFilePrefix(undefined, true), 'sertifikatlar')
})

test('KIND_OPTIONS: values and titles', () => {
  assert.deepEqual(KIND_OPTIONS, [
    { value: 'certificate', title: 'Sertifikat' },
    { value: 'guvohnoma', title: 'Guvohnoma' },
  ])
})

test('GRADE_OPTIONS: four grades in Uzbek', () => {
  assert.deepEqual(GRADE_OPTIONS, [
    { value: 'excellent', title: "A'lo" },
    { value: 'good', title: 'Yaxshi' },
    { value: 'satisfactory', title: 'Qoniqarli' },
    { value: 'unsatisfactory', title: 'Qoniqarsiz' },
  ])
})
