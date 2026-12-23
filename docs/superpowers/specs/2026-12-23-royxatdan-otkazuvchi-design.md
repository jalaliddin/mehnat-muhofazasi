# "Ro'yxatdan o'tkazuvchi" roli — qisqa dizayn

**Sana:** 2026-12-23 · **Holat:** foydalanuvchi tasdiqlagan ("ma'qul, o'zi qo'shsin, boshla")

## Maqsad

Har bir tashkilot admin'ga murojaat qilmasdan o'zi foydalanuvchi ochsin. Bunday foydalanuvchilar yangi **"Ro'yxatdan o'tkazuvchi"** rolida bo'ladi va faqat o'quvchilarni (xodimlarni) ro'yxatga oladi. Odatiy holat: o'quv markazida qabulxona xodimi kelgan o'quvchilarni kiritadi, imtihon, natija va sertifikatlar esa mas'ul operatorda qoladi.

## Qarorlar

1. **Yangi rol `registrar`** (ekranda: "Ro'yxatdan o'tkazuvchi"). `users.role` enum'iga qo'shiladi. Bu rol tashkilotga biriktirilishi shart. Tashkilotsiz ro'yxatdan o'tkazuvchi hech narsani ko'rmaydi (`OrgScope` buni allaqachon qiladi).
2. **Operator foydalanuvchi yaratadi.** Menyusida "Foydalanuvchilar" paydo bo'ladi. U yerda faqat o'z tashkilotining ro'yxatdan o'tkazuvchilari ko'rinadi. Shaklda ism, login, email (ixtiyoriy), parol va "faol" bayrog'i bor. Rol va tashkilot avtomatik qo'yiladi va o'zgarmaydi. Operator ularni tahrirlaydi, faolsizlantiradi va o'chiradi. Operator boshqa operator, auditor yoki admin yarata olmaydi va ko'rmaydi. Tashkilotsiz operator hech kimni ko'rmaydi, yarata ham olmaydi.
3. **Admin** hozirgidek hammani boshqaradi. Endi ro'yxatdan o'tkazuvchi ham yarata oladi, bunda tashkilotni tanlash shart.
4. **Ro'yxatdan o'tkazuvchi nima qila oladi:** o'z tashkilotining o'quvchilar ro'yxatini ko'radi, qidiradi va filtrlaydi; yangi o'quvchi qo'shadi; mavjudini tahrirlaydi. O'quvchini o'chira olmaydi. O'quvchi sahifasini (imtihon tarixi) ko'rmaydi. Lavozim, bo'lim va o'quvchi tashkiloti ro'yxatlarini ko'radi.
5. **Yangi lavozim va o'quvchi tashkiloti — formaning ichidan** (foydalanuvchi qarori: "o'zi qo'shsin"). O'quvchi formasidagi "Lavozim" va "O'quvchi tashkiloti" maydonlari yonida "+" tugmasi bor. U faqat nom so'raydigan kichik oyna ochadi, yaratilgan yozuv darhol tanlanadi. Tugma **barcha rollarga** ko'rinadi (mening qarorim: operatorga ham qulay va shart kamayadi). Bo'lim qo'shish va mavjud yozuvlarni tahrirlash yoki o'chirish ro'yxatdan o'tkazuvchiga yopiq.
6. **Server qulfi (ruxsat ro'yxati).** Ro'yxatdan o'tkazuvchiga faqat quyidagilar ochiq: `auth/*`, `GET/POST /employees`, `PUT /employees/{id}`, `GET/POST /positions`, `GET/POST /client-organizations`, `GET /departments`. Qolgan hammasi, jumladan Monitoring, dashboard, bildirishnomalar, tashkilotlar, `GET /employees/{id}` va imtihon tarixi, 403 qaytaradi. Sahifada yashirilgani yetmaydi.
7. **Email ixtiyoriy** (barcha foydalanuvchilar uchun). Ustun `nullable` bo'ladi, berilsa yagonaligicha qoladi. Hozir server emailni talab qiladi, shakl esa ixtiyoriy ko'rsatadi.
8. **Faolsizlantirilganda kirish darhol yopiladi** (mening qarorim). Foydalanuvchi faolsizlantirilsa yoki paroli o'zgartirilsa, uning tokenlari o'chiriladi. Hozir faqat login `is_active`ni tekshiradi, ochiq sessiya esa ishlashda davom etadi. Ishdan ketgan qabulxona xodimi uchun bu qabul qilib bo'lmaydi.
9. **Frontend:**
   - Ro'yxatdan o'tkazuvchi kirgach `/employees`ga tushadi. Boshqa har qanday sahifa `/employees`ga qaytaradi.
   - Menyuda unga faqat "Xodimlar Ro'yxati" ko'rinadi. Bildirishnoma qo'ng'irog'i va so'rovlari yo'q (auditordagidek).
   - O'quvchilar sahifasida unga o'chirish tugmasi, "ko'z" tugmasi va ism ustidagi havola ko'rinmaydi. Tashkilotlar ro'yxati (`/organizations`) faqat adminga yuklanadi.
   - "Foydalanuvchilar" sahifasi admin va operatorga ochiq. Operator shaklida rol va tashkilot tanlovlari yo'q, ular o'rniga "Ro'yxatdan o'tkazuvchi · <tashkilot>" yozuvi turadi. Admin ro'yxatida yangi rol tanlanadi, bu rol uchun tashkilot majburiy.
   - Menyu pastidagi rol nomi to'rt rolning har biri uchun to'g'ri chiqadi.

## Yondashuvlar

- **Kirishni cheklash:** (A, tanlandi) marshrut darajasida. Ruxsat etilgan marshrutlar alohida guruhda turadi, qolganlari `deny.registrar` ortida. Auditordagi `deny.auditor` bilan bir xil naqsh: qoida bitta joyda, yangi API'lar avtomatik yopiq. (B) har bir controller'da tekshirish: yangi endpoint'da unutilsa, ro'yxatdan o'tkazuvchi natija yoki sertifikatlarni ko'rib qoladi. Rad etildi.
- **Yangi lavozim va tashkilot:** (A, tanlandi — foydalanuvchi qarori) formaning ichidan qo'shish: qabul to'xtamaydi, lekin bitta korxona ikki xil yozilishi mumkin. (B) faqat tanlash, yo'q bo'lsa operator qo'shadi: ro'yxatlar toza, lekin o'quvchi kutib qoladi.
- **Foydalanuvchilar sahifasi:** (A, tanlandi) bitta sahifa va bitta API, doirasi rolga qarab belgilanadi. (B) operatorga alohida "Ro'yxatdan o'tkazuvchilar" sahifasi va API: kod ikki marta yoziladi. Rad etildi.

## Bog'liqlik

UX tuzatishlari tarmog'i (`feature/ux-tuzatishlar`, 4–6-vazifalar) ham router qulflari, menyu, sarlavhalar va o'quvchilar sahifasini o'zgartiradi. Bu ish u tugagach, uning yakuniy holati ustidan quriladi (foydalanuvchi qarori: "UX ishi tugashini kutish"). Uning `meta.adminOnly` qulfi "admin yoki operator" qilib kengaytiriladi.

## Doiradan tashqari

- Operator boshqa operator yaratishi.
- O'quvchini kim qo'shganini yozib borish (`created_by`).
- Ro'yxatdan o'tkazuvchiga imtihon tarixi yoki o'quvchini o'chirish huquqi.
- O'quvchi tashkilotlari va lavozimlardagi takror yozuvlarni birlashtirish.
