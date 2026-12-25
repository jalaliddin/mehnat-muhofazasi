// Test sahifasining ko'rinish sozlamalari (alifbo va shrift) — brauzerda saqlanadi.
import { toCyrillic } from './translit.js'

export const FONT_SIZES = [16, 20, 24]

const SCRIPT_KEY = 'test.script'
const FONT_KEY = 'test.fontLevel'
const DEFAULTS = { script: 'latn', fontLevel: 0 }

// localStorage bo'lmasa yoki xato bersa (maxfiy rejim) — standart holat.
export function readPrefs(storage) {
  try {
    const script = storage?.getItem(SCRIPT_KEY)
    const level = Number(storage?.getItem(FONT_KEY))
    return {
      script: script === 'cyrl' ? 'cyrl' : 'latn',
      fontLevel: Number.isInteger(level) && level >= 0 && level < FONT_SIZES.length ? level : 0,
    }
  } catch {
    return { ...DEFAULTS }
  }
}

export function writePrefs(storage, prefs) {
  try {
    storage?.setItem(SCRIPT_KEY, prefs.script)
    storage?.setItem(FONT_KEY, String(prefs.fontLevel))
  } catch {
    // Saqlab bo'lmasa ham sahifa ishlayveradi — tanlov faqat shu safar amal qiladi.
  }
}

export function translate(script, text) {
  if (text === null || text === undefined) return ''
  return script === 'cyrl' ? toCyrillic(text) : String(text)
}
