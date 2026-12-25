import { test } from 'node:test'
import assert from 'node:assert/strict'
import { toCyrillic } from './translit.js'

function check(pairs) {
  for (const [input, expected] of pairs) assert.equal(toCyrillic(input), expected, `input: ${input}`)
}

test('harflar va digraflar', () => {
  check([["Sexda yong'in chiqsa, birinchi navbatda nima qilinadi?", 'Цехда ёнғин чиқса, биринчи навбатда нима қилинади?']])
})

test("o' va g' apostrof turlari", () => {
  check([
    ['Oʻzbekiston', 'Ўзбекистон'],
    ['g‘isht', 'ғишт'],
    ['bo`lim', 'бўлим'],
    ["yo'q", 'йўқ'],
  ])
})

test('tutuq belgisi', () => {
  check([
    ["ma'lumot", 'маълумот'],
    ["san'at", 'санъат'],
    ["e'tibor", 'эътибор'],
    ["A'lo", 'Аъло'],
    ["Is'hoq", 'Исҳоқ'],
  ])
})

test('e qoidasi', () => {
  check([
    ['ekran', 'экран'],
    ['Ekranni ulashish', 'Экранни улашиш'],
    ['poeziya', 'поэзия'],
    ['kelgan', 'келган'],
  ])
})

test('y bilan', () => {
  check([
    ['yer', 'ер'],
    ['Yevropa', 'Европа'],
    ['obyekt', 'объект'],
    ['kelyapti', 'келяпти'],
    ['yuk', 'юк'],
    ['kiyim', 'кийим'],
  ])
})

test('ts va siya', () => {
  check([
    ['ketsa', 'кетса'],
    ['evakuatsiya', 'эвакуация'],
    ['aksiya', 'акция'],
    ['ratsional', 'рационал'],
    ['pensiya', 'пенсия'],
  ])
})

test("lug'at", () => {
  check([
    ['sement', 'цемент'],
    ['Sexlar', 'Цехлар'],
    ['litsenziya', 'лицензия'],
    ['protsess', 'процесс'],
    ['sisterna', 'цистерна'],
    ['konsentratsiyasi', 'концентрацияси'],
    ['konferensiya', 'конференция'],
  ])
})

test('oy nomlari', () => {
  check([
    ['oktabr', 'октябрь'],
    ['Sentabrda', 'Сентябрда'],
    ['yanvar', 'январь'],
  ])
})

test('katta harflar', () => {
  check([
    ['SHAXS', 'ШАХС'],
    ['Shaxs', 'Шахс'],
    ['SEX', 'ЦЕХ'],
    ['MCHJ', 'МЧЖ'],
  ])
})

test("o'zgarmaydiganlar", () => {
  check([
    ['Imtihon ID si', 'Имтиҳон ID си'],
    ['Chrome yoki Edge', 'Chrome ёки Edge'],
    ['https://mehnatmuhofazasi.uz/test', 'https://mehnatmuhofazasi.uz/test'],
    ['info@mehnatmuhofazasi.uz', 'info@mehnatmuhofazasi.uz'],
    ['12:05, 3/10 ball', '12:05, 3/10 балл'],
  ])
})

test('tirnoq va kirill', () => {
  check([
    ["'Kamera' tugmasi", "'Камера' тугмаси"],
    ['Цех xodimi', 'Цех ходими'],
  ])
})

test("bo'sh qiymat", () => {
  assert.equal(toCyrillic(null), '')
  assert.equal(toCyrillic(undefined), '')
  assert.equal(toCyrillic(''), '')
})

test("rim raqamlari o'zgarmaydi", () => {
  check([
    ['II guruh', 'II гуруҳ'],
    ['III guruh', 'III гуруҳ'],
    ['IV guruh', 'IV гуруҳ'],
    ['I guruh', 'I гуруҳ'],
    ['XII bob', 'XII боб'],
    ['220 V', '220 В'],
    ['IIV', 'ИИВ'],
  ])
})

test("o yoki g bilan tugagan so'zdan keyingi yopuvchi tirnoq", () => {
  check([
    ["'Video' tugmasi", "'Видео' тугмаси"],
    ['‘Avto’ rejim', '‘Авто’ режим'],
    ["'tog'' so'zi", "'тоғ' сўзи"],
    ["bog' va tog'", 'боғ ва тоғ'],
  ])
})

test("sxemasiz sayt manzili o'zgarmaydi", () => {
  check([
    ['lex.uz saytida', 'lex.uz сайтида'],
    ['Batafsil: mehnat.uz/qonun', 'Батафсил: mehnat.uz/qonun'],
  ])
})
