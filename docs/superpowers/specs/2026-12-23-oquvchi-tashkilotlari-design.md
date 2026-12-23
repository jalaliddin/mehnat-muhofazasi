# O'quvchi tashkilotlari va "Markaziy/Filial" turini olib tashlash — qisqa dizayn

**Sana:** 2026-12-23 · **Holat:** foydalanuvchi tasdiqlagan ("Bo'limlar yonida tashkilot maydoni qo'sh, qolgani ma'qul")

## Maqsad

Platformadan foydalanuvchi tashkilot (masalan, o'quv markazi) turli korxonalardan kelgan o'quvchilarni tekshiradi va har bir o'quvchi **qaysi tashkilotdan kelgani**ni bilishi kerak. Yuqori darajada esa faqat **admin** (hamma tashkilotni ko'radi) va **tashkilotlar** qoladi — "Markaziy/Filial" turi kerak emas.

## Qarorlar

1. **Tur olib tashlanadi.** `organizations.type` (central/branch) faqat yozuv edi (Tashkilotlar sahifasi, Hisobotlar). Ustun, forma maydoni, jadval ustuni va hisobotdagi belgi olib tashlanadi. Kirish huquqi o'zgarmaydi (rolga bog'liq). Mavjud "Markaziy Apparat" kabi yozuvlar oddiy tashkilot bo'lib qoladi.
2. **Har tashkilotning o'z "o'quvchi tashkilotlari" ro'yxati** (`client_organizations`): nom (tashkilot ichida yagona), ixtiyoriy STIR va telefon. Operator o'z ro'yxatini boshqaradi, boshqa tashkilotnikini ko'rmaydi; admin tashkilotni tanlab boshqaradi; auditor — yopiq.
3. **O'quvchida yangi ixtiyoriy maydon "O'quvchi tashkiloti"** — faqat shu tashkilot ro'yxatidan. **"Bo'lim" ixtiyoriy bo'ladi** (avval majburiy edi), lavozim majburiy qoladi.
4. **Qayerda ko'rinadi:** xodimlar ro'yxati (ustun + filtr), xodim sahifasi, davriy imtihonda "Bo'limlar" yonida "Tashkilotlar" tanlovi (tanlangan tashkilotning faol o'quvchilari qo'shiladi, olib tashlansa chiqadi), imtihon natijalari, sertifikatlar ro'yxati va hisobotdagi natijalar jadvali — ustun. Sertifikat PDF'iga yozilmaydi.
5. **Mavjud ma'lumot:** o'quvchilarda tashkilot bo'sh qoladi, bo'limlari saqlanadi. O'quvchi tashkiloti o'chirilsa, o'quvchilar o'chmaydi — maydon bo'shaydi.

## Yondashuvlar

- **A (tanlandi): bo'limlar yonida yangi maydon.** O'z xodimlarini tekshiradigan korxona bo'limlardan, o'quv markazi tashkilotlardan foydalanadi.
- B: bo'limlarni tashkilotlarga aylantirish — sodda, lekin bo'lim bo'yicha guruhlash yo'qoladi. Rad etildi.

## Nomlar (mening qarorim)

Xodim shaklida tashkilotning o'zi uchun "Tashkilot" maydoni allaqachon bor, shuning uchun yangi maydon va ustunlar **"O'quvchi tashkiloti"** deb ataladi. Sidebar'da operatorga sahifa **"Tashkilotlar"**, adminga (unda yuqori darajadagi "Tashkilotlar" ham bor) **"O'quvchi tashkilotlari"** deb ko'rinadi. Sertifikatlar ro'yxatidagi yuqori darajadagi "Tashkilot" ustuni endi faqat adminga ko'rinadi.

## Doiradan tashqari

Hisobotlarda o'quvchi tashkilotlari bo'yicha alohida statistika; sertifikat PDF'ida tashkilot nomi; bo'lim o'chirilganda xodimlar ham o'chishi (mavjud xatti-harakat, o'zgartirilmaydi).
