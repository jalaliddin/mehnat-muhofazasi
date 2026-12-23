// Brauzer media qatlami: kamera, ekran, suratga olish, to'liq ekran.

export const CAMERA_NOT_FOUND = 'Kamera topilmadi. Nazoratchiga murojaat qiling'
export const CAMERA_DENIED = "Kameraga ruxsat berilmadi. Ruxsat bermasangiz test boshlanmaydi"
export const CAMERA_FAILED = 'Kamera ochilmadi. Nazoratchiga murojaat qiling'
export const SCREEN_NOT_MONITOR = 'Butun ekranni tanlang'
export const SCREEN_DENIED = "Ekranni ulashishga ruxsat berilmadi. Ruxsat bermasangiz test boshlanmaydi"

export function cameraErrorMessage(err) {
  const name = err?.name
  if (name === 'NotFoundError' || name === 'OverconstrainedError') return CAMERA_NOT_FOUND
  if (name === 'NotAllowedError') return CAMERA_DENIED
  return CAMERA_FAILED
}

export function screenErrorMessage(err) {
  return err?.message === 'NOT_MONITOR' ? SCREEN_NOT_MONITOR : SCREEN_DENIED
}

export function supportsScreenCapture() {
  return typeof navigator !== 'undefined' && typeof navigator.mediaDevices?.getDisplayMedia === 'function'
}

export function openCamera() {
  return navigator.mediaDevices.getUserMedia({ video: { width: 480, height: 360, frameRate: 5 }, audio: false })
}

export async function openScreen() {
  const stream = await navigator.mediaDevices.getDisplayMedia({
    video: { displaySurface: 'monitor' },
    audio: false,
    monitorTypeSurfaces: 'include',
    selfBrowserSurface: 'exclude',
    surfaceSwitching: 'exclude',
  })
  const track = stream.getVideoTracks()[0]
  if (track?.getSettings().displaySurface !== 'monitor') {
    stream.getTracks().forEach(t => t.stop())
    throw new Error('NOT_MONITOR')
  }
  return stream
}

// Ikkinchi monitor: true/false; API yo'q bo'lsa null (qadam o'tkazib yuboriladi).
export function hasSecondMonitor() {
  if (typeof screen === 'undefined' || !('isExtended' in screen)) return null
  return screen.isExtended === true
}

export function stopStream(stream) {
  stream?.getTracks().forEach(t => t.stop())
}

// <video> → <canvas> → JPEG Blob.
export function captureFrame(video, { maxWidth, quality = 0.6 }) {
  const vw = video.videoWidth
  const vh = video.videoHeight
  if (!vw || !vh) return Promise.reject(new Error('NO_FRAME'))
  const scale = Math.min(1, maxWidth / vw)
  const canvas = document.createElement('canvas')
  canvas.width = Math.round(vw * scale)
  canvas.height = Math.round(vh * scale)
  canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height)
  return new Promise((resolve, reject) => {
    canvas.toBlob(blob => (blob ? resolve(blob) : reject(new Error('NO_BLOB'))), 'image/jpeg', quality)
  })
}

export function enterFullscreen() {
  return document.documentElement.requestFullscreen()
}

export function isFullscreen() {
  return !!document.fullscreenElement
}
