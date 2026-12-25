# Test sahifasida kirill alifbosi va katta shrift — amalga oshirish rejasi

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** `/imtihon` va `/test/:token` sahifalarida o'quvchi "Lotin | Кирилл" va shrift o'lchamini (16/20/24px) tanlay olsin; kirill brauzerda avtomatik o'giriladi.

**Architecture:** Sof funksiya `toCyrillic()` (o'zbek lotin → kirill, qoidalar + soha lug'ati) node testlari bilan. Modul darajasidagi reaktiv holat (`useTestDisplay`: `script`, `fontLevel`, `tx()`), `localStorage` bilan. Uch sahifa komponenti matnlarini `tx()` orqali chiqaradi va `TestDisplayControls` boshqaruvini ko'rsatadi. Backend o'zgarmaydi.

**Tech Stack:** Vue 3 + Vuetify 3, `node --test`, Playwright (npx keshi, `channel: 'chrome'`) — API `page.route` bilan soxtalanadi.

**Spec:** `docs/superpowers/specs/2026-12-25-test-alifbo-shrift-design.md`

## Global Constraints

- Faqat frontend: `frontend/muhofaza/src`. Server, baza, admin sahifalari, sertifikat/guvohnoma o'zgarmaydi.
- Sahifalar: `views/public/ExamAccessView.vue`, `views/public/TestSessionView.vue`, `components/proctoring/ProctorCheck.vue`.
- Boshlang'ich holat: lotin, 16px. Shrift darajalari aynan `[16, 20, 24]`.
- `localStorage` kalitlari: `test.script` (`'latn'|'cyrl'`), `test.fontLevel` (`'0'|'1'|'2'`).
- O'zgarmaydigan so'zlar: `ID`, `QR`, `SMS`, `PDF`, `IP`, `Chrome`, `Edge`, `Excel`; URL/email bo'lagi.
- Javoblar variant kaliti bo'yicha saqlanadi — alifbo almashtirish javob yubormaydi va o'zgartirmaydi.
- Izohlar o'zbekcha; commit trailer `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.

## Review Focus

- Bo'sh/`null`/`undefined` matn (`tx(null)`) — `''` qaytadi, yiqilmaydi (Task 1 testi).
- Tirnoq sifatidagi apostrof (`'Kamera'`) — `ъ` ga aylanmaydi (Task 1 testi).
- Kirill yoki aralash matn — kirill harflari o'zgarmay o'tadi (Task 1 testi).
- `localStorage` yo'q yoki xato beradi (maxfiy rejim) — standart holat, yiqilmaydi (Task 2 testi).
- Test o'rtasida alifbo almashtirilsa javob o'zgarmaydi va `PUT .../answer` yuborilmaydi; 24px da 1366px va 1024px kenglikda gorizontal aylantirish yo'q (Task 3 Playwright).

---

### Task 1: `toCyrillic` — o'zbek lotin → kirill

**Files:**
- Create: `frontend/muhofaza/src/utils/translit.js`
- Test: `frontend/muhofaza/src/utils/translit.test.js`

**Interfaces:**
- Produces: `export function toCyrillic(text: string|null|undefined): string`

- [ ] **Step 1: Write the failing tests** — `node:test` + `assert/strict`, har biri `assert.equal(toCyrillic(input), expected)`:

