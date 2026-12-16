# Landing sahifa va arizalar — qisqa dizayn

**Sana:** 2026-12-16 · **Holat:** foydalanuvchi ma'qulladi ("Do it")

## Maqsad
Boshqa tashkilotlarni platformaga jalb qilish: o'z o'quvchilarini onlayn testdan o'tkazib, **o'z nomidan** QR kodli
sertifikat beradigan tashkilotlar uchun. Asosiy harakat — ariza qoldirish. Xodimlar/muddatlar nazorati asosiy mavzu emas.

## Qarorlar
- **Manzil:** `/` (o'zbekcha, lotin) va `/ru/` (ruscha) — tayyor statik HTML (SEO uchun). Tizim (`/login`, `/dashboard`, ...),
  `/test/:token`, `/sertifikat/:code` hozirgidek Vue'da.
- **Bog'lanish (A):** sahifadagi shakl → `POST /api/public/leads` → `leads` jadvali; admin sidebar'ida **"Arizalar"**
  (yangi arizalar nishoni, holat: Yangi / Bog'lanildi / Yopildi). Spamga qarshi: yashirin "honeypot" maydon + so'rovlar
  cheklovi. Telegram xabarnomasi yo'q (B tanlanmadi).
- **Aloqa:** +998 97 515 05 10 · info@mehnatmuhofazasi.uz. Telegram, manzil, yuridik nom berilmagan — sahifada yo'q.
- **Tariflar** (mening taklifim, foydalanuvchi e'tiroz bildirmadi): Sinov — bepul, 10 test; Boshlang'ich — 25 000 so'm/o'quvchi;
  Korxona — 100 test 2 000 000 so'm; Korporativ — yiliga 500+ test, 15 000 so'm/test. Narx va barcha matnlar bitta faylda.
- **SEO:** title/description, Open Graph rasmi, `hreflang` uz↔ru, JSON-LD (Organization, Service+Offer, FAQPage),
  `sitemap.xml`, `robots.txt` (tizim, test va sertifikat havolalari indekslanmaydi).
- **Matn faqat haqiqiy imkoniyatlar haqida:** havola orqali test (o'quvchiga login kerak emas), bazalardan tasodifiy savollar,
  taymer, real vaqtda kuzatuv, o'z nomidan QR kodli sertifikat, imzolangan nusxa QR orqali, Excel import, ma'lumotlar ajratilgan.

## Yondashuvlar
1. **Statik HTML, kichik Node skript bilan yig'iladi (tanlandi):** `frontend/landing/content.mjs` (uz/ru matn va narxlar) +
   `build.mjs` → `dist/index.html`, `dist/ru/index.html`. nginx `location = /` uni beradi. Google to'liq o'qiydi, JS'siz ishlaydi.
2. Vue ichida landing route — HTML bo'sh keladi, SEO yomon. Rad etildi.
3. SSR/prerender plagini — ortiqcha murakkablik. Rad etildi.

## Builder uchun ochiq
Vizual uslub, matn tafsilotlari, OG rasmi dizayni.
