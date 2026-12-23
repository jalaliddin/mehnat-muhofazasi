// API xatosidan foydalanuvchiga ko'rsatiladigan o'zbekcha matn. null — ko'rsatilmaydi.
const FORBIDDEN = "Bu amal uchun ruxsat yo'q"
const NOT_FOUND = "Ma'lumot topilmadi"
const SERVER = "Serverda xatolik yuz berdi. Keyinroq qayta urinib ko'ring."
const NETWORK = "Server bilan aloqa yo'q. Internetni tekshiring."
const TOO_LARGE = "Fayl hajmi juda katta. Kichikroq fayl yuklang."
// Laravel'ning inglizcha standart 403 matnlari o'rniga o'zbekchasi ko'rsatiladi.
const ENGLISH_FORBIDDEN = ['This action is unauthorized.', 'Forbidden']

export function errorMessage(error) {
  const status = error?.response?.status
  const data = error?.response?.data || {}
  if (!status) return NETWORK
  if (status === 401) return null
  if (status === 403) return data.message && !ENGLISH_FORBIDDEN.includes(data.message) ? data.message : FORBIDDEN
  if (status === 404) return NOT_FOUND
  if (status === 413) return TOO_LARGE
  if (status === 422) {
    const first = data.errors && Object.values(data.errors).flat()[0]
    return first || data.message || "Ma'lumotlar noto'g'ri kiritilgan"
  }
  if (status >= 500) return SERVER
  return data.message || SERVER
}

// O'zgartiruvchi so'rovlar xatosi har doim ko'rsatiladi; GET — faqat server/tarmoq xatosida
// (sahifalar "topilmadi"ni o'zi ko'rsatadi). `silent: true` — chaqiruvchi xatoni o'zi ko'rsatadi.
export function shouldNotify(error) {
  const config = error?.config || {}
  if (config.silent) return false
  const status = error?.response?.status
  if (status === 401) return false
  const method = (config.method || 'get').toLowerCase()
  if (method !== 'get') return true
  return !status || status >= 500
}
