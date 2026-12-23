// MediaPipe wasm fayllarini node_modules dan public/ ga ko'chiradi (o'z domenimizdan xizmat qilinadi).
import { cpSync, mkdirSync, existsSync } from 'node:fs'
import { fileURLToPath } from 'node:url'
import { dirname, join } from 'node:path'

const root = join(dirname(fileURLToPath(import.meta.url)), '..')
const src = join(root, 'node_modules/@mediapipe/tasks-vision/wasm')
const dest = join(root, 'public/mediapipe/wasm')

if (!existsSync(src)) {
  console.error(`copy-mediapipe: ${src} topilmadi — avval "npm install" qiling`)
  process.exit(1)
}
mkdirSync(dest, { recursive: true })
cpSync(src, dest, { recursive: true, force: true })
