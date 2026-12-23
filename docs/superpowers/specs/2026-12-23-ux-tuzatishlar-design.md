# UX tuzatishlari — qisqa dizayn

**Sana:** 2026-12-23 · **Holat:** foydalanuvchi tasdiqlagan ("ha, boshla")

## Maqsad
Barcha sahifalar tekshiruvida topilgan kamchiliklarni tuzatish: ma'lumot jimgina yo'qolmasin, xatolar ko'rinsin, matnlar o'zbekcha bo'lsin, telefonda ishlasin, bildirishnomalar haqiqatan yaratilsin.

## Qarorlar
- **O'chirish** (foydalanuvchi qarori: bo'lim va lavozim; qolgani — mening taklifim, tasdiqlangan):
  - Bo'lim o'chirilsa xodimlar qoladi, `department_id` bo'shaydi (FK `nullOnDelete`). Tasdiq oynasi xodimlar sonini aytadi.
  - Lavozim ishlatilayotgan bo'lsa o'chmaydi: 422 "Bu lavozimda N ta xodim bor. Avval ularni boshqa lavozimga o'tkazing."
  - Imtihon turi davriy imtihonlarda ishlatilayotgan bo'lsa o'chmaydi: 422 "Bu turda N ta davriy imtihon bor. Avval ularni o'chiring."
  - Davriy imtihon va tashkilot o'chirishda tasdiq oynasi nima o'chishini sonlar bilan aytadi.
  - Lavozim/tur cheklovi controller'da (bazada `restrict` emas: tashkilot o'chirilganda kaskadlar tartibi tufayli `restrict` tashkilotni o'chirishni buzadi).
- **Xatolar:** axios interceptor + umumiy snackbar. O'zgartiruvchi so'rovlar (POST/PUT/PATCH/DELETE) xatosi va GET'ning 5xx/tarmoq xatosi o'zbekcha xabar bo'lib chiqadi. 401 — hozirgidek login'ga. Xatoni o'zi ko'rsatadigan joylar va fon so'rovlari `silent: true` bilan chiqarib tashlanadi.
- **O'zbekcha:** `lang/uz/validation.php` (qoidalar + maydon nomlari), `config/app.php` locale standarti `uz` (fallback `en`). Vuetify uchun o'zbekcha matnlar (`en` ustiga).
- **Telefon:** 960px dan kichik ekranda drawer `temporary`, header'da ☰; band tanlanganda yopiladi; rail faqat katta ekranda.
- **Mayda:** davriy imtihon tahrirlashda `exam_date` `YYYY-MM-DD`; sarlavhalar router `meta.title` orqali; `/settings/users` va `/settings/leads` faqat admin (`meta.adminOnly` → Dashboard).
- **Bildirishnomalar:** `exams:check-notifications` har kuni 08:00 (Asia/Tashkent); Docker'da `scheduler` xizmati (`php artisan schedule:work`, entrypoint migratsiyasiz).

## Yondashuvlar
- Xatolar: (A, tanlandi) bitta interceptor — 39 joyni birdan yopadi, yangi sahifalar avtomatik qamraladi; (B) har bir `catch`ni qo'lda tuzatish — ko'p, nomuvofiq, yangi joylarda yana unutiladi.
- Rejalashtirish: (A, tanlandi) compose `scheduler` xizmati — serverda qo'shimcha sozlash yo'q; (B) host cron — server qo'lda sozlanadi, deployda unutiladi.

## Doiradan tashqari
Arxivlash (soft delete); natijalar/sertifikatlarni o'chirishdagi qoidalar; hisobotlar dizayni.
