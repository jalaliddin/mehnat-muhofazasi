// Test davomidagi nazorat: hodisalar, suratlar, yuz aniqlash va parda.
// attach() dan keyin oqimlar shu composable'niki: stop() ularni to'xtatadi.
import { ref, watch, getCurrentScope, onScopeDispose } from 'vue'
import publicApi from '../services/publicApi'
import { createEventQueue } from './eventQueue'
import { createUploadQueue } from './uploadQueue'
import { createFaceTracker } from './faceTracker'
import { createFocusTracker } from './focusTracker'
import { loadFaceDetector } from './faceDetector'
import { needsCamera, needsScreen } from './levels'
import { cameraSnapshotDelay, curtainState, errorReason } from './rules'
import {
  openCamera, openScreen, hasSecondMonitor, stopStream, captureFrame, enterFullscreen, isFullscreen,
} from './media'

const SCREEN_MS = 60000
const BLUR_SNAPSHOT_MS = 1000
const FACE_MS = 2000
const FLUSH_MS = 5000
const STOP_WAIT_MS = 2000
const FRAME = { camera: { maxWidth: 480, quality: 0.6 }, screen: { maxWidth: 1280, quality: 0.6 } }
const GUARDED = ['copy', 'cut', 'paste', 'contextmenu', 'selectstart']

const isLive = stream => !!stream && stream.getVideoTracks().some(t => t.readyState === 'live')

// Sahifaga qo'shilmaydigan video: kadr olish va yuz aniqlash uchun.
function playOffscreen(stream) {
  const video = document.createElement('video')
  video.muted = true
  video.playsInline = true
  video.srcObject = stream
  video.play().catch(() => {})
  return video
}

