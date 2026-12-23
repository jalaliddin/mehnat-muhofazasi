// Yuz kuzatuvchisi: uzluksiz davom etgan holatlarni epizod sifatida kuzatadi.
const MISSING_MS = 6000
const MULTIPLE_MS = 2000

export function createFaceTracker({ onStart, onEnd }) {
  // Har tur uchun: { since, started, count }
  const streaks = { face_missing: null, multiple_faces: null }

  function track(type, active, count, nowMs, threshold) {
    const s = streaks[type]
    if (!active) {
      if (s) {
        if (s.started) {
          const meta = type === 'multiple_faces'
            ? { count: s.count, duration_ms: nowMs - s.since }
            : { duration_ms: nowMs - s.since }
          onEnd(type, meta, s.since)
        }
        streaks[type] = null
      }
      return
    }
    const cur = s || (streaks[type] = { since: nowMs, started: false, count })
    if (count > cur.count) cur.count = count
    if (!cur.started && nowMs - cur.since >= threshold) {
      cur.started = true
      onStart(type, type === 'multiple_faces' ? { count: cur.count } : {})
    }
  }

  function update(faceCount, nowMs) {
    track('face_missing', faceCount === 0, 0, nowMs, MISSING_MS)
    track('multiple_faces', faceCount >= 2, faceCount, nowMs, MULTIPLE_MS)
  }

  function finish(nowMs) {
    track('face_missing', false, 0, nowMs, MISSING_MS)
    track('multiple_faces', false, 0, nowMs, MULTIPLE_MS)
  }

  return { update, finish }
}