| test nomi | input → expected |
|---|---|
| `harflar va digraflar` | `"Sexda yong'in chiqsa, birinchi navbatda nima qilinadi?"` → `"Цехда ёнғин чиқса, биринчи навбатда нима қилинади?"` |
| `o' va g' apostrof turlari` | `"Oʻzbekiston"` → `"Ўзбекистон"`; `"g‘isht"` → `"ғишт"`; ``"bo`lim"`` → `"бўлим"`; `"yo'q"` → `"йўқ"` |
| `tutuq belgisi` | `"ma'lumot"` → `"маълумот"`; `"san'at"` → `"санъат"`; `"e'tibor"` → `"эътибор"`; `"A'lo"` → `"Аъло"`; `"Is'hoq"` → `"Исҳоқ"` |
| `e qoidasi` | `"ekran"` → `"экран"`; `"Ekranni ulashish"` → `"Экранни улашиш"`; `"poeziya"` → `"поэзия"`; `"kelgan"` → `"келган"` |
| `y bilan` | `"yer"` → `"ер"`; `"Yevropa"` → `"Европа"`; `"obyekt"` → `"объект"`; `"kelyapti"` → `"келяпти"`; `"yuk"` → `"юк"`; `"kiyim"` → `"кийим"` |
| `ts va siya` | `"ketsa"` → `"кетса"`; `"evakuatsiya"` → `"эвакуация"`; `"aksiya"` → `"акция"`; `"ratsional"` → `"рационал"`; `"pensiya"` → `"пенсия"` |
| `lug'at` | `"sement"` → `"цемент"`; `"Sexlar"` → `"Цехлар"`; `"litsenziya"` → `"лицензия"`; `"protsess"` → `"процесс"`; `"sisterna"` → `"цистерна"`; `"konsentratsiyasi"` → `"концентрацияси"`; `"konferensiya"` → `"конференция"` |
| `oy nomlari` | `"oktabr"` → `"октябрь"`; `"Sentabrda"` → `"Сентябрда"`; `"yanvar"` → `"январь"` |
| `katta harflar` | `"SHAXS"` → `"ШАХС"`; `"Shaxs"` → `"Шахс"`; `"SEX"` → `"ЦЕХ"`; `"MCHJ"` → `"МЧЖ"` |
| `o'zgarmaydiganlar` | `"Imtihon ID si"` → `"Имтиҳон ID си"`; `"Chrome yoki Edge"` → `"Chrome ёки Edge"`; `"https://mehnatmuhofazasi.uz/test"` → o'zgarmaydi; `"info@mehnatmuhofazasi.uz"` → o'zgarmaydi; `"12:05, 3/10 ball"` → `"12:05, 3/10 балл"` |
| `tirnoq va kirill` | `"'Kamera' tugmasi"` → `"'Камера' тугмаси"`; `"Цех xodimi"` → `"Цех ходими"` |
| `bo'sh qiymat` | `null` → `""`; `undefined` → `""`; `""` → `""` |

- [ ] **Step 2: Run to verify failure** — `cd frontend/muhofaza && node --test src/utils/translit.test.js` → FAIL (`Cannot find module` / `toCyrillic is not a function`).

- [ ] **Step 3: Implement `toCyrillic` in `src/utils/translit.js`** — algoritm:

```
APOS = ['\'', 'ʻ', 'ʼ', '’', '‘', '`']
So'z = /[A-Za-z](?:[A-Za-z]|[APOS](?=[A-Za-z])|(?<=[oOgG])[APOS])*/g  — har bir moslik alohida o'giriladi,
  qolgan belgilar (bo'shliq, raqam, tinish, kirill) o'zgarmaydi.
Bo'lak URL/email (`://`, `@`, `www.` atrofidagi bo'shliqsiz bo'lak) — butun bo'lak o'tkazib yuboriladi.
So'z KEEP ro'yxatida (aniq moslik) → o'zgarmaydi.
Lug'at (kichik harf, so'z boshi bo'yicha, eng uzun mos keladigani; `=` belgili yozuv faqat butun so'z):
  sex→цех, sement→цемент, =sirk→цирк, sirkul→циркул,
  sentr→центр, sentner→центнер, silindr→цилиндр, sikl→цикл, sisterna→цистерна, spets→спец,
  konsentr→концентр, litsenz→лиценз, litsey→лицей, protsess→процесс, protsent→процент,
  protsedur→процедур, konferens→конференц, kvitans→квитанц, instans→инстанц, distans→дистанц,
  yanvar→январ, fevral→феврал, aprel→апрел, iyun→июн, iyul→июл, sentabr→сентябр, oktabr→октябр,
  noyabr→ноябр, dekabr→декабр. Oy nomlari so'zning o'zi bo'lsa (qo'shimchasiz) oxiriga "ь".
  Lug'atdan keyingi qism quyidagi qoidalar bilan, oldingi harf konteksti lug'at oxiridan olinadi.
