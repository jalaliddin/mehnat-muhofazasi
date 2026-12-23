// Hodisalar navbati: to'planadi, paketlab yuboriladi. Xato tashqariga chiqmaydi.
const BATCH = 50

export function createEventQueue({
  send,
  onLevel = () => {},
  now = Date.now,
  flushMs = 5000,
  maxQueued = 500,
  setInterval: setTimer = (f, ms) => globalThis.setInterval(f, ms),
  clearInterval: clearTimer = (id) => globalThis.clearInterval(id),
}) {
  let queue = []
  let inflight = null
  let timer = null

  function trim() {
    if (queue.length > maxQueued) queue.splice(0, queue.length - maxQueued)
  }

  async function run() {
    while (queue.length) {
      const batch = queue.splice(0, BATCH)
      const sentAt = now()
      let res
      try {
        res = await send({
          events: batch.map((e) => ({
            type: e.type,
            age_ms: Math.max(0, sentAt - e.at),
            meta: e.meta,
          })),
        })
      } catch {
        queue.unshift(...batch)
        trim()
        return
      }
      if (res && typeof res.proctoring === 'string') {
        try { onLevel(res.proctoring) } catch { /* nazorat xatosi testni buzmasin */ }
      }
    }
  }

  function flush() {
    if (inflight) return inflight.then(() => flush())
    inflight = run().finally(() => { inflight = null })
    return inflight
  }

  function push(type, meta = {}, { at, urgent = false } = {}) {
    queue.push({ type, meta, at: at ?? now() })
    trim()
    if (urgent) flush()
  }

  function start() {
    if (timer !== null) return
    timer = setTimer(() => flush(), flushMs)
  }

  async function stop() {
    if (timer !== null) {
      clearTimer(timer)
      timer = null
    }
    await flush()
  }

  return { push, flush, start, stop }
}
