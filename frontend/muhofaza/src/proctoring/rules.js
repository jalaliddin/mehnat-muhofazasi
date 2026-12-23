// Test davomidagi nazoratning sof qoidalari (DOM va Vue'siz).
import { needsCamera, needsScreen } from './levels.js'

const CAMERA_MIN_MS = 45000
const CAMERA_MAX_MS = 60000

// Kamera suratlari orasidagi tasodifiy kutish: 45–60 s.
export function cameraSnapshotDelay(random = Math.random) {
  return CAMERA_MIN_MS + Math.floor(random() * (CAMERA_MAX_MS - CAMERA_MIN_MS + 1))
}

// Parda: darajaga kerak, lekin ishlamayotgan narsalar. Hammasi joyida bo'lsa null.
// ok: { camera, screen, fullscreen } — har biri ishlayaptimi.
export function curtainState(level, ok) {
  const reasons = []
  if (needsCamera(level) && !ok.camera) reasons.push('camera')
  if (needsScreen(level) && !ok.screen) reasons.push('screen')
  if (needsScreen(level) && !ok.fullscreen) reasons.push('fullscreen')
  return reasons.length ? { reasons } : null
}

// Hodisa meta'si uchun xato matni: qisqa va bo'sh emas.
export function errorReason(err, max = 200) {
  const text = String(err?.message ?? err ?? '').trim()
  return (text || 'unknown').slice(0, max)
}
