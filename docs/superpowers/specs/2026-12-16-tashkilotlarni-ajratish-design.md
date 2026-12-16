# Tashkilotlarni ajratish va tashkilotga tegishli savollar bazalari — dizayn hujjati

**Sana:** 2026-12-16
**Holat:** tasdiqlangan dizayn (2026-12-16), reja kutilmoqda

## 1. Maqsad va sabab

Tizim boshqa tashkilotlarni ham mijoz sifatida jalb qilishga tayyorlanmoqda (keyingi ish — landing sahifa va tariflar). Shuning uchun har bir tashkilot faqat o'z ma'lumotini ko'rishi va o'zgartirishi shart. Hozir:

- "Hisobotlar → Tashkilotlar" operatorga barcha tashkilotlar statistikasini ko'rsatadi;
- xodim, bo'lim, lavozim, buyruq, davriy imtihon, natija va boshqalarni **ID bo'yicha ochish, tahrirlash, o'chirish** tashkilotni tekshirmaydi — operator manzildagi raqamni almashtirib boshqa tashkilot ma'lumotini ko'radi yoki o'chiradi;
- imtihon turlari va savollar bazalari hammaga umumiy; imtihon turlarini istalgan operator o'zgartira oladi.

Foydalanuvchi talabi (so'zma-so'z ma'nosi): *"Tashkilotlar birini ma'lumotlarini ko'rmasin"*; *"Savollar bazalari ham har tashkilotning o'ziniki bo'lsin. Savollar bazasini o'zi yaratgan tashkilot o'zi ko'ra olsin va undan foydalana olsin."* Imtihon turlari bo'yicha foydalanuvchi **A variantini** tanladi: imtihon turlari ham har tashkilotning o'ziniki.

### Maqsadlar

- Operator (va tashkilotga biriktirilgan auditor) faqat o'z tashkiloti ma'lumotini ko'radi, yaratadi, o'zgartiradi, o'chiradi — ro'yxatda ham, ID bo'yicha ochishda ham.
- Boshqa tashkilot yozuviga ishora qilib bo'lmaydi (masalan, o'z imtihoniga boshqa tashkilot xodimini yoki imtihon turini biriktirish).
- Imtihon turlari, savollar bazalari, savollar va test tarkibi tashkilotga tegishli. Operator o'z tashkiloti uchun ularni yaratadi va boshqaradi.
- Admin (platforma egasi) hamma tashkilotni ko'radi va boshqaradi; yaratishda tashkilotni tanlaydi.
- Mavjud ma'lumot yo'qolmaydi: har bir tashkilot avval foydalana olgan imtihon turi va bazalardan foydalanishda davom etadi.

### Maqsad emas

- Bitta mijoz kompaniyaning bir nechta filiali bir-birini ko'rishi (tashkilotlar ierarxiyasi). Har bir tashkilot alohida.
- Yangi yaratilgan tashkilotga tayyor imtihon turi/bazalarni avtomatik berish yoki admin uchun "boshqa tashkilotga nusxalash" amali. Yangi tashkilot bo'sh boshlanadi (operator o'zi yaratadi yoki Excel'dan import qiladi); kerak bo'lsa keyingi ishda qo'shiladi.
- To'lov/billing, tashkilot o'zini ro'yxatdan o'tkazishi.
- Sertifikat sozlamalari va sertifikat turlari — ular umumiy (o'quv markazi — platforma egasiniki) bo'lib qoladi, faqat admin o'zgartiradi.

### Anti-maqsadlar (texnik ishlasa ham muvaffaqiyatsizlik)

- Biror endpoint operatorga boshqa tashkilot ma'lumotini qaytarsa yoki o'zgartirishga ruxsat bersa.
- Migratsiyadan keyin biror tashkilotning ishlab turgan testi buzilsa (tarkib bo'sh qolsa, savollar yo'qolsa).
- Tashkilotsiz operator hammani ko'radigan bo'lib qolsa (hozir shunday — "tashkilot yo'q = cheklov yo'q").

## 2. Cheklovlar

- Laravel 13 / PHP 8.3, MySQL 8, Vue 3 + Vuetify 3; production Docker'da, har konteyner ishga tushganda `migrate --force` `set -e` bilan bajariladi — migratsiya **qayta ishga tushirishga chidamli** bo'lishi shart (oldingi migratsiyalar shu uslubda).
- Production bazada haqiqiy ma'lumot bor; migratsiyadan oldin zaxira olinadi (README'da allaqachon yozilgan).
- Mahalliy kompyuterda PHP va MySQL endi o'rnatilmagan — testlar Docker orqali ishga tushiriladi (quruvchi sozlaydi).
- Mavjud xatti-harakat bilan muvofiqlik: boshqa tashkilot yozuviga murojaat **403** qaytaradi (sertifikat, monitoring, natija testlari shuni kutadi).

