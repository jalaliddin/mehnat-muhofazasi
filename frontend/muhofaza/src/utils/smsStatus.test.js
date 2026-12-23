import { test } from 'node:test'
import assert from 'node:assert/strict'
import { smsBadge, canSendSms, uploadSmsNote } from './smsStatus.js'

const signed = (sms, smsEnabled = true) => ({
  status: 'signed',
  latest_sms: sms,
  employee: { organization: { sms_enabled: smsEnabled } },
})

test('smsBadge: no SMS gives null', () => {
  assert.equal(smsBadge(null), null)
  assert.equal(smsBadge(undefined), null)
})

test('smsBadge: labels and colors per status', () => {
  assert.deepEqual(smsBadge({ status: 'delivered' }), { label: 'Yetkazildi', color: 'success', tooltip: '' })
  assert.deepEqual(smsBadge({ status: 'pending' }), { label: 'Yuborilmoqda', color: 'info', tooltip: '' })
  assert.deepEqual(smsBadge({ status: 'queued' }), { label: 'Navbatda', color: 'info', tooltip: '' })
  assert.deepEqual(smsBadge({ status: 'sent' }), { label: 'Yuborildi', color: 'info', tooltip: '' })
  assert.deepEqual(smsBadge({ status: 'undelivered' }), { label: 'Yetkazilmadi', color: 'error', tooltip: '' })
})

test('smsBadge: failed shows the error in the tooltip', () => {
  assert.deepEqual(
    smsBadge({ status: 'failed', error: 'SMS balansi yetarli emas' }),
    { label: 'Xato', color: 'error', tooltip: 'SMS balansi yetarli emas' },
  )
})

test('smsBadge: skipped names the phone problem', () => {
  assert.deepEqual(
    smsBadge({ status: 'skipped', error: "Telefon raqami yo'q" }),
    { label: "Telefon yo'q", color: 'grey', tooltip: "Telefon raqami yo'q" },
  )
  assert.deepEqual(
    smsBadge({ status: 'skipped', error: "Telefon raqami noto'g'ri" }),
    { label: "Telefon noto'g'ri", color: 'grey', tooltip: "Telefon raqami noto'g'ri" },
  )
})

test('canSendSms: allowed with no SMS or after a failure', () => {
  assert.equal(canSendSms(signed(null)), true)
  for (const status of ['failed', 'undelivered', 'skipped']) {
    assert.equal(canSendSms(signed({ status })), true, status)
  }
})

test('canSendSms: refused while sent or in progress', () => {
  for (const status of ['delivered', 'pending', 'queued', 'sent']) {
    assert.equal(canSendSms(signed({ status })), false, status)
  }
})

test('canSendSms: refused for unsigned certificates and disabled organizations', () => {
  assert.equal(canSendSms({ ...signed(null), status: 'pending_signature' }), false)
  assert.equal(canSendSms(signed(null, false)), false)
  assert.equal(canSendSms({ status: 'signed', latest_sms: null }), false)
})

test('uploadSmsNote: text appended to the upload message', () => {
  assert.equal(uploadSmsNote(null), '')
  assert.equal(uploadSmsNote({ status: 'pending' }), ", o'quvchiga SMS yuborilmoqda")
  assert.equal(uploadSmsNote({ status: 'queued' }), ", o'quvchiga SMS yuborilmoqda")
  assert.equal(uploadSmsNote({ status: 'skipped', error: "Telefon raqami yo'q" }), ", SMS yuborilmadi: telefon raqami yo'q")
  assert.equal(uploadSmsNote({ status: 'failed', error: 'SMS API kaliti sozlanmagan' }), ', SMS yuborilmadi: SMS API kaliti sozlanmagan')
})

test('canSendSms: a pending SMS stuck for over 10 minutes can be resent', () => {
  const now = Date.parse('2026-12-23T12:00:00Z')
  assert.equal(canSendSms(signed({ status: 'pending', updated_at: '2026-12-23T11:49:00Z' }), now), true)
  assert.equal(canSendSms(signed({ status: 'pending', updated_at: '2026-12-23T11:55:00Z' }), now), false)
  assert.equal(canSendSms(signed({ status: 'queued', updated_at: '2026-12-23T10:00:00Z' }), now), false)
})