Harf qoidalari (chapdan o'ngga, birinchi mos keladigani):
  o+APOS→ў, g+APOS→ғ, s+APOS+h→сҳ, sh→ш, ch→ч,
  "tsiya"→ция, "tsion"→цион, "ksiya"→кция, "ksion"→кцион,
  y+o (keyin APOS emas)→ё, yu→ю, ya→я,
  ye → so'z boshida yoki unlidan keyin "е", undoshdan keyin "ъе",
  e → so'z boshida yoki unli/APOS dan keyin "э", aks holda "е",
  qolgan APOS (harflar orasida) → ъ,
  yakka: a→а b→б d→д f→ф g→г h→ҳ i→и j→ж k→к l→л m→м n→н o→о p→п q→қ r→р s→с t→т u→у v→в x→х y→й z→з c→с w→в
  Unlilar: a e i o u (va o').
Harf o'lchami: manba birligining birinchi harfi katta bo'lsa natija katta; so'z butunlay katta harf
  (2+ harf) bo'lsa butun natija katta harf.
```

- [ ] **Step 4: Run tests** — `node --test src/utils/translit.test.js` → hammasi PASS.

- [ ] **Step 5: Commit** — `git add src/utils/translit.js src/utils/translit.test.js && git commit -m "feat(test-alifbo): o'zbek lotin → kirill o'girish"`

---

### Task 2: Ko'rinish holati va boshqaruv komponenti

**Files:**
- Create: `frontend/muhofaza/src/utils/testDisplay.js` (sof funksiyalar)
- Create: `frontend/muhofaza/src/composables/useTestDisplay.js` (reaktiv holat)
- Create: `frontend/muhofaza/src/components/public/TestDisplayControls.vue`
- Test: `frontend/muhofaza/src/utils/testDisplay.test.js`

**Interfaces:**
- Consumes: `toCyrillic` (Task 1).
- Produces:
  - `utils/testDisplay.js`: `export const FONT_SIZES = [16, 20, 24]`; `export function readPrefs(storage): { script: 'latn'|'cyrl', fontLevel: 0|1|2 }`; `export function writePrefs(storage, prefs): void`; `export function translate(script, text): string`.
  - `composables/useTestDisplay.js`: `export function useTestDisplay(): { script: Ref, fontLevel: Ref, fontSize: ComputedRef<number>, tx: (text) => string, setScript(s), setFontLevel(n) }` — bitta umumiy holat (modul darajasidagi `ref`lar, birinchi chaqiriqda `readPrefs(window.localStorage)`), o'zgarganda `writePrefs`.
  - `TestDisplayControls.vue`: propsiz. "Lotin" | "Кирилл" `v-btn-toggle` (yorliqlar o'girilmaydi), "A−" / "A+" tugmalari (chegarada `disabled`), `aria-label`: "Shriftni kichraytirish" / "Shriftni kattalashtirish" (`tx` orqali).

- [ ] **Step 1: Write the failing tests** (`testDisplay.test.js`):
  - `readPrefs standart`: `readPrefs({ getItem: () => null })` → `{ script: 'latn', fontLevel: 0 }`.
  - `readPrefs saqlangan`: `test.script='cyrl'`, `test.fontLevel='2'` → `{ script: 'cyrl', fontLevel: 2 }`.
  - `readPrefs noto'g'ri qiymat`: `'xx'` va `'7'` → `{ script: 'latn', fontLevel: 0 }`.
  - `readPrefs storage xato beradi`: `getItem` `throw` qiladi, shuningdek `storage` `undefined` → standart, yiqilmaydi.
  - `writePrefs`: `setItem('test.script','cyrl')` va `setItem('test.fontLevel','1')` chaqiriladi; `setItem` `throw` qilsa yiqilmaydi.
  - `translate`: `translate('latn', "Testni boshlash")` → `"Testni boshlash"`; `translate('cyrl', "Testni boshlash")` → `"Тестни бошлаш"`; `translate('cyrl', null)` → `""`.
- [ ] **Step 2: Run** — `node --test src/utils/testDisplay.test.js` → FAIL (modul yo'q).
- [ ] **Step 3: Implement** `utils/testDisplay.js`, `composables/useTestDisplay.js`, `TestDisplayControls.vue` yuqoridagi interfeys bo'yicha.
- [ ] **Step 4: Run** — `node --test src/utils/testDisplay.test.js` → PASS; `npm run build` → `✓ built`.
- [ ] **Step 5: Commit** — `git add src/utils/testDisplay.js src/utils/testDisplay.test.js src/composables/useTestDisplay.js src/components/public/TestDisplayControls.vue && git commit -m "feat(test-alifbo): alifbo va shrift holati, boshqaruv tugmalari"`

---

### Task 3: Sahifalarni ulash va brauzerda tekshirish

**Files:**
- Modify: `frontend/muhofaza/src/views/public/ExamAccessView.vue`
- Modify: `frontend/muhofaza/src/views/public/TestSessionView.vue`
- Modify: `frontend/muhofaza/src/components/proctoring/ProctorCheck.vue`
- Modify: `README.md` (qisqa band)
- Test: Playwright skripti scratchpad'da (`t-alifbo.js`), repo'ga kirmaydi.

**Interfaces:**
- Consumes: `useTestDisplay()`, `TestDisplayControls` (Task 2).

- [ ] **Step 1: Write the failing Playwright script** — vite `npx vite --port 5180 --strictPort` (`VITE_API_BASE_URL=http://127.0.0.1:5180/api`), barcha `**/api/public/**` so'rovlari `page.route` bilan soxtalanadi (sessiya `pending`, `proctoring: 'none'`; `start` 2 ta savol qaytaradi, birinchisi `"Sexda yong'in chiqsa, birinchi navbatda nima qilinadi?"`; `PUT .../answer` sanaladi; `submit` natija qaytaradi). Tekshiruvlar:
  1. `/imtihon`: boshqaruv ko'rinadi; "Кирилл" bosilsa sarlavha `"Имтиҳонга кириш"`, tugma `"Давом этиш"`.
  2. `/test/T`: kirish oynasi kirillda (`"Тестни бошлаш"`), tanlov `/imtihon` dan saqlangan.
  3. Test boshlanganda savol `"Цехда ёнғин чиқса, биринчи навбатда нима қилинади?"`; javob tanlanadi (`PUT` = 1); "Lotin" ga o'tilsa savol lotinda, tanlangan javob saqlangan, `PUT` hali 1.
  4. "A+" ikki marta: savol matnining `font-size` = `24px`, javob yorlig'i ham `24px`; "A+" `disabled`; sahifa qayta yuklansa `24px` saqlanadi.
  5. 24px da 1366 va 1024 kenglikda `document.documentElement.scrollWidth <= clientWidth`.
  6. `ProctorCheck` (`proctoring: 'screen'`, kirill): `"Назорат текшируви"` va `"Testni boshlash"` ning kirill shakli ko'rinadi.
  7. Natija oynasi kirillda: baho chipi `"Аъло"` (natija `excellent`).
  8. `localStorage.clear()` dan keyin standart: lotin, 16px.
  
  Run: `node t-alifbo.js` → hozircha 1-band FAIL (boshqaruv yo'q).
- [ ] **Step 2: Ulash** — har uch faylda `const { tx, fontSize } = useTestDisplay()`; barcha ko'rinadigan matn (shablondagi matn, `label`, ternar ifodalar, `CURTAIN_REASONS`, `gradeText`, `kindTitle(...)` natijasi, `cameraErrorMessage`/`screenErrorMessage` natijasi, serverdan kelgan `message`, sessiyadagi nomlar va F.I.O., savol va javob matni) `tx()` orqali. `placeholder="XXXX-XXXX"` o'girilmaydi. `ExamAccessView` va `TestSessionView` da konteyner tepasida o'ngga tekislangan `<TestDisplayControls />`. `TestSessionView` ildiz `div` ga `:style="{ '--test-fs': fontSize + 'px' }"`; savol matni, `.answer-option :deep(.v-label)` va kirish oynasidagi ma'lumot qatorlari `font-size: var(--test-fs)`.
- [ ] **Step 3: Run** — `node t-alifbo.js` → hamma band PASS; `npm test` → barcha node testlari PASS; `npm run build` → `✓ built`.
- [ ] **Step 4: README** — "Onlayn test" bo'limiga: alifbo/shrift tanlovi brauzerda saqlanadi, kirill avtomatik o'giriladi, lug'at `src/utils/translit.js` da.
- [ ] **Step 5: Commit** — `git add src/views/public/ExamAccessView.vue src/views/public/TestSessionView.vue src/components/proctoring/ProctorCheck.vue ../../README.md && git commit -m "feat(test-alifbo): test sahifalarida kirill va katta shrift"`

## Yakuniy tekshiruv

- `cd frontend/muhofaza && npm test` → `fail 0`.
- `npm run build` → `✓ built`.
- `node t-alifbo.js` → barcha bandlar PASS.
