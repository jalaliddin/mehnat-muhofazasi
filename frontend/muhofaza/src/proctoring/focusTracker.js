// Fokus kuzatuvchisi: yashirin tab va oyna fokusini yo'qotish davomiyligi.
export function createFocusTracker({ onEvent, onBlurStart = () => {} }) {
  let hiddenAt = null
  let blurAt = null
  let hiddenDuringBlur = false

  return {
    hidden(now) {
      if (hiddenAt !== null) return
      hiddenAt = now
      if (blurAt !== null) hiddenDuringBlur = true
    },
    visible(now) {
      if (hiddenAt === null) return
      onEvent('tab_hidden', { duration_ms: now - hiddenAt }, hiddenAt)
      hiddenAt = null
    },
    blur(now) {
      if (blurAt !== null) return
      blurAt = now
      hiddenDuringBlur = hiddenAt !== null
      onBlurStart()
    },
    focus(now) {
      if (blurAt === null) return
      if (!hiddenDuringBlur) onEvent('window_blur', { duration_ms: now - blurAt }, blurAt)
      blurAt = null
      hiddenDuringBlur = false
    },
  }
}
