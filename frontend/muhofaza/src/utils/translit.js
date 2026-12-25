// O'zbek lotin → kirill o'girish (test sahifasi uchun, brauzerda).
// Qoidalar o'zbek imlosiga tayanadi; qoidaga tushmaydigan o'zlashma so'zlar DICT da.
// Kirill harflari, raqamlar va tinish belgilari o'zgarmay o'tadi.

const APOS = "'ʻʼ’‘`"
const isApos = ch => ch !== undefined && APOS.includes(ch)

// So'z: harflar, harflar orasidagi apostrof va o/g dan keyingi apostrof (masalan, "bo'").
const WORD_RE = new RegExp(`[A-Za-z](?:[A-Za-z]|[${APOS}](?=[A-Za-z])|(?<=[oOgG])[${APOS}])*`, 'g')

// Shu bo'lak ichidagi so'zlar o'girilmaydi: havola, email, sxemasiz sayt manzili (lex.uz).
const SKIP_CHUNK_RE = /:\/\/|@|www\.|\b[a-z0-9-]+\.(?:uz|com|ru|org|net|gov)\b/i

// Rim raqamlari (I–XXXIX) kirill matnida ham lotinda qoladi: "II guruh" → "II гуруҳ".
// Yakka "V" bundan mustasno — u ko'pincha volt ("220 V" → "220 В").
const ROMAN_RE = /^X{0,3}(?:IX|IV|V?I{0,3})$/
const isRoman = word => word !== 'V' && word.length > 0 && ROMAN_RE.test(word)

// Aynan shu yozilishda o'zgarmaydigan so'zlar: qisqartmalar va mahsulot nomlari.
const KEEP = new Set(['ID', 'QR', 'SMS', 'PDF', 'IP', 'Chrome', 'Edge', 'Excel'])

const VOWELS = new Set(['a', 'e', 'i', 'o', 'u'])

const SINGLE = {
  a: 'а', b: 'б', c: 'с', d: 'д', e: 'е', f: 'ф', g: 'г', h: 'ҳ', i: 'и', j: 'ж', k: 'к', l: 'л', m: 'м',
  n: 'н', o: 'о', p: 'п', q: 'қ', r: 'р', s: 'с', t: 'т', u: 'у', v: 'в', w: 'в', x: 'х', y: 'й', z: 'з',
}

// So'z boshi bo'yicha lug'at. exact — faqat butun so'z; soft — butun so'z bo'lsa oxiriga "ь"
// (qo'shimcha qo'shilsa "ь" tushadi: "oktabr" → "октябрь", "oktabrda" → "октябрда").
const DICT = [
  ['sex', 'цех'],
  ['sement', 'цемент'],
  ['sirk', 'цирк', { exact: true }], // "sirka" (sirka) buzilmasin
  ['sirkul', 'циркул'],
  ['sentr', 'центр'],
  ['sentner', 'центнер'],
  ['silindr', 'цилиндр'],
  ['sikl', 'цикл'],
  ['sisterna', 'цистерна'],
  ['spets', 'спец'],
  ['konsentr', 'концентр'],
  ['litsenz', 'лиценз'],
  ['litsey', 'лицей'],
  ['protsess', 'процесс'],
  ['protsent', 'процент'],
  ['protsedur', 'процедур'],
  ['konferens', 'конференц'],
  ['kvitans', 'квитанц'],
  ['instans', 'инстанц'],
  ['distans', 'дистанц'],
  ['yanvar', 'январ', { soft: true }],
  ['fevral', 'феврал', { soft: true }],
  ['aprel', 'апрел', { soft: true }],
  ['iyun', 'июн', { soft: true }],
  ['iyul', 'июл', { soft: true }],
  ['sentabr', 'сентябр', { soft: true }],
  ['oktabr', 'октябр', { soft: true }],
  ['noyabr', 'ноябр', { soft: true }],
  ['dekabr', 'декабр', { soft: true }],
]
  .map(([lat, cyr, opts = {}]) => ({ lat, cyr, ...opts }))
  .sort((a, b) => b.lat.length - a.lat.length)

function capitalize(s) {
  return s ? s[0].toUpperCase() + s.slice(1) : s
}

