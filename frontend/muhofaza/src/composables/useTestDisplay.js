// Test sahifalari uchun umumiy alifbo/shrift holati: /imtihon va /test/:token bir xil holatni ko'radi.
import { ref, computed, watch } from 'vue'
import { FONT_SIZES, readPrefs, writePrefs, translate } from '../utils/testDisplay'

function browserStorage() {
  try {
    return window.localStorage
  } catch {
    return undefined
  }
}

let state = null

function init() {
  const prefs = readPrefs(browserStorage())
  const script = ref(prefs.script)
  const fontLevel = ref(prefs.fontLevel)
  watch([script, fontLevel], () => {
    writePrefs(browserStorage(), { script: script.value, fontLevel: fontLevel.value })
  })
  return {
    script,
    fontLevel,
    fontSize: computed(() => FONT_SIZES[fontLevel.value]),
    tx: text => translate(script.value, text),
    setScript: value => {
      script.value = value === 'cyrl' ? 'cyrl' : 'latn'
    },
    setFontLevel: value => {
      fontLevel.value = Math.min(Math.max(value, 0), FONT_SIZES.length - 1)
    },
  }
}

export function useTestDisplay() {
  if (!state) state = init()
  return state
}
