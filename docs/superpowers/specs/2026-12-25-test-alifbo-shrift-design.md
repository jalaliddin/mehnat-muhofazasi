# Test sahifasida kirill alifbosi va katta shrift — qisqa dizayn

**Sana:** 2026-12-25 · **Holat:** foydalanuvchi tasdig'ini kutmoqda

## Maqsad

O'quvchi onlayn testni o'zi tanlagan alifboda (lotin yoki kirill) o'qiy olsin va
shriftni kattalashtira olsin. Asosan yoshi kattaroq xodimlar uchun: kirillni tezroq
o'qiydi, mayda matnni qiyin ko'radi. Testlar kompyuterda, brauzerda yechiladi.

## Yondashuvlar

1. **Brauzerda avtomatik o'girish va soha lug'ati** — tanlandi (foydalanuvchi qarori).
   Server va baza o'zgarmaydi.
2. Avtomatik o'girish va savol tahririda kirill matnini qo'lda tuzatish — rad etildi:
   foydalanuvchi avtomatik o'girishni yetarli deb topdi.
3. Alohida kirill bazalari — rad etildi: ikki joyda yuritish, test o'rtasida
   almashtirib bo'lmaydi.

## Qaror

- **Manba:** savollar lotinda yuklanadi (foydalanuvchi aytdi). O'girish faqat
  lotin → kirill. Kirill harfi bor matn o'zgarmaydi.
- **Qayerda:** `/imtihon` (ID kiritish) va `/test/:token` sahifalari — kirish oynasi,
  nazorat tekshiruvi (ProctorCheck), test, parda, natija, "topshirilgan"/"vaqt tugagan"
  oynalari. Boshqa sahifalar (admin, sertifikat tekshirish) o'zgarmaydi.
- **Nima o'giriladi:** savol va javob matnlari, sahifadagi barcha yozuvlar (tugmalar,
  taymer yorlig'i, ogohlantirishlar, nazorat xabarlari), serverdan kelgan va shu
  sahifalarda ko'rsatilgan xato matnlari, imtihon/tur/tashkilot nomi, xodim F.I.O.si.
- **Boshqaruv:** sahifa tepasida "Lotin | Кирилл" almashtirgichi va "A− A A+"
  tugmalari, barcha holatlarda ko'rinadi. `/imtihon` sahifasida ham.
- **Shrift:** 3 daraja — 16px, 20px, 24px. Savol, javob va kirish oynasidagi ma'lumot
  qatorlariga ta'sir qiladi; javob bloklari matn bilan kengayadi.
- **Eslab qolish:** `localStorage` (brauzer bo'yicha); `/imtihon` → `/test` o'tishda
  ham saqlanadi. Boshlang'ich: lotin, 16px.
- **Javoblar:** variant kaliti bo'yicha saqlanadi — alifbo almashtirish tanlangan
  javobga ta'sir qilmaydi.

## O'girish qoidalari (o'zbek lotin → kirill)

- Harflar: o'→ў, g'→ғ (apostrof turlari: ' ʻ ’ ` ʼ), sh→ш, ch→ч, ng→нг, q→қ, h→ҳ,
  x→х, j→ж; s'h→сҳ; qolgan apostrof (tutuq belgisi) → ъ.
- yo→ё, yu→ю, ya→я; ye so'z boshida yoki unlidan keyin → е, undoshdan keyin → ъе
  (obyekt → объект).
- e: so'z boshida va unlidan keyin → э, aks holda → е.
- ts: faqat "tsiya"/"tsion" → ция/цион; ksiya/ksion → кция/кцион. Boshqa "ts" → тс
  (ketsa → кетса).
- Lug'at (so'z boshi bo'yicha, qo'shimchalari bilan): sex→цех, sement→цемент,
  sirk→цирк, litsenziya→лицензия, oy nomlari "ь" bilan (yanvar→январь, …,
  dekabr→декабрь) va shunga o'xshash soha so'zlari.
- Katta-kichik harf saqlanadi (Sh→Ш, SH→Ш). O'zgarmaydi: raqamlar, URL va email,
  qisqartmalar ro'yxati (ID, QR, SMS, PDF, IP).

## Doiradan tashqari

Qo'lda tuzatish, ruscha matn tarjimasi, sertifikat/guvohnoma alifbosi, admin sahifalari.
Lug'atda yo'q ba'zi so'zlar xato chiqishi mumkin — foydalanuvchi buni qabul qildi.

## Quruvchiga qoldirilgan

Fayl tuzilishi, lug'atning to'liq ro'yxati, boshqaruv tugmalarining ko'rinishi.
O'girish funksiyasi node testlari bilan, sahifalar brauzerda tekshiriladi.
