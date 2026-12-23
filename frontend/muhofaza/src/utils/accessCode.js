export const ACCESS_CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'
const CODE_LENGTH = 8

export function normalizeAccessCode(input) {
  return String(input ?? '').toUpperCase().replace(/[\s-]/g, '')
}

export function formatAccessCode(code) {
  const c = normalizeAccessCode(code)
  return c.length > 4 ? `${c.slice(0, 4)}-${c.slice(4)}` : c
}

export function isCompleteAccessCode(input) {
  const c = normalizeAccessCode(input)
  return c.length === CODE_LENGTH && [...c].every(ch => ACCESS_CODE_ALPHABET.includes(ch))
}
