const KEY = 'mm_device_id'

function generateId() {
  const c = globalThis.crypto
  // randomUUID exists only in secure contexts; plain-http LAN addresses lack it.
  if (c && typeof c.randomUUID === 'function') return c.randomUUID()
  if (c && typeof c.getRandomValues === 'function') {
    return Array.from(c.getRandomValues(new Uint8Array(16)), b => b.toString(16).padStart(2, '0')).join('')
  }
  return Array.from({ length: 32 }, () => Math.floor(Math.random() * 16).toString(16)).join('')
}

export function getDeviceId(storage = globalThis.localStorage) {
  let id = storage.getItem(KEY)
  if (!id) {
    id = generateId()
    storage.setItem(KEY, id)
  }
  return id
}