## 3. Yondashuvlar

### 3.1 Imtihon turlari (foydalanuvchi tanladi)

| | Tavsif | Narxi |
|---|---|---|
| **A (tanlandi)** | Imtihon turi, savollar bazasi, savollar va test tarkibi — hammasi tashkilotga tegishli | To'liq ajratish, sodda qoida; mavjud umumiy turlar tashkilotlarga nusxalanadi |
| B | Imtihon turlari umumiy katalog (faqat admin), har tashkilot o'z bazalaridan alohida tarkib tuzadi | Nomlar bir xil qoladi; lekin test vaqti/o'tish bali ham tashkilot bo'yicha alohida kerak bo'lib, model murakkablashadi |

### 3.2 Cheklovni qanday amalga oshirish (quruvchining chaqiruvi emas — mening chaqiruvim)

| | Tavsif | Narxi |
|---|---|---|
| **1 (tanlandi)** | Bitta umumiy yordamchi (tashkilot doirasi qoidasi) + har controllerda aniq tekshiruv | Loyihadagi mavjud uslubga mos, ko'rinib turadi, testlash oson; har yangi endpointda esdan chiqmasligi kerak — buni testlar qoplaydi |
| 2 | Eloquent global scope'lar (har modelga avtomatik filtr) | Avtomatik, lekin yashirin: fon buyrug'i (bildirishnomalar), admin oqimlari va public test endpointlarida kutilmagan natija beradi |
| 3 | Laravel Policy'lar | Toza, lekin loyihada hozir ishlatilmaydi; ko'p fayl, foydasi 1-yondashuvdan oshmaydi |

## 4. Rollar va doira qoidasi

Yagona qoida (bitta joyda — masalan `App\Support\OrgScope`):

| Foydalanuvchi | Doira |
|---|---|
| `admin` | hamma tashkilot |
| `operator`, `organization_id` bor | faqat o'sha tashkilot |
| `operator`, `organization_id` yo'q | **hech narsa** (fail-closed; hozirgi "hammasi" xatti-harakati tuzatiladi) |
| `auditor`, `organization_id` bor | faqat o'sha tashkilot (faqat Monitoring) |
| `auditor`, `organization_id` yo'q | hamma tashkilot (faqat Monitoring — foydalanuvchi oldin shunday tanlagan) |

Yordamchi beradigan imkoniyatlar (nomlari quruvchiga):
- ro'yxat so'roviga doira filtri qo'llash (to'g'ridan-to'g'ri `organization_id` ustuni yoki bog'liqlik orqali, masalan `periodicExam.organization_id`);
- bitta yozuvning tashkilotini tekshirish → doiradan tashqari bo'lsa 403;
- yaratishda tashkilotni aniqlash: operator uchun har doim o'z tashkiloti (so'rovdagi `organization_id` e'tiborga olinmaydi yoki boshqasi bo'lsa 403); admin uchun `organization_id` majburiy.

Monitoring, sertifikatlar, dashboard, natijalar va boshqa joylardagi hozirgi `role === 'operator' && organization_id` tekshiruvlari shu yordamchiga o'tkaziladi.

## 5. Qamrov: har bir endpoint

