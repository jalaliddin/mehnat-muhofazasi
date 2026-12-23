import test from 'node:test'
import assert from 'node:assert/strict'
import { accessRedirect, homeFor, ROLE_LABELS } from './access.js'

test('registrar faqat /employees ni ochadi', () => {
  assert.equal(accessRedirect('registrar', '/employees', {}), null)
  assert.equal(accessRedirect('registrar', '/dashboard', {}), '/employees')
  assert.equal(accessRedirect('registrar', '/employees/5', {}), '/employees')
  assert.equal(accessRedirect('registrar', '/settings/users', { roles: ['admin', 'operator'] }), '/employees')
})

test('auditor faqat /monitoring ni ochadi', () => {
  assert.equal(accessRedirect('auditor', '/employees', {}), '/monitoring')
  assert.equal(accessRedirect('auditor', '/monitoring', {}), null)
})

test('meta.roles bo\'yicha cheklash', () => {
  assert.equal(accessRedirect('operator', '/settings/users', { roles: ['admin', 'operator'] }), null)
  assert.equal(accessRedirect('operator', '/settings/leads', { roles: ['admin'] }), '/dashboard')
  assert.equal(accessRedirect('admin', '/settings/leads', { roles: ['admin'] }), null)
  assert.equal(accessRedirect('operator', '/dashboard', {}), null)
})

test('noma\'lum rol operator kabi', () => {
  assert.equal(accessRedirect('xyz', '/dashboard', {}), null)
  assert.equal(accessRedirect('xyz', '/settings/leads', { roles: ['admin'] }), '/dashboard')
})

test('homeFor', () => {
  assert.equal(homeFor('registrar'), '/employees')
  assert.equal(homeFor('auditor'), '/monitoring')
  assert.equal(homeFor('operator'), '/dashboard')
  assert.equal(homeFor('admin'), '/dashboard')
})

test('ROLE_LABELS', () => {
  assert.equal(ROLE_LABELS.registrar, "Ro'yxatdan o'tkazuvchi")
})
