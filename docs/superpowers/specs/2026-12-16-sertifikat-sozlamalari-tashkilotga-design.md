# Sertifikat sozlamalari — har tashkilotga alohida (qisqa dizayn)

**Holat:** tasdiqlangan (2026-12-16)

## Maqsad va sabab

Platforma tashkilotlar uchun: ular o'z o'quvchilarini onlayn testdan o'tkazadi va **o'z nomidan** QR kodli sertifikat beradi (foydalanuvchi qarori: "B. Har bir tashkilot o'z nomidan"). Hozir sertifikat sozlamalari (muassasa nomi, 3 imzolovchi, shahar) butun tizim uchun bitta va faqat admin tahrirlaydi; sertifikat raqami butun platformada yagona. Landing sahifa "o'z nomingizdan sertifikat" deb va'da qilishidan oldin bu tuzatilishi kerak.

**Maqsadlar**
- Har bir tashkilotning o'z sertifikat sozlamasi; sertifikat imtihon tashkilotining sozlamasi bilan chiziladi.
- Operator o'z tashkiloti sozlamasini tahrirlaydi; admin tashkilotni tanlab istalganinikini.
- Sertifikat raqami **tashkilot ichida** yagona (A va B ikkalasi `0451` bera oladi; takror xabari boshqa tashkilot raqamini oshkor qilmaydi).

**Maqsad emas:** tashkilot logotipi; sertifikat turlarini tashkilotga ajratish; shablon dizaynini o'zgartirish.

**Anti-maqsad:** mavjud sertifikatlar yoki ularning PDF/QR'i o'zgarib ketishi; bir tashkilot boshqasining sozlamasini ko'rishi/o'zgartirishi.

## Yondashuvlar

1. **`certificate_settings` ga `organization_id` (har tashkilotga bitta yozuv)** — tanlandi. Mavjud model va maydonlar saqlanadi, faqat "joriy yozuv" tashkilot bo'yicha olinadi.
2. Maydonlarni `organizations` jadvalining o'ziga qo'shish — tashkilot modeli va uning API'si sertifikat tafsilotlari bilan aralashadi.
3. `organizations` da JSON ustun — validatsiya va migratsiya murakkablashadi, foyda yo'q.

## Qarorlar

- **Jadval:** `certificate_settings.organization_id` (unique, FK `organizations` cascadeOnDelete). `CertificateSetting::forOrganization(int $orgId): self` — yo'q bo'lsa bo'sh yozuv yaratadi. `current()` olib tashlanadi.
- **Migratsiya:** mavjud (eng birinchi) global yozuv qiymatlari **har bir mavjud tashkilotga** nusxalanadi; global yozuv o'chiriladi. Qayta ishga tushirishga chidamli (`hasColumn` / mavjud yozuvni tekshirish). `down()`: birinchi tashkilot yozuvini global qilib qoldiradi.
- **API:** `GET /api/certificate-settings?organization_id=X` va `PUT /api/certificate-settings` (`organization_id` bilan). Admin — `organization_id` majburiy (`Tashkilotni tanlang`), operator — o'z tashkiloti (boshqasi → 403), tashkilotsiz operator → 403. Route admin guruhidan chiqariladi (auditor baribir yopiq).
- **Sertifikat:** `CertificateService::buildData` va `missingFieldWarnings` imtihon tashkilotining sozlamasini oladi. Allaqachon chiqarilgan sertifikatlar o'z `data` suratini saqlaydi — o'zgarmaydi (qayta yaratilganda yangi sozlama olinadi, avvalgidek).
- **Raqam:** `certificates.organization_id` qo'shiladi (imtihondan to'ldiriladi, yangi sertifikatda o'rnatiladi), unique `number` → unique (`organization_id`, `number`). `setNumber`, `setNumbers` va controller tekshiruvlari tashkilot ichida.
- **Interfeys:** "Sertifikat sozlamalari" sahifasi operatorga ham ochiladi (sidebar). Admin uchun tepada tashkilot tanlovi. "Sertifikat turlari" jadvali shu sahifada faqat adminga ko'rinadi (turlar umumiy katalog).
- **Sertifikat turlari umumiy katalog bo'lib qoladi** (mening qarorim: 36/72/288 soatlik standart kurs shakllari) — admin boshqaradi.
- **Yangi tashkilot** bo'sh sozlama bilan boshlanadi; sertifikat yaratishda "Sertifikat sozlamalari to'ldirilmagan" ogohlantirishi chiqadi.

## Quruvchiga qoldirilgan

Fayl/metod nomlari ichki tafsilotlari, UI joylashuvi mayda tafsilotlari.

## Testlar

Sozlamalar ajratilishi (A sertifikati A sozlamasi bilan, B — B bilan); operator ruxsatlari (o'ziniki — 200, boshqasi — 403, tashkilotsiz — 403); admin `organization_id` siz → 422; raqam tashkilot ichida (A va B bir xil raqam — OK, A ichida takror — 422); migratsiya (global qiymatlar har tashkilotga nusxalanadi, qayta ishga tushirish xavfsiz); mavjud sertifikat testlari yashil.
