import { en } from 'vuetify/locale'

// Vuetify'da o'zbekcha tarjima yo'q: ko'rinadigan matnlar shu yerda, qolgani inglizcha.
export default {
  ...en,
  badge: 'Belgi',
  open: 'Ochish',
  close: 'Yopish',
  dismiss: 'Yopish',
  confirmEdit: { ok: 'OK', cancel: 'Bekor qilish' },
  dataIterator: {
    noResultsText: 'Hech narsa topilmadi',
    loadingText: 'Yuklanmoqda...',
  },
  dataTable: {
    ...en.dataTable,
    itemsPerPageText: 'Sahifada:',
    sortBy: 'Saralash',
  },
  dataFooter: {
    itemsPerPageText: 'Sahifada:',
    itemsPerPageAll: 'Hammasi',
    nextPage: 'Keyingi sahifa',
    prevPage: 'Oldingi sahifa',
    firstPage: 'Birinchi sahifa',
    lastPage: 'Oxirgi sahifa',
    pageText: '{0}–{1} / {2}',
  },
  noDataText: "Ma'lumot yo'q",
  loading: 'Yuklanmoqda...',
  input: {
    ...en.input,
    clear: '{0} ni tozalash',
  },
  fileInput: {
    counter: '{0} ta fayl',
    counterSize: '{0} ta fayl (jami {1})',
  },
  pagination: {
    ariaLabel: {
      root: 'Sahifalar',
      next: 'Keyingi sahifa',
      previous: 'Oldingi sahifa',
      page: '{0}-sahifaga o\'tish',
      currentPage: '{0}-sahifa, joriy',
      first: 'Birinchi sahifa',
      last: 'Oxirgi sahifa',
    },
  },
  calendar: { moreEvents: 'yana {0} ta', today: 'Bugun' },
  datePicker: {
    ...en.datePicker,
    title: 'Sanani tanlang',
    header: 'Sanani kiriting',
  },
}