export function useProctoring({ token, level }) {
  const curtain = ref(null)
  const base = `/public/exam-sessions/${token}`
  const feeds = { camera: null, screen: null } // { stream, video, onEnded }
  const timers = { camera: null, screen: null, blur: null, face: null }
  let active = false
  let disposed = false
  let area = null // nusxa olish to'sig'i shu selektor ichida (null — butun sahifa)
  let detector = null
  let detectorLoading = false
  let detectorFailed = false
  let extended = false
  let restoring = null
  let stopping = null
  let refreshing = false

  // 422: daraja pasaygan (masalan `none`) yoki test tugagan — darajani serverdan so'raymiz.
  function onRejected(err) {
    if (err?.response?.status === 422) refreshLevel()
    throw err
  }

  async function refreshLevel() {
    if (refreshing || !active) return
    refreshing = true
    try {
      const { data } = await publicApi.get(base)
      if (typeof data?.proctoring === 'string') level.value = data.proctoring
      // Test boshqa joyda topshirilgan yoki vaqti tugagan — nazorat to'xtaydi.
      if (data?.status && data.status !== 'in_progress') stop()
    } catch { /* keyingi 422 da qayta so'raladi */ }
    refreshing = false
  }

  const events = createEventQueue({
    send: body => publicApi.post(`${base}/events`, body).then(res => res.data, onRejected),
    onLevel: value => { level.value = value },
    flushMs: FLUSH_MS,
  })

  const uploads = createUploadQueue({
    upload({ kind, trigger, blob }) {
      // Pasaytirilgandan keyin navbatda qolgan surat yuborilmaydi.
      if (!needsScreen(level.value) || (kind === 'camera' && !needsCamera(level.value))) return
      const form = new FormData()
      form.append('kind', kind)
      form.append('trigger', trigger)
      form.append('image', blob, `${kind}.jpg`)
      return publicApi.post(`${base}/snapshots`, form).catch(onRejected)
    },
  })

  const faceTrack = createFaceTracker({
    onStart: () => snapshot('camera', 'event'),
    onEnd: (type, meta, startedAt) => events.push(type, meta, { at: startedAt }),
  })

  const focusTrack = createFocusTracker({
    onEvent: (type, meta, at) => events.push(type, meta, { at }),
    onBlurStart: () => {
      clearTimeout(timers.blur)
      timers.blur = setTimeout(() => {
        timers.blur = null
        snapshot('screen', 'blur')
      }, BLUR_SNAPSHOT_MS)
    },
  })

  async function snapshot(kind, trigger) {
    const feed = feeds[kind]
    if (!active || !isLive(feed?.stream) || (kind === 'camera' && !needsCamera(level.value))) return
    try {
      const blob = await captureFrame(feed.video, FRAME[kind])
      if (active) uploads.add({ kind, trigger, blob })
    } catch { /* kadr hali tayyor emas — keyingi safar */ }
  }

  // Har tur uchun bitta taymer zanjiri: oqim bor ekan davom etadi.
  function schedule(kind) {
    if (timers[kind]) return
    timers[kind] = setTimeout(() => {
      timers[kind] = null
      snapshot(kind, 'periodic')
      if (active && feeds[kind]) schedule(kind)
    }, kind === 'camera' ? cameraSnapshotDelay() : SCREEN_MS)
  }

  function unavailable(err) {
    if (detectorFailed || !active) return
    detectorFailed = true
    events.push('detector_unavailable', { reason: errorReason(err) })
  }

  function closeDetector() {
    if (!detector) return
    try { detector.close() } catch { /* allaqachon yopilgan */ }
    detector = null
  }

  async function loadDetector() {
    if (detector || detectorLoading || detectorFailed) return
    detectorLoading = true
    try {
      const loaded = await loadFaceDetector()
      if (active && needsCamera(level.value)) detector = loaded
      else loaded.close()
    } catch (err) {
      unavailable(err) // suratlar davom etadi
    }
    detectorLoading = false
  }

  function stopFaces() {
    clearInterval(timers.face)
    timers.face = null
  }

  function checkFaces() {
    const video = feeds.camera?.video
    if (!detector || !video || document.hidden || video.readyState < 2) return
    try {
      faceTrack.update(detector.count(video, performance.now()), Date.now())
    } catch (err) {
      unavailable(err)
      closeDetector()
      stopFaces()
    }
  }

  function startFaces() {
    if (timers.face || detectorFailed || !needsCamera(level.value)) return
    timers.face = setInterval(checkFaces, FACE_MS)
    loadDetector()
  }

  function setFeed(kind, stream) {
    if (feeds[kind]?.stream === stream) return
    dropFeed(kind)
    const onEnded = () => {
      if (!active || feeds[kind]?.stream !== stream) return
      events.push(kind === 'camera' ? 'camera_ended' : 'screen_share_ended', {}, { urgent: true })
      dropFeed(kind)
      refreshCurtain()
    }
    stream.getVideoTracks().forEach(t => t.addEventListener('ended', onEnded))
    feeds[kind] = { stream, video: playOffscreen(stream), onEnded }
    schedule(kind)
    if (kind === 'camera') startFaces()
  }

  function dropFeed(kind) {
    const feed = feeds[kind]
    if (!feed) return
    feeds[kind] = null
    feed.stream.getVideoTracks().forEach(t => t.removeEventListener('ended', feed.onEnded))
    stopStream(feed.stream)
    feed.video.pause()
    feed.video.srcObject = null
    clearTimeout(timers[kind])
    timers[kind] = null
    if (kind === 'camera') {
      stopFaces()
      faceTrack.finish(Date.now())
    }
  }

  function refreshCurtain() {
    curtain.value = active
      ? curtainState(level.value, {
          camera: isLive(feeds.camera?.stream),
          screen: isLive(feeds.screen?.stream),
          fullscreen: isFullscreen(),
        })
      : null
  }

  function inArea(target) {
    if (!area) return true
    const el = target instanceof Element ? target : target?.parentElement
    return !!el?.closest(area)
  }

  const on = {
    visibilitychange: () => (document.hidden ? focusTrack.hidden(Date.now()) : focusTrack.visible(Date.now())),
    // Qayta yoqishda ekran tanlash oynasi fokusni oladi — qoidabuzarlik emas.
    blur: () => { if (!restoring) focusTrack.blur(Date.now()) },
    focus: () => focusTrack.focus(Date.now()),
    fullscreenchange: () => {
      if (!isFullscreen() && !restoring) events.push('fullscreen_exit', {}, { urgent: true })
      refreshCurtain()
    },
    guard: e => {
      if (!inArea(e.target)) return
      e.preventDefault()
      if (e.type !== 'selectstart') events.push('copy_attempt', { action: e.type })
    },
    screenchange: () => {
      const now = hasSecondMonitor() === true
      if (now && !extended) events.push('second_monitor')
      extended = now
    },
  }

  function listen(add) {
    const method = add ? 'addEventListener' : 'removeEventListener'
    document[method]('visibilitychange', on.visibilitychange)
    document[method]('fullscreenchange', on.fullscreenchange)
    window[method]('blur', on.blur)
    window[method]('focus', on.focus)
    GUARDED.forEach(type => document[method](type, on.guard, true))
    if (typeof window.screen?.addEventListener === 'function') window.screen[method]('change', on.screenchange)
  }

  // Start yoki qayta yuklashdan keyin: { camera: null, screen: null } yo'q narsalar uchun parda chiqaradi.
  function attach({ camera = null, screen = null, area: selector } = {}) {
    if (disposed || !needsScreen(level.value)) {
      stopStream(camera)
      stopStream(screen)
      return
    }
    if (selector !== undefined) area = selector
    if (!active) {
      active = true
      stopping = null
      // Faollashganda ulangan monitor ham qayd etiladi (qayta yuklash tekshiruvsiz o'tadi).
      // Avvalgi qiymat true bo'lsa, qayta faollashuv uni takrorlamaydi.
      on.screenchange()
      listen(true)
      events.start()
    }
    if (screen) setFeed('screen', screen)
    if (camera && needsCamera(level.value)) setFeed('camera', camera)
    else stopStream(camera)
    refreshCurtain()
  }

  function adopt(kind, stream) {
    if (active) attach({ [kind]: stream })
    else stopStream(stream) // ochilayotganda nazorat to'xtatilgan
  }

  // Foydalanuvchi bosishi bilan: yo'q oqimlar va to'liq ekran. Xato bo'lsa, ochilgani saqlanadi
  // va asl xato (err.kind = 'screen' | 'camera') qaytariladi.
  async function reopen() {
    let failure = null
    const fail = (kind, err) => {
      if (failure) return
      failure = err
      try { err.kind = kind } catch { /* sof qiymat */ }
    }
    if (active && !isLive(feeds.screen?.stream)) {
      try { adopt('screen', await openScreen()) } catch (err) { fail('screen', err) }
    }
    if (active && needsCamera(level.value) && !isLive(feeds.camera?.stream)) {
      try { adopt('camera', await openCamera()) } catch (err) { fail('camera', err) }
    }
    if (active && !isFullscreen()) {
      try { await enterFullscreen() } catch { /* bosish eskirgan — parda qoladi, yana bosiladi */ }
    }
    refreshCurtain()
    if (failure) throw failure
  }

  function restore() {
    if (!restoring) restoring = reopen().finally(() => { restoring = null })
    return restoring
  }

  // Bir necha marta va hech narsa ulanmaganda ham xavfsiz. Hech qachon rad etmaydi.
  function stop() {
    if (!active) return stopping || Promise.resolve()
    active = false
    listen(false)
    clearTimeout(timers.blur)
    timers.blur = null
    const now = Date.now()
    focusTrack.visible(now) // ochiq epizodlar yopiladi
    focusTrack.focus(now)
    dropFeed('camera')
    dropFeed('screen')
    closeDetector()
    curtain.value = null
    if (isFullscreen()) {
      try { document.exitFullscreen().catch(() => {}) } catch { /* eski brauzer */ }
    }
    let waitTimer = null
    const waited = new Promise(resolve => { waitTimer = setTimeout(resolve, STOP_WAIT_MS) })
    stopping = Promise.race([events.stop(), waited]).finally(() => clearTimeout(waitTimer))
    return stopping
  }

  // Operator pasaytirdi (events javobi yoki parda so'rovi).
  watch(level, value => {
    if (!active) return
    if (!needsScreen(value)) {
      stop()
      return
    }
    if (!needsCamera(value)) {
      dropFeed('camera')
      closeDetector()
    }
    refreshCurtain()
  })

  if (getCurrentScope()) {
    onScopeDispose(() => {
      disposed = true
      stop()
    })
  }

  return { curtain, attach, restore, stop }
}
