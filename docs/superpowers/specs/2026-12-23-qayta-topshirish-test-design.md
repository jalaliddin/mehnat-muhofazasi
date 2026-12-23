# Qayta topshirish — onlayn test orqali — qisqa dizayn

**Sana:** 2026-12-23 · **Holat:** foydalanuvchi tasdiqlagan ("ha, zaxira qolsin, boshlang")

## Maqsad
Qoniqarsiz natija olgan xodim qayta topshirishni ham birinchi urinish kabi onlayn test orqali topshirsin. Natijani operator qo'lda emas, tizim baholasin (xolislik). Qo'lda baho kiritish zaxira sifatida qoladi.

## Hozirgi holat
- Qayta topshirish sahifasida faqat "Baho kirish": operator imtihonni tanlaydi, baho/ballni qo'lda yozadi (`POST /retakes/{result_id}`), eski natija `retake_required=false`, `retake_exam_id` bilan yopiladi.
- `exam_sessions` da `unique(periodic_exam_id, employee_id)` — bitta imtihonda xodimga bitta havola; yiqilgandan keyin ikkinchisini yaratib bo'lmaydi.
- Sertifikat sanasi `result->created_at` dan — qayta topshirish sertifikatida qayta topshirilgan kun chiqadi (o'zgartirish kerak emas).

## Qarorlar
- **Foydalanuvchi qarori:** qayta topshirish onlayn test bilan; qo'lda baho zaxira sifatida qoladi.
- **Tasdiqlangan taklif (mening):**
  - Ro'yxat qatorida asosiy tugma **"Test havolasi"**: shu xodimga shu imtihon (eski natijaning `periodic_exam_id`) bo'yicha qayta topshirish havolasini yaratadi (faol havola bo'lsa — o'shani qaytaradi) va nusxalaydi (`${origin}/test/${token}`). Savollar tasodifiy, vaqt va o'tish bali imtihon turidan; test tarkibi yetarli bo'lmasa — "Havolalarni yaratish" dagi kabi 422 xabarlari.
  - Ro'yxatda **"Test holati"** ustuni: Havola yo'q / Kutilmoqda / Topshirilmoqda / Muddati o'tdi.
  - Topshirilganda: yangi natija avtomatik (izoh "Qayta topshirish — onlayn test"), eski natija yopiladi (`retake_required=false`, `retake_exam_id=periodic_exam_id`) va ro'yxatdan chiqadi. O'tsa — sertifikat avtomatik (hozirgi onlayn test kabi). Yana yiqilsa — yangi natija o'zi ro'yxatga tushadi, unga yana havola beriladi.
  - Bir qoniqarsiz natijaga bir vaqtda faqat bitta faol (kutilmoqda/topshirilmoqda) havola. Muddati o'tsa — xodim ro'yxatda qoladi, yangi havola yaratish mumkin.
  - Imtihon sahifasidagi "Onlayn test havolalari" va Monitoring (faol va tugagan) da qayta topshirish havolalari **"Qayta"** belgisi bilan. "Havolalarni yaratish" ularga tegmaydi (yaratmaydi ham, o'chirmaydi ham).
  - "Baho kirish" "⋮" menyusiga o'tadi, hozirgidek ishlaydi.
- **Ma'lumotlar:**
  - `exam_sessions.retake_of_result_id` (nullable FK → `exam_results`, `cascadeOnDelete`).
  - `unique(periodic_exam_id, employee_id)` olib tashlanadi; asosiy havola yagonaligi bazada saqlanadi: **virtual** generated ustun `primary_slot = IF(retake_of_result_id IS NULL, 1, NULL)` va `unique(periodic_exam_id, employee_id, primary_slot)` (MySQL'da NULL takrorlanishi mumkin — qayta topshirish havolalari cheklanmaydi). Stored emas: MySQL stored ustun asosidagi ustunga `CASCADE` FK qo'yishni rad etadi (1215), virtual bilan ishlaydi — dev MySQL 8.4 da tekshirildi. `periodic_exam_id` FK uchun oddiy indeks avval qo'shiladi.
  - "Bitta faol havola" kodda: eski natija qatori `lockForUpdate` bilan qulflanib tekshiriladi.
  - `generate()` va undagi "kutilayotgan eski havolalarni o'chirish" faqat asosiy havolalarga (`retake_of_result_id IS NULL`).

## Chekka holatlar
- Havola kutilayotganda operator qo'lda baho qo'ysa — kutilayotgan qayta topshirish havolasi o'chiriladi; test boshlangan bo'lsa — 422 "Xodim hozir testni topshirmoqda".
- Yopilgan (yoki o'tgan) natijaga qo'lda baho ham, havola ham berilmaydi — 422 "Bu natija bo'yicha qayta topshirish talab qilinmaydi" (eski oynadan ikkinchi natija yozilmasin) — mening qarorim.
- Havola boshlanayotganda eski natija allaqachon yopilgan bo'lsa (`retake_required=false`) — 422 "Bu havola endi amal qilmaydi".
- Topshirishda eski natija allaqachon yopilgan bo'lsa — yangi natija yoziladi, eskisiga tegilmaydi.
- Nofaol xodimga ham havola yaratiladi (operator o'zi tanlaydi) — mening qarorim.

## Yondashuvlar
- (A, tanlandi) Shu imtihon ichida eski natijaga bog'langan yangi test havolasi — bir tugma, natija aniq bog'lanadi, urinishlar tarixi saqlanadi.
- (B) Alohida "qayta topshirish" davriy imtihoni ochib, unga havolalar yaratish — mavjud cheklov qoladi, lekin operatorga ko'p qadam va eski natijani topish taxminiy (tur bo'yicha) bo'ladi.
- (C) Mavjud tugagan havolani qayta ochish (savollar va holatni tozalash) — sxema o'zgarmaydi, lekin birinchi urinish tarixi (javoblar, Monitoring) yo'qoladi.

## Doiradan tashqari
Muddati o'tib topshirilmagan testlar uchun natija yozish (hozir ular qayta topshirish ro'yxatiga tushmaydi); havolani SMS/email bilan yuborish; qayta topshirishlar soniga cheklov.
