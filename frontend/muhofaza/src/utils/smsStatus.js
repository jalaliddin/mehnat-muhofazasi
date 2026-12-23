// Sertifikat SMS holati (sms_messages.status) — ro'yxatdagi belgi va tugma qoidalari.

const STATUS = {
  pending: { label: 'Yuborilmoqda', color: 'info' },
  queued: { label: 'Navbatda', color: 'info' },
  sent: { label: 'Yuborildi', color: 'info' },
  delivered: { label: 'Yetkazildi', color: 'success' },
  undelivered: { label: 'Yetkazilmadi', color: 'error' },
  failed: { label: 'Xato', color: 'error' },
}

// Server bilan bir xil: shu holatlardan keyin qayta yuborish mumkin.
const RESENDABLE = ['failed', 'undelivered', 'skipped']
const IN_PROGRESS = ['pending', 'queued']
// Server bilan bir xil: shuncha vaqtdan beri "pending" bo'lsa, fon ishi to'xtab qolgan.
const STALE_PENDING_MS = 10 * 60 * 1000

export function smsBadge(sms) {
  if (!sms) return null
  const tooltip = sms.error || ''
  if (sms.status === 'skipped') {
    const label = tooltip.includes("noto'g'ri") ? "Telefon noto'g'ri" : "Telefon yo'q"
    return { label, color: 'grey', tooltip }
  }
  const known = STATUS[sms.status] || { label: sms.status, color: 'grey' }
  return { ...known, tooltip }
}

export function canSendSms(item, now = Date.now()) {
  if (item?.status !== 'signed') return false
  if (!item.employee?.organization?.sms_enabled) return false
  const sms = item.latest_sms
  if (!sms || RESENDABLE.includes(sms.status)) return true
  return sms.status === 'pending' && now - Date.parse(sms.updated_at) > STALE_PENDING_MS
}

export function uploadSmsNote(sms) {
  if (!sms) return ''
  if (IN_PROGRESS.includes(sms.status)) return ", o'quvchiga SMS yuborilmoqda"
  if (sms.error) {
    const reason = sms.status === 'skipped' ? sms.error.charAt(0).toLowerCase() + sms.error.slice(1) : sms.error
    return `, SMS yuborilmadi: ${reason}`
  }
  return ''
}
