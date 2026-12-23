import { test } from 'node:test'
import assert from 'node:assert/strict'
import { errorMessage, shouldNotify } from './errorMessage.js'

const err = (status, data = {}, method = 'post') => ({ config: { method }, response: status ? { status, data } : undefined })

test('422 shows the first validation error', () => {
  assert.equal(errorMessage(err(422, { message: 'x', errors: { name: ['Nomi majburiy'], code: ['Kod band'] } })), 'Nomi majburiy')
})

test('422 without field errors shows the message', () => {
  assert.equal(errorMessage(err(422, { message: "Bu lavozimda 2 ta xodim bor." })), "Bu lavozimda 2 ta xodim bor.")
})

test('403 uses server message or a default', () => {
  assert.equal(errorMessage(err(403, { message: 'Ruxsat yo\'q: boshqa tashkilot' })), 'Ruxsat yo\'q: boshqa tashkilot')
  assert.equal(errorMessage(err(403, { message: 'This action is unauthorized.' })), "Bu amal uchun ruxsat yo'q")
  assert.equal(errorMessage(err(403)), "Bu amal uchun ruxsat yo'q")
})

test('404, 5xx and network errors have fixed Uzbek texts', () => {
  assert.equal(errorMessage(err(404, { message: 'No query results' })), "Ma'lumot topilmadi")
  assert.equal(errorMessage(err(500, { message: 'Server Error' })), "Serverda xatolik yuz berdi. Keyinroq qayta urinib ko'ring.")
  assert.equal(errorMessage(err(0)), "Server bilan aloqa yo'q. Internetni tekshiring.")
})

test('401 is not shown (session redirect handles it)', () => {
  assert.equal(errorMessage(err(401, { message: 'Unauthenticated.' })), null)
})

test('notify mutations always, GET only on 5xx or network, never when silent', () => {
  assert.equal(shouldNotify(err(422, {}, 'post')), true)
  assert.equal(shouldNotify(err(404, {}, 'delete')), true)
  assert.equal(shouldNotify(err(404, {}, 'get')), false)
  assert.equal(shouldNotify(err(500, {}, 'get')), true)
  assert.equal(shouldNotify(err(0, {}, 'get')), true)
  assert.equal(shouldNotify({ config: { method: 'post', silent: true }, response: { status: 422, data: {} } }), false)
  assert.equal(shouldNotify(err(401, {}, 'post')), false)
})

test('403 English defaults and 413 get Uzbek texts', () => {
  assert.equal(errorMessage(err(403, { message: 'Forbidden' })), "Bu amal uchun ruxsat yo'q")
  assert.equal(errorMessage(err(413, '<html>413 Request Entity Too Large</html>')), "Fayl hajmi juda katta. Kichikroq fayl yuklang.")
})
