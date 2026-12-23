// Suratlar navbati: ketma-ket yuklaydi, xatoni tashqariga chiqarmaydi.
export function createUploadQueue({
  upload,
  maxRetries = 3,
  maxPending = 10,
  wait = (ms) => new Promise((r) => setTimeout(r, ms)),
}) {
  const waiting = []
  let running = null

  async function uploadWithRetry(item) {
    for (let attempt = 0; attempt <= maxRetries; attempt++) {
      try {
        await upload(item)
        return
      } catch (e) {
        // Pasaytirilgan nazoratdagi kamera surati: jim tashlanadi.
        if (e?.response?.status === 422 || attempt === maxRetries) return
        await wait(1000 * (attempt + 1))
      }
    }
  }

  async function process() {
    await Promise.resolve()
    while (waiting.length) await uploadWithRetry(waiting.shift())
  }

  function add(item) {
    waiting.push(item)
    while (waiting.length > maxPending) waiting.shift()
    if (!running) running = process().finally(() => { running = null })
  }

  async function drain() {
    while (running) await running
  }

  return { add, drain }
}
