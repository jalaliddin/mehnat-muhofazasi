// Nazorat darajalari: none < screen < screen_camera.
export const LEVELS = ['none', 'screen', 'screen_camera']

export const LEVEL_LABELS = {
  none: "Yo'q",
  screen: 'Ekran',
  screen_camera: 'Ekran va kamera',
}

// Berilgan darajadan past darajalar, yuqoridan pastga.
export function lowerLevels(level) {
  const i = LEVELS.indexOf(level)
  return i <= 0 ? [] : LEVELS.slice(0, i).reverse()
}

export const needsScreen = (level) => level === 'screen' || level === 'screen_camera'
export const needsCamera = (level) => level === 'screen_camera'
