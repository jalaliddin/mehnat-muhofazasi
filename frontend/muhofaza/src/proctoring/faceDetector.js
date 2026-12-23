// MediaPipe yuz aniqlagich: fayllar o'z domenimizdan (public/mediapipe).
let loading = null

export function loadFaceDetector() {
  if (!loading) {
    loading = createDetector().catch(err => {
      loading = null // keyingi chaqiriq qayta urinadi
      throw err
    })
  }
  return loading
}

async function createDetector() {
  const { FaceDetector, FilesetResolver } = await import('@mediapipe/tasks-vision')
  const fileset = await FilesetResolver.forVisionTasks('/mediapipe/wasm')
  const detector = await FaceDetector.createFromOptions(fileset, {
    baseOptions: { modelAssetPath: '/mediapipe/blaze_face_short_range.tflite', delegate: 'CPU' },
    runningMode: 'VIDEO',
  })
  return {
    count: (video, nowMs) => detector.detectForVideo(video, nowMs).detections.length,
    close: () => {
      loading = null // yopilgan aniqlagich keshda qolmasin
      detector.close()
    },
  }
}
