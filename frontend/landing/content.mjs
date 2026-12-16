// Landing sahifaning barcha matnlari, narxlari va aloqa ma'lumotlari shu yerda.
// O'zgartirgach: `node frontend/landing/build.mjs` (deployda nginx Dockerfile o'zi yig'adi).

export const SITE = {
  url: 'https://mehnatmuhofazasi.uz',
  name: 'Mehnat Muhofazasi',
  phone: '+998 97 515 05 10',
  phoneHref: '+998975150510',
  email: 'info@mehnatmuhofazasi.uz',
  leadsEndpoint: '/api/public/leads',
}

// Narxlar so'mda. `price: 0` — bepul. Ikki tilda bir xil raqamlar ishlatiladi.
export const PLANS = [
  { id: 'trial', price: 0, tests: 10 },
  { id: 'start', price: 25000, unit: 'trainee' },
  { id: 'business', price: 2000000, tests: 100, perTest: 20000 },
  { id: 'corporate', price: 15000, unit: 'test', minYearly: 500 },
]

export const CONTENT = {
  uz: {
    lang: 'uz',
    path: '/',
    title: 'Onlayn test va QR kodli sertifikat — Mehnat Muhofazasi',
    description:
      'O‘quvchilarni onlayn testdan o‘tkazing va o‘z tashkilotingiz nomidan QR kodli sertifikat bering. Havola orqali test, tasodifiy savollar, real vaqtda kuzatuv.',
    ogAlt: 'Mehnat Muhofazasi: onlayn test va QR kodli sertifikat',
    nav: { features: 'Imkoniyatlar', pricing: 'Tariflar', faq: 'Savollar', apply: 'Ariza', login: 'Tizimga kirish', loginShort: 'Kirish', other: 'RU', otherLabel: 'Русская версия' },
    hero: {
      title: 'O‘quvchilarni onlayn testdan o‘tkazing, sertifikatni o‘z nomingizdan bering',
      lead:
        'Mehnatni muhofaza qilish va sanoat xavfsizligi bo‘yicha bilimni tekshirish platformasi. O‘quvchi havola orqali telefonda test topshiradi, tizim natija bo‘yicha QR kodli sertifikat tayyorlaydi. QR kodni skanerlagan har kim sertifikat haqiqiyligini ko‘radi.',
      primary: 'Ariza qoldirish',
      secondary: 'Tariflarni ko‘rish',
      points: ['O‘quvchiga login va parol kerak emas', 'Har bir o‘quvchiga tasodifiy savollar', 'Sertifikat PDF va QR kod bilan'],
    },
    certificate: {
      heading: 'SERTIFIKAT',
      subtitle: 'Mehnatni muhofaza qilish sohasida malaka oshirganlik haqida',
      number: '№ MM-0451',
      name: 'Aliyev Vali G‘aniyevich',
      body: '«Mehnatni muhofaza qilish» dasturi bo‘yicha 72 soat hajmida malaka oshirish kursida o‘qidi',
      meta: ['Kurs muddati: 01.11.2026 – 07.11.2026', 'Urganch sh., 07.11.2026'],
      signers: ['Komissiya raisi', 'Muassasa rahbari', 'Davlat inspektori'],
      stamp: 'SIZNING TASHKILOTINGIZ',
      phoneTitle: 'Sertifikat haqiqiy',
      phoneButton: 'Imzolangan nusxani yuklab olish',
      caption: 'QR kod skanerlanganda sertifikat ma’lumotlari va imzolangan nusxasi ochiladi',
    },
    steps: {
      title: 'Qanday ishlaydi',
      items: [
        { title: 'O‘quvchilarni qo‘shasiz', text: 'Ro‘yxatni kiritasiz, bo‘limlarga ajratasiz va imtihon sanasini belgilaysiz.' },
        { title: 'Havolani yuborasiz', text: 'Har bir o‘quvchiga shaxsiy test havolasi tayyorlanadi — uni Telegram yoki SMS orqali yuborasiz.' },
        { title: 'O‘quvchi test topshiradi', text: 'Telefon yoki kompyuterda, vaqt cheklovi bilan. Siz jarayonni real vaqtda kuzatasiz.' },
        { title: 'Sertifikat tayyor', text: 'Tizim QR kodli PDF tayyorlaydi. Imzolab, muhr bosib skanini yuklaysiz — QR kod imzolangan nusxani ochadi.' },
      ],
    },
    features: {
      title: 'Imkoniyatlar',
      groups: [
        {
          title: 'Test',
          items: [
            'O‘z savollar bazalaringiz, Excel’dan import',
            'Har bir bazadan nechta savol tushishini o‘zingiz belgilaysiz',
            'Javob darhol saqlanadi: sahifa yopilsa ham test davom etadi',
            'Auditor roli: testni real vaqtda kuzatish',
          ],
        },
        {
          title: 'Sertifikat',
          items: [
            'Tashkilotingiz nomi, imzolovchilar va shahar',
            '36, 72 va 288 soatlik turlar',
            'Raqamni o‘zingiz berasiz, ketma-ket to‘ldirish bilan',
            'QR orqali tekshirish va imzolangan nusxa',
          ],
        },
        {
          title: 'Boshqaruv',
          items: [
            'Davriy imtihonlar jadvali, yaqinlashgan va o‘tib ketgan muddatlar',
            'Natijalar va hisobotlar',
            'Ma’lumotlaringizni boshqa tashkilotlar ko‘rmaydi',
            'Bir nechta foydalanuvchi: operator va auditor',
          ],
        },
      ],
    },
    pricing: {
      title: 'Tariflar',
      lead: 'Bitta test — bitta o‘quvchining bitta imtihoni, sertifikati bilan birga.',
      free: 'Bepul',
      currency: 'so‘m',
      plans: {
        trial: { name: 'Sinov', unitText: '10 ta test', points: ['Barcha imkoniyatlar', 'Tizimni o‘z savollaringiz bilan sinab ko‘ring'] },
        start: { name: 'Boshlang‘ich', unitText: 'har bir o‘quvchi uchun', points: ['Oldindan to‘lovsiz', 'Kichik guruhlar uchun qulay'] },
        business: { name: 'Korxona', unitText: '100 ta test paketi', perTestText: 'bir test — 20 000 so‘m', points: ['Doimiy o‘qitadigan korxonalar uchun'] },
        corporate: { name: 'Korporativ', unitText: 'har bir test uchun', minText: 'yiliga 500 tadan ortiq test', points: ['Filiallar alohida tashkilot sifatida', 'Ulanishda yordam beramiz'] },
      },
      cta: 'Ariza qoldirish',
      note: 'Aniq shartlar ariza qoldirganingizdan so‘ng kelishiladi.',
    },
    faq: {
      title: 'Ko‘p beriladigan savollar',
      items: [
        { q: 'O‘quvchilar ro‘yxatdan o‘tishi kerakmi?', a: 'Yo‘q. Har bir o‘quvchiga shaxsiy havola beriladi, u telefon yoki kompyuterdan ochib, darhol test topshiradi.' },
        { q: 'Savollarni o‘zimiz kiritamizmi?', a: 'Ha. Savollar bazalarini o‘zingiz yaratasiz yoki Excel’dan yuklaysiz. Har bir o‘quvchiga bazalardan tasodifiy savollar tushadi.' },
        { q: 'Sertifikat kimning nomidan beriladi?', a: 'Sizning tashkilotingiz nomidan: muassasa nomi, uchta imzolovchi va shaharni o‘zingiz kiritasiz. Raqamni ham o‘zingiz berasiz.' },
        { q: 'Sertifikat haqiqiyligini qanday tekshirish mumkin?', a: 'Sertifikatdagi QR kodni telefon bilan skanerlang: tekshirish sahifasi ochiladi va imzolangan nusxani yuklab olish mumkin.' },
        { q: 'Imzo va muhr qanday qo‘yiladi?', a: 'Tizim PDF tayyorlaydi, mas’ul shaxslar qo‘lda imzolaydi va muhr bosadi. Skan qilingan nusxani tizimga yuklaysiz.' },
        { q: 'Ma’lumotlarimizni boshqa tashkilotlar ko‘radimi?', a: 'Yo‘q. Har bir tashkilot faqat o‘z xodimlari, savollari, natijalari va sertifikatlarini ko‘radi.' },
      ],
    },
    form: {
      title: 'Ariza qoldiring',
      lead: 'Ma’lumotlaringizni qoldiring — siz bilan bog‘lanib, tizimga ulanishda yordam beramiz.',
      fields: {
        organization_name: 'Tashkilot nomi',
        contact_name: 'Ismingiz',
        phone: 'Telefon',
        email: 'Email',
        trainees_count: 'O‘quvchilar soni (taxminan)',
        message: 'Izoh',
      },
      phonePlaceholder: '+998 90 123 45 67',
      optional: 'ixtiyoriy',
      submit: 'Ariza yuborish',
      sending: 'Yuborilmoqda…',
      successTitle: 'Ariza yuborildi',
      successText: 'Tez orada siz bilan bog‘lanamiz. Shoshilinch bo‘lsa, qo‘ng‘iroq qiling.',
      errors: {
        required: 'Bu maydonni to‘ldiring',
        organization_name: 'Tashkilot nomini kiriting',
        contact_name: 'Ismingizni kiriting',
        phone: 'Telefon raqamini to‘g‘ri kiriting, masalan +998 90 123 45 67',
        email: 'Email manzilini to‘g‘ri kiriting',
        trainees_count: 'O‘quvchilar sonini raqam bilan kiriting',
        message: 'Izoh juda uzun',
        tooMany: 'Juda ko‘p urinish. Bir daqiqadan so‘ng qayta yuboring yoki qo‘ng‘iroq qiling.',
        network: 'Ariza yuborilmadi: internet aloqasini tekshiring yoki qo‘ng‘iroq qiling.',
      },
      noscript: 'Ariza yuborish uchun brauzerda JavaScript yoqilgan bo‘lishi kerak. Yoki bizga qo‘ng‘iroq qiling.',
    },
    contacts: { title: 'Aloqa', phone: 'Telefon', email: 'Email' },
    footer: { rights: 'Mehnat Muhofazasi — onlayn test va sertifikatlash platformasi' },
  },

  ru: {
    lang: 'ru',
    path: '/ru/',
    title: 'Онлайн-тестирование и сертификаты с QR-кодом — Mehnat Muhofazasi',
    description:
      'Проводите онлайн-тестирование слушателей и выдавайте сертификаты с QR-кодом от имени своей организации. Тест по ссылке, случайные вопросы, наблюдение в реальном времени.',
    ogAlt: 'Mehnat Muhofazasi: онлайн-тестирование и сертификаты с QR-кодом',
    nav: { features: 'Возможности', pricing: 'Тарифы', faq: 'Вопросы', apply: 'Заявка', login: 'Войти в систему', loginShort: 'Войти', other: 'UZ', otherLabel: 'O‘zbekcha versiya' },
    hero: {
      title: 'Тестируйте слушателей онлайн и выдавайте сертификаты от своего имени',
      lead:
        'Платформа для проверки знаний по охране труда и промышленной безопасности. Слушатель проходит тест по ссылке с телефона, система по результату готовит сертификат с QR-кодом. Любой, кто отсканирует QR-код, увидит, что сертификат подлинный.',
      primary: 'Оставить заявку',
      secondary: 'Посмотреть тарифы',
      points: ['Слушателю не нужны логин и пароль', 'Каждому — случайный набор вопросов', 'Сертификат в PDF с QR-кодом'],
    },
    certificate: {
      heading: 'SERTIFIKAT',
      subtitle: 'Mehnatni muhofaza qilish sohasida malaka oshirganlik haqida',
      number: '№ MM-0451',
      name: 'Aliyev Vali G‘aniyevich',
      body: '«Mehnatni muhofaza qilish» dasturi bo‘yicha 72 soat hajmida malaka oshirish kursida o‘qidi',
      meta: ['Kurs muddati: 01.11.2026 – 07.11.2026', 'Urganch sh., 07.11.2026'],
      signers: ['Komissiya raisi', 'Muassasa rahbari', 'Davlat inspektori'],
      stamp: 'ВАША ОРГАНИЗАЦИЯ',
      phoneTitle: 'Сертификат подлинный',
      phoneButton: 'Скачать подписанную копию',
      caption: 'При сканировании QR-кода открываются данные сертификата и его подписанная копия',
    },
    steps: {
      title: 'Как это работает',
      items: [
        { title: 'Добавляете слушателей', text: 'Вносите список, распределяете по подразделениям и назначаете дату экзамена.' },
        { title: 'Отправляете ссылку', text: 'Для каждого слушателя создаётся личная ссылка на тест — отправляете её в Telegram или по SMS.' },
        { title: 'Слушатель проходит тест', text: 'С телефона или компьютера, с ограничением по времени. Вы наблюдаете за ходом теста в реальном времени.' },
        { title: 'Сертификат готов', text: 'Система готовит PDF с QR-кодом. Вы подписываете, ставите печать и загружаете скан — QR-код открывает подписанную копию.' },
      ],
    },
    features: {
      title: 'Возможности',
      groups: [
        {
          title: 'Тест',
          items: [
            'Собственные базы вопросов, импорт из Excel',
            'Сами задаёте, сколько вопросов брать из каждой базы',
            'Ответ сохраняется сразу: тест продолжится, даже если закрыть страницу',
            'Роль аудитора: наблюдение за тестом в реальном времени',
          ],
        },
        {
          title: 'Сертификат',
          items: [
            'Название вашей организации, подписанты и город',
            'Виды на 36, 72 и 288 часов',
            'Номер присваиваете сами, с последовательным заполнением',
            'Проверка по QR и подписанная копия',
          ],
        },
        {
          title: 'Управление',
          items: [
            'График периодических экзаменов, ближайшие и просроченные сроки',
            'Результаты и отчёты',
            'Ваши данные не видят другие организации',
            'Несколько пользователей: оператор и аудитор',
          ],
        },
      ],
    },
    pricing: {
      title: 'Тарифы',
      lead: 'Один тест — один экзамен одного слушателя вместе с сертификатом.',
      free: 'Бесплатно',
      currency: 'сум',
      plans: {
        trial: { name: 'Пробный', unitText: '10 тестов', points: ['Все возможности', 'Попробуйте систему на своих вопросах'] },
        start: { name: 'Начальный', unitText: 'за одного слушателя', points: ['Без предоплаты', 'Удобно для небольших групп'] },
        business: { name: 'Предприятие', unitText: 'пакет на 100 тестов', perTestText: 'один тест — 20 000 сум', points: ['Для предприятий с регулярным обучением'] },
        corporate: { name: 'Корпоративный', unitText: 'за один тест', minText: 'от 500 тестов в год', points: ['Филиалы — отдельными организациями', 'Поможем с подключением'] },
      },
      cta: 'Оставить заявку',
      note: 'Точные условия согласуем после получения заявки.',
    },
    faq: {
      title: 'Частые вопросы',
      items: [
        { q: 'Слушателям нужно регистрироваться?', a: 'Нет. Каждому выдаётся личная ссылка: её открывают с телефона или компьютера и сразу проходят тест.' },
        { q: 'Вопросы вносим сами?', a: 'Да. Базы вопросов создаёте сами или загружаете из Excel. Каждому слушателю достаются случайные вопросы из баз.' },
        { q: 'От чьего имени выдаётся сертификат?', a: 'От имени вашей организации: название учреждения, трёх подписантов и город вы указываете сами. Номер тоже присваиваете сами.' },
        { q: 'Как проверить подлинность сертификата?', a: 'Отсканируйте QR-код на сертификате телефоном: откроется страница проверки, где можно скачать подписанную копию.' },
        { q: 'Как ставятся подпись и печать?', a: 'Система готовит PDF, ответственные лица подписывают его вручную и ставят печать. Скан загружаете в систему.' },
        { q: 'Видят ли наши данные другие организации?', a: 'Нет. Каждая организация видит только своих сотрудников, вопросы, результаты и сертификаты.' },
      ],
    },
    form: {
      title: 'Оставьте заявку',
      lead: 'Оставьте контакты — мы свяжемся с вами и поможем подключиться.',
      fields: {
        organization_name: 'Название организации',
        contact_name: 'Ваше имя',
        phone: 'Телефон',
        email: 'Email',
        trainees_count: 'Количество слушателей (примерно)',
        message: 'Комментарий',
      },
      phonePlaceholder: '+998 90 123 45 67',
      optional: 'необязательно',
      submit: 'Отправить заявку',
      sending: 'Отправляем…',
      successTitle: 'Заявка отправлена',
      successText: 'Скоро свяжемся с вами. Если срочно — позвоните.',
      errors: {
        required: 'Заполните это поле',
        organization_name: 'Укажите название организации',
        contact_name: 'Укажите ваше имя',
        phone: 'Укажите телефон, например +998 90 123 45 67',
        email: 'Укажите корректный email',
        trainees_count: 'Укажите количество слушателей числом',
        message: 'Комментарий слишком длинный',
        tooMany: 'Слишком много попыток. Отправьте через минуту или позвоните.',
        network: 'Заявка не отправлена: проверьте интернет или позвоните.',
      },
      noscript: 'Для отправки заявки в браузере должен быть включён JavaScript. Или позвоните нам.',
    },
    contacts: { title: 'Контакты', phone: 'Телефон', email: 'Email' },
    footer: { rights: 'Mehnat Muhofazasi — платформа онлайн-тестирования и сертификации' },
  },
}
