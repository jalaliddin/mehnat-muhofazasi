// Hujjat turi (sertifikat yoki guvohnoma) va baholar. Backend: app/Support/DocumentKind.php.
export const KIND_OPTIONS = [
  { value: 'certificate', title: 'Sertifikat' },
  { value: 'guvohnoma', title: 'Guvohnoma' },
]

export const GRADE_OPTIONS = [
  { value: 'excellent', title: "A'lo" },
  { value: 'good', title: 'Yaxshi' },
  { value: 'satisfactory', title: 'Qoniqarli' },
  { value: 'unsatisfactory', title: 'Qoniqarsiz' },
]

// Noma'lum yoki bo'sh tur — sertifikat.
export function kindNoun(kind) {
  return kind === 'guvohnoma' ? 'guvohnoma' : 'sertifikat'
}

export function kindTitle(kind) {
  const noun = kindNoun(kind)
  return noun[0].toUpperCase() + noun.slice(1)
}

// Egalik shakli: "sertifikati", "guvohnomasi".
export function kindPossessive(kind) {
  return kindNoun(kind) + (kind === 'guvohnoma' ? 'si' : 'i')
}

export function kindFilePrefix(kind, plural = false) {
  return kindNoun(kind) + (plural ? 'lar' : '')
}