| Bo'lim | Ro'yxat | ID bo'yicha (ko'rish/tahrir/o'chirish va boshqa amallar) | Yaratish/tahrirda ishora qilinadigan yozuvlar |
|---|---|---|---|
| Xodimlar (+ imtihon tarixi, kelgusi imtihonlar) | bor (o'zgarishsiz) | **qo'shiladi** | bo'lim va lavozim xodim tashkilotiga tegishli bo'lishi shart |
| Bo'limlar, Lavozimlar, Buyruqlar | bor | **qo'shiladi** | — |
| Davriy imtihonlar (+ boshlash, tugatish, xodimlari) | bor | **qo'shiladi** | imtihon turi, buyruq, sertifikat turi*, xodimlar — imtihon tashkilotiga tegishli (*sertifikat turi umumiy) |
| Natijalar (+ ommaviy, qoniqarsizlar) | bor | **qo'shiladi** (o'chirish allaqachon bor) | xodim va buyruq imtihon tashkilotiga tegishli |
| Qayta topshirish | bor | **qo'shiladi** | — |
| Test havolalari (o'chirish) | bor | **qo'shiladi** | — |
| Hisobotlar: xodimlar, imtihonlar | bor | — | — |
| Hisobotlar: tashkilotlar | **qo'shiladi**: operator faqat o'z tashkiloti qatorini oladi | — | — |
| Hisobotlar: yillik reja | imtihonlar bor; **imtihon turlari doiraga qo'shiladi** | — | — |
| Dashboard | bor (yordamchiga o'tkaziladi, tashkilotsiz operator — bo'sh) | — | — |
| Tashkilotlar | bor | bor | yaratish/tahrir faqat admin (o'zgarishsiz) |
| **Imtihon turlari** (+ kalendar, oy bo'yicha) | **yangi: doira bo'yicha** | **qo'shiladi** | yaratishda tashkilot (4-bo'lim qoidasi) |
| **Test tarkibi** | — | **qo'shiladi** (imtihon turi orqali) | bazalar imtihon turi tashkilotiga tegishli bo'lishi shart |
| **Savollar bazalari, savollar, Excel import** | **yangi: doira bo'yicha** | **qo'shiladi** (savol — bazasi orqali) | yaratishda tashkilot (4-bo'lim qoidasi) |
| Sertifikatlar, Monitoring | bor | bor | — |
| Sertifikat turlari va sozlamalari, Foydalanuvchilar | umumiy / faqat admin — o'zgarishsiz | | |
| Bildirishnomalar | foydalanuvchiga tegishli — o'zgarishsiz | | |

**O'chirish himoyasi (yangi):** o'tgan test sessiyalarida ishlatilgan savolni yoki shunday savoli bor bazani o'chirib bo'lmaydi — 422 `Bu savol o'tgan testlarda ishlatilgan — o'chirib bo'lmaydi` (baza uchun: `Bazadagi savollar o'tgan testlarda ishlatilgan — o'chirib bo'lmaydi`). Tahrirlash ruxsat etiladi. Sabab: endi operatorlar ham o'chira oladi, tarix jim o'chib ketmasligi kerak.

**Ruxsatlardagi o'zgarish:** savollar bazalari, savollar, import va test tarkibini yozish hozir faqat admin uchun (oldingi qaror). Endi **operator o'z tashkiloti uchun** yozadi; admin — hamma uchun. Imtihon turlarini yozish: operator — o'z tashkiloti, admin — hamma (hozir umumiy va himoyasiz).

## 6. Ma'lumotlar modeli

- `exam_types.organization_id` — FK `organizations`, NOT NULL, tashkilot o'chirilsa o'chadi.
- `question_banks.organization_id` — xuddi shunday.
- `question_banks.name` — endi **tashkilot ichida** yagona (`unique(organization_id, name)`), global emas.
- Boshqa jadvallarda o'zgarish yo'q.

## 7. Mavjud ma'lumotni ko'chirish

Qoida: **har bir tashkilot avval foydalana olgan narsadan foydalanishda davom etadi.**

1. **Imtihon turi T.** Uni ishlatgan tashkilotlar = T ga ishora qiluvchi davriy imtihonlarning tashkilotlari. Agar hech kim ishlatmagan bo'lsa — T avval hammaga ochiq edi, demak **barcha tashkilotlar**.
   - T shu ro'yxatdagi eng kichik ID li tashkilotga beriladi; qolgan har bir tashkilot uchun T nusxasi yaratiladi (barcha maydonlari bilan), o'sha tashkilotning davriy imtihonlari nusxaga ko'chiriladi, T ning test tarkibi qatorlari nusxaga ko'chiriladi.
2. **Savollar bazasi B.** Kerak bo'lgan tashkilotlar = 1-qadamdan keyin B ni tarkibida ishlatayotgan imtihon turlarining tashkilotlari; hech qaysi tur ishlatmasa — barcha tashkilotlar.
   - B eng kichik ID li tashkilotga beriladi; qolganlari uchun B nusxasi **savollari bilan** yaratiladi va o'sha tashkilot turlarining tarkib qatorlari nusxaga yo'naltiriladi.
3. **Test tarixi har tashkilotning o'z nusxalariga ko'chiriladi.** Migratsiya har bir nusxalangan savol uchun "asl → nusxa" xaritasini (tashkilot bo'yicha) saqlaydi va har tashkilot test sessiyalaridagi `exam_session_questions.question_id` ni (`exam_sessions → periodic_exams.organization_id` orqali) o'sha tashkilotning nusxasiga yo'naltiradi. Sabab: aks holda bir tashkilotning tarixi boshqa tashkilot tahrirlashi yoki o'chirishi mumkin bo'lgan savollarga bog'liq qolardi. Hozir hech qaysi turning tarkibida bo'lmagan, lekin tarixda ishlatilgan bazalar ham shu qoida bo'yicha: tarixda ishlatgan har tashkilotga nusxa (2-qadamdagi "kerak bo'lgan tashkilotlar"ga tarixdan foydalanganlar ham qo'shiladi).
4. Migratsiya qadamlarga bo'linadi va qayta ishga tushirishga chidamli: ustunlar `hasColumn` bilan, ma'lumot qadami faqat `organization_id` hali bo'sh yozuvlar uchun (tranzaksiyada), oxirida NOT NULL va FK.
5. `down()`: `organization_id` ustunlari va yangi unique indeks olib tashlanadi, bazaning global unique nomi qaytariladi — nomlar to'qnashsa, nusxa nomlariga ` (ID n)` qo'shiladi. Nusxalar o'chirilmaydi (hujjatlashtirilgan).
6. Bitta tashkilot bo'lgan bazada natija: hamma narsa o'sha tashkilotga o'tadi, nusxa yaratilmaydi.

## 8. Interfeys

- **Imtihon turlari sahifasi:** admin uchun "Tashkilot" ustuni va filtri; yaratish formasida admin tashkilotni tanlaydi (majburiy), operatorda bu maydon yo'q. Kalendar ko'rinishi ham doira bo'yicha.
- **Savollar bazalari sahifasi:** operator ham yaratadi, tahrirlaydi, o'chiradi, savol qo'shadi, import qiladi (hozir yashirilgan tugmalar operatorga ochiladi); admin uchun "Tashkilot" ustuni va yaratishda tashkilot tanlash.
- **Test tarkibi oynasi:** baza ro'yxatida faqat shu imtihon turi tashkilotining bazalari; operator tahrirlay oladi (hozir faqat ko'radi).
- **Davriy imtihon shakli:** imtihon turi ro'yxati tanlangan tashkilotning turlari bilan cheklanadi; tashkilot almashtirilsa tanlangan tur tozalanadi.
- **Hisobotlar:** "Tashkilotlar" bo'limi faqat admin uchun ko'rinadi (operatorga API ham faqat o'z qatorini beradi).
- Boshqa sahifalar o'zgarmaydi — ularning ma'lumoti API'da doiralanadi.

## 9. Xatolar

| Holat | Javob |
|---|---|
| Doiradan tashqari yozuvni ochish/o'zgartirish/o'chirish | 403 |
| Operator boshqa tashkilot nomidan yaratishga urinsa | o'z tashkilotiga yoziladi yoki 403 — quruvchi bittasini tanlab barcha bo'limlarda bir xil qo'llaydi |
| Boshqa tashkilot yozuviga ishora (xodim, bo'lim, imtihon turi, baza, buyruq) | 422, maydon bo'yicha o'zbekcha xabar |
| Admin yaratishda tashkilot tanlamasa | 422 |
| Tashkilotsiz operator | ro'yxatlar bo'sh, ID bo'yicha 403 |

## 10. Testlar

- **Ajratish to'plami:** ikki tashkilot (A, B) ma'lumoti bilan, A operatori uchun 5-bo'limdagi har bir qator bo'yicha: B yozuvini ID bilan ochish/tahrirlash/o'chirish → 403; ro'yxatda B yozuvi yo'q; B yozuviga ishora qilib yaratish → 422/403. Admin uchun hammasi ochiq. Tashkilotsiz operator — bo'sh/403.
- **Hisobotlar:** A operatori `reports/organizations` da faqat A qatori; yillik rejada faqat A imtihon turlari.
- **O'chirish himoyasi:** tarixda ishlatilgan savol va bazani o'chirish → 422; ishlatilmaganini o'chirish mumkin.
- **Bazalar va turlar:** operator o'z tashkilotida baza, savol, import, imtihon turi, tarkib yaratadi; boshqa tashkilot bazasini tarkibga qo'sha olmaydi; ikki tashkilotda bir xil nomli baza bo'lishi mumkin, bitta tashkilotda — yo'q.
- **Migratsiya** (`DatabaseMigrations`): ikki tashkilot ishlatgan tur → ikkalasida alohida tur, davriy imtihonlar to'g'ri ko'chgan, tarkib nusxalangan; umumiy baza → har tashkilotda savollari bilan nusxa; B tashkilotining eski test javoblari B nusxasidagi savollarga ishora qiladi (A savollariga emas); hech kim ishlatmagan tur/baza → har tashkilotda; bitta tashkilotli baza → nusxasiz; qayta ishga tushirish xatosiz; mavjud test (onlayn test va sertifikat oqimi) migratsiyadan keyin ishlaydi.
- **Regressiya:** mavjud barcha testlar (fixture'lar yangi ustunlarga moslanadi).
- **Brauzer (Playwright):** A operatori bilan kirib B ma'lumotiga manzil orqali kirish urinishi; Hisobotlarda "Tashkilotlar" yo'q; operator baza yaratib, tarkibga qo'shib, test havolasi yaratadi.

## 11. Quruvchiga qoldirilgan

- Yordamchining aniq nomi va shakli (trait yoki klass), fixture'larni moslash.
- 9-bo'limdagi "boshqa tashkilot nomidan yaratish" uchun bitta yondashuv (majburan o'z tashkiloti yoki 403).
- `DatabaseSeeder` dagi imtihon turlarini markaziy tashkilotga biriktirish.
- Docker orqali test muhitini tayyorlash (PHP 8.3 + MySQL 8, `muhofaza_test`).

## 12. Mening chaqiruvlarim (foydalanuvchi tekshirishi uchun)

- Cheklov — umumiy yordamchi + aniq tekshiruvlar (3.2).
- Tashkilotsiz operator hech narsa ko'rmaydi.
- Hech kim ishlatmagan imtihon turi va bazalar **har bir tashkilotga** nusxalanadi (avval hammaga ochiq bo'lgani uchun).
- Sertifikat turlari va sozlamalari umumiy qoladi.
- "Hisobotlar → Tashkilotlar" bo'limi operatordan yashiriladi.
- (Tekshiruvdan keyin) har tashkilotning test tarixi o'z nusxalariga ko'chiriladi; tarixda ishlatilgan savol/bazani o'chirish bloklanadi.
- (Tekshiruvdan keyin) yangi tashkilot bo'sh boshlanadi.
