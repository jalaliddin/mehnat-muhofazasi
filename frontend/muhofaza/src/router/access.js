export const ROLE_LABELS = {
  admin: 'Administrator',
  operator: 'Operator',
  auditor: 'Auditor',
  registrar: "Ro'yxatdan o'tkazuvchi",
}

export function homeFor(role) {
  if (role === 'registrar') return '/employees'
  if (role === 'auditor') return '/monitoring'
  return '/dashboard'
}

// null — sahifa ochiq; aks holda yo'naltiriladigan yo'l.
export function accessRedirect(role, path, meta = {}) {
  if (role === 'registrar') return path === '/employees' ? null : '/employees'
  if (role === 'auditor') return path === '/monitoring' ? null : '/monitoring'
  if (meta.roles && !meta.roles.includes(role)) return '/dashboard'
  return null
}