// Harf qoidalari. ctx.start — so'z boshi; ctx.prev — oldingi tovush: 'vowel' | 'consonant' | 'apos'.
function convertLetters(src, ctx) {
  const lower = src.toLowerCase()
  let out = ''
  let start = ctx.start
  let prev = ctx.prev
  let i = 0
  while (i < src.length) {
    const c = lower[i]
    const n = lower[i + 1]
    const n2 = lower[i + 2]
    let cyr
    let len = 1
    let kind = 'consonant'
    if ((c === 'o' || c === 'g') && isApos(n)) {
      cyr = c === 'o' ? 'ў' : 'ғ'
      len = 2
      kind = c === 'o' ? 'vowel' : 'consonant'
    } else if (c === 's' && isApos(n) && n2 === 'h') {
      cyr = 'сҳ'
      len = 3
    } else if (c === 's' && n === 'h') {
      cyr = 'ш'
      len = 2
    } else if (c === 'c' && n === 'h') {
      cyr = 'ч'
      len = 2
    } else if (lower.startsWith('tsiya', i)) {
      cyr = 'ция'
      len = 5
      kind = 'vowel'
    } else if (lower.startsWith('tsion', i)) {
      cyr = 'цион'
      len = 5
    } else if (lower.startsWith('ksiya', i)) {
      cyr = 'кция'
      len = 5
      kind = 'vowel'
    } else if (lower.startsWith('ksion', i)) {
      cyr = 'кцион'
      len = 5
    } else if (c === 'y' && n === 'o' && !isApos(n2)) {
      cyr = 'ё'
      len = 2
      kind = 'vowel'
    } else if (c === 'y' && n === 'u') {
      cyr = 'ю'
      len = 2
      kind = 'vowel'
    } else if (c === 'y' && n === 'a') {
      cyr = 'я'
      len = 2
      kind = 'vowel'
    } else if (c === 'y' && n === 'e') {
      cyr = start || prev === 'vowel' ? 'е' : 'ъе'
      len = 2
      kind = 'vowel'
    } else if (c === 'e') {
      cyr = start || prev === 'vowel' || prev === 'apos' ? 'э' : 'е'
      kind = 'vowel'
    } else if (isApos(c)) {
      cyr = 'ъ'
      kind = 'apos'
    } else {
      cyr = SINGLE[c] ?? src[i]
      kind = VOWELS.has(c) ? 'vowel' : 'consonant'
    }
    out += src[i] !== c ? capitalize(cyr) : cyr
    prev = kind
    start = false
    i += len
  }
  return out
}

function convertWord(word) {
  if (KEEP.has(word) || isRoman(word)) return word
  const lower = word.toLowerCase()
  const allCaps = word.length > 1 && word === word.toUpperCase()
  let result
  const entry = DICT.find(e => (e.exact ? lower === e.lat : lower.startsWith(e.lat)))
  if (entry) {
    let head = entry.cyr + (entry.soft && lower === entry.lat ? 'ь' : '')
    if (word[0] !== lower[0]) head = capitalize(head)
    const last = entry.lat[entry.lat.length - 1]
    result = head + convertLetters(word.slice(entry.lat.length), {
      start: false,
      prev: VOWELS.has(last) ? 'vowel' : 'consonant',
    })
  } else {
    result = convertLetters(word, { start: true, prev: null })
  }
  return allCaps ? result.toUpperCase() : result
}

// Tirnoq ichidagi so'z o yoki g bilan tugasa ('Video'), yopuvchi tirnoq o'/g' ning bir qismi emas.
// Keyingi belgi ham apostrof bo'lsa ('tog''), so'zdagi apostrof haqiqiy g' — tegilmaydi.
function convertMatch(word, offset, chunk) {
  const opensWithQuote = isApos(chunk[offset - 1])
  const endsWithApos = word.length > 1 && isApos(word[word.length - 1])
  const nextIsApos = isApos(chunk[offset + word.length])
  if (opensWithQuote && endsWithApos && !nextIsApos) {
    return convertWord(word.slice(0, -1)) + word[word.length - 1]
  }
  return convertWord(word)
}

export function toCyrillic(text) {
  if (text === null || text === undefined || text === '') return ''
  return String(text)
    .split(/(\s+)/)
    .map(chunk => (SKIP_CHUNK_RE.test(chunk) ? chunk : chunk.replace(WORD_RE, convertMatch)))
    .join('')
}
