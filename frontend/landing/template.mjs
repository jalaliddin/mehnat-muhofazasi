// Landing sahifa shabloni: matnlar content.mjs dan keladi, bu fayl faqat tuzilma.
import { SITE, PLANS, CONTENT } from './content.mjs'

const esc = s =>
  String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;')

export const money = n => String(n).replace(/\B(?=(\d{3})+(?!\d))/g, ' ')

const abs = path => SITE.url + path

const FONTS =
  'https://fonts.googleapis.com/css2?family=Golos+Text:wght@400;500;600;700;800&family=PT+Serif:ital,wght@0,400;0,700;1,400&display=swap'

function jsonLd(t) {
  const offers = PLANS.map(p => {
    const plan = t.pricing.plans[p.id]
    return {
      '@type': 'Offer',
      name: plan.name,
      price: String(p.price),
      priceCurrency: 'UZS',
      description: [plan.unitText, plan.perTestText, plan.minText].filter(Boolean).join(', '),
      url: abs(t.path) + '#tariflar',
    }
  })
  const data = {
    '@context': 'https://schema.org',
    '@graph': [
      {
        '@type': 'Organization',
        '@id': SITE.url + '/#org',
        name: SITE.name,
        url: SITE.url + '/',
        email: SITE.email,
        telephone: SITE.phoneHref,
        contactPoint: {
          '@type': 'ContactPoint',
          telephone: SITE.phoneHref,
          email: SITE.email,
          contactType: 'sales',
          availableLanguage: ['uz', 'ru'],
        },
      },
      {
        '@type': 'Service',
        name: t.hero.title,
        description: t.description,
        provider: { '@id': SITE.url + '/#org' },
        areaServed: { '@type': 'Country', name: 'Uzbekistan' },
        offers,
      },
      {
        '@type': 'FAQPage',
        mainEntity: t.faq.items.map(i => ({
          '@type': 'Question',
          name: i.q,
          acceptedAnswer: { '@type': 'Answer', text: i.a },
        })),
      },
    ],
  }
  return JSON.stringify(data).replace(/</g, '\\u003c')
}

const ICON = {
  shield:
    '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.5 4 5.6v6.1c0 4.9 3.4 9 8 10.3 4.6-1.3 8-5.4 8-10.3V5.6L12 2.5Z" fill="currentColor"/><path d="m8.2 12.2 2.6 2.6 5-5.2" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
  check:
    '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 10.5 3.2 3.2L15 6.8" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
  phone:
    '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1A17 17 0 0 1 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.3 0 .7-.2 1l-2.3 2.2Z" fill="currentColor"/></svg>',
  mail:
    '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h18v14H3z" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="m3.5 6 8.5 7 8.5-7" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>',
}

// Qo'lda qo'yilgan imzo (sertifikat namunasi uchun).
const SIGNATURE =
  '<svg class="cert-sign" viewBox="0 0 120 34" aria-hidden="true"><path d="M4 24c8-14 14-18 16-12s-6 14-2 13 10-16 14-15-3 12 1 12 8-9 12-9 1 7 5 7 9-6 14-6 4 4 9 3 14-4 22-6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>'

function stamp(text) {
  return `<svg class="cert-stamp" viewBox="0 0 120 120" aria-hidden="true">
      <defs><path id="stamp-ring" d="M60 60m-43 0a43 43 0 1 1 86 0a43 43 0 1 1-86 0"/></defs>
      <circle cx="60" cy="60" r="56" fill="none" stroke="currentColor" stroke-width="2.4"/>
      <circle cx="60" cy="60" r="33" fill="none" stroke="currentColor" stroke-width="1.4"/>
      <text font-size="10.5" fill="currentColor"><textPath href="#stamp-ring" textLength="262" lengthAdjust="spacing">${esc(text)} ★</textPath></text>
      <path d="m47 61 9 9 18-19" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>`
}

function hero(t, qr) {
  const c = t.certificate
  return `
  <section class="hero">
    <div class="wrap hero-grid">
      <div class="hero-copy">
        <h1>${esc(t.hero.title)}</h1>
        <p class="lead">${esc(t.hero.lead)}</p>
        <div class="cta">
          <a class="btn btn-primary" href="#ariza">${esc(t.hero.primary)}</a>
          <a class="btn btn-ghost" href="#tariflar">${esc(t.hero.secondary)}</a>
        </div>
        <ul class="points">
          ${t.hero.points.map(p => `<li>${ICON.check}<span>${esc(p)}</span></li>`).join('\n          ')}
        </ul>
      </div>
      <figure class="hero-art">
        <div class="hero-stage">
        <div class="cert" aria-hidden="true">
          <div class="cert-frame">
            <p class="cert-number">${esc(c.number)}</p>
            <p class="cert-heading">${esc(c.heading)}</p>
            <p class="cert-sub">${esc(c.subtitle)}</p>
            <p class="cert-name">${esc(c.name)}</p>
            <p class="cert-body">${esc(c.body)}</p>
            <div class="cert-meta">${c.meta.map(m => `<p>${esc(m)}</p>`).join('')}</div>
            <div class="cert-foot">
              <ul class="cert-signers">
                ${c.signers.map((s, i) => `<li><span>${esc(s)}</span>${i === 0 ? SIGNATURE : '<i></i>'}</li>`).join('\n                ')}
              </ul>
              <div class="cert-qr">${qr}</div>
            </div>
            ${stamp(c.stamp)}
          </div>
        </div>
        <div class="phone" aria-hidden="true">
          <div class="phone-screen">
            <div class="phone-check"><svg viewBox="0 0 40 40"><circle cx="20" cy="20" r="18"/><path d="m12 20.5 5.5 5.5L28.5 14"/></svg></div>
            <p class="phone-title">${esc(c.phoneTitle)}</p>
            <p class="phone-name">${esc(c.name)}</p>
            <p class="phone-num">${esc(c.number)}</p>
            <span class="phone-btn">${esc(c.phoneButton)}</span>
          </div>
        </div>
        </div>
        <figcaption>${esc(c.caption)}</figcaption>
      </figure>
    </div>
  </section>`
}

function steps(t) {
  return `
  <section class="steps" id="jarayon">
    <div class="wrap">
      <h2>${esc(t.steps.title)}</h2>
      <ol class="steps-list">
        ${t.steps.items
          .map(
            (s, i) => `<li>
          <span class="step-num" aria-hidden="true">${i + 1}</span>
          <h3>${esc(s.title)}</h3>
          <p>${esc(s.text)}</p>
        </li>`,
          )
          .join('\n        ')}
      </ol>
    </div>
  </section>`
}

function features(t) {
  return `
  <section class="features" id="imkoniyatlar">
    <div class="wrap">
      <h2>${esc(t.features.title)}</h2>
      <div class="feature-cols">
        ${t.features.groups
          .map(
            g => `<div class="feature-col">
          <h3>${esc(g.title)}</h3>
          <ul>
            ${g.items.map(i => `<li>${ICON.check}<span>${esc(i)}</span></li>`).join('\n            ')}
          </ul>
        </div>`,
          )
          .join('\n        ')}
      </div>
    </div>
  </section>`
}

function pricing(t) {
  const pr = t.pricing
  const cards = PLANS.map(p => {
    const plan = pr.plans[p.id]
    const price =
      p.price === 0
        ? `<span class="price-num">${esc(pr.free)}</span>`
        : `<span class="price-num">${money(p.price)}</span> <span class="price-cur">${esc(pr.currency)}</span>`
    const extra = [plan.perTestText, plan.minText].filter(Boolean).map(x => `<p class="plan-extra">${esc(x)}</p>`).join('')
    return `<article class="plan plan-${p.id}">
          <h3>${esc(plan.name)}</h3>
          <p class="price">${price}</p>
          <p class="plan-unit">${esc(plan.unitText)}</p>
          ${extra}
          <ul>
            ${plan.points.map(x => `<li>${esc(x)}</li>`).join('\n            ')}
          </ul>
          <a class="btn btn-ghost" href="#ariza">${esc(pr.cta)}</a>
        </article>`
  }).join('\n        ')
  return `
  <section class="pricing" id="tariflar">
    <div class="wrap">
      <h2>${esc(pr.title)}</h2>
      <p class="section-lead">${esc(pr.lead)}</p>
      <div class="plans">
        ${cards}
      </div>
      <p class="pricing-note">${esc(pr.note)}</p>
    </div>
  </section>`
}

function faq(t) {
  return `
  <section class="faq" id="savollar">
    <div class="wrap faq-wrap">
      <h2>${esc(t.faq.title)}</h2>
      <div class="faq-list">
        ${t.faq.items
          .map(
            i => `<details>
          <summary>${esc(i.q)}</summary>
          <p>${esc(i.a)}</p>
        </details>`,
          )
          .join('\n        ')}
      </div>
    </div>
  </section>`
}

function field(t, name, { type = 'text', required = false, attrs = '' } = {}) {
  const f = t.form
  const label = `${esc(f.fields[name])}${required ? ' <span aria-hidden="true">*</span>' : ` <small>${esc(f.optional)}</small>`}`
  const control =
    type === 'textarea'
      ? `<textarea id="f-${name}" name="${name}" rows="3" maxlength="2000" aria-describedby="e-${name}"${attrs}></textarea>`
      : `<input id="f-${name}" name="${name}" type="${type}"${required ? ' required' : ''} aria-describedby="e-${name}"${attrs}>`
  return `<div class="field field-${name}">
            <label for="f-${name}">${label}</label>
            ${control}
            <p class="field-error" id="e-${name}" aria-live="polite"></p>
          </div>`
}

function apply(t) {
  const f = t.form
  return `
  <section class="apply" id="ariza">
    <div class="wrap apply-grid">
      <div class="apply-copy">
        <h2>${esc(f.title)}</h2>
        <p>${esc(f.lead)}</p>
        <dl class="contacts">
          <div><dt>${ICON.phone}<span>${esc(t.contacts.phone)}</span></dt><dd><a href="tel:${SITE.phoneHref}">${esc(SITE.phone)}</a></dd></div>
          <div><dt>${ICON.mail}<span>${esc(t.contacts.email)}</span></dt><dd><a href="mailto:${SITE.email}">${esc(SITE.email)}</a></dd></div>
        </dl>
      </div>
      <div class="apply-panel">
        <noscript><p class="form-error is-visible">${esc(f.noscript)}</p></noscript>
        <form id="lead-form" class="lead-form" method="post" novalidate data-endpoint="${SITE.leadsEndpoint}">
          <input type="hidden" name="locale" value="${t.lang}">
          <div class="hp" aria-hidden="true"><label for="f-website">Website</label><input id="f-website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
          ${field(t, 'organization_name', { required: true, attrs: ' autocomplete="organization" maxlength="255"' })}
          ${field(t, 'contact_name', { required: true, attrs: ' autocomplete="name" maxlength="255"' })}
          <div class="field-row">
          ${field(t, 'phone', { type: 'tel', required: true, attrs: ` autocomplete="tel" inputmode="tel" maxlength="30" placeholder="${esc(f.phonePlaceholder)}"` })}
          ${field(t, 'email', { type: 'email', attrs: ' autocomplete="email" maxlength="255"' })}
          </div>
          ${field(t, 'trainees_count', { type: 'number', attrs: ' min="1" max="1000000" inputmode="numeric"' })}
          ${field(t, 'message', { type: 'textarea' })}
          <p class="form-error" role="alert"></p>
          <button class="btn btn-primary btn-submit" type="submit" data-sending="${esc(f.sending)}">${esc(f.submit)}</button>
        </form>
        <div class="form-success" role="status" hidden>
          <div class="success-check">${ICON.check}</div>
          <h3>${esc(f.successTitle)}</h3>
          <p>${esc(f.successText)} <a href="tel:${SITE.phoneHref}">${esc(SITE.phone)}</a></p>
        </div>
      </div>
    </div>
  </section>`
}

export function renderPage(lang, { qr, cssVersion, jsVersion }) {
  const t = CONTENT[lang]
  const other = lang === 'uz' ? CONTENT.ru : CONTENT.uz
  const i18n = JSON.stringify(t.form.errors).replace(/</g, '\\u003c')
  const year = new Date().getFullYear()
  return `<!doctype html>
<html lang="${t.lang}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>${esc(t.title)}</title>
  <meta name="description" content="${esc(t.description)}">
  <link rel="canonical" href="${abs(t.path)}">
  <link rel="alternate" hreflang="uz" href="${abs(CONTENT.uz.path)}">
  <link rel="alternate" hreflang="ru" href="${abs(CONTENT.ru.path)}">
  <link rel="alternate" hreflang="x-default" href="${abs(CONTENT.uz.path)}">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="${esc(SITE.name)}">
  <meta property="og:url" content="${abs(t.path)}">
  <meta property="og:title" content="${esc(t.title)}">
  <meta property="og:description" content="${esc(t.description)}">
  <meta property="og:image" content="${abs('/l/og.png')}">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta property="og:image:alt" content="${esc(t.ogAlt)}">
  <meta property="og:locale" content="${lang === 'uz' ? 'uz_UZ' : 'ru_RU'}">
  <meta property="og:locale:alternate" content="${lang === 'uz' ? 'ru_RU' : 'uz_UZ'}">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="theme-color" content="#1E5B3F">
  <link rel="icon" href="/favicon.ico?v=2" sizes="32x32">
  <link rel="icon" href="/favicon.svg?v=2" type="image/svg+xml">
  <link rel="apple-touch-icon" href="/apple-touch-icon.png?v=2">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="${FONTS}">
  <link rel="stylesheet" href="/l/landing.css?v=${cssVersion}">
  <noscript><style>#lead-form{display:none!important}</style></noscript>
  <script type="application/ld+json">${jsonLd(t)}</script>
</head>
<body>
  <a class="skip" href="#ariza">${esc(t.hero.primary)}</a>
  <header class="site-header">
    <div class="wrap header-row">
      <a class="brand" href="${t.path}">${ICON.shield}<span>${esc(SITE.name)}</span></a>
      <nav class="nav" aria-label="${esc(t.nav.features)}">
        <a href="#imkoniyatlar">${esc(t.nav.features)}</a>
        <a href="#tariflar">${esc(t.nav.pricing)}</a>
        <a href="#savollar">${esc(t.nav.faq)}</a>
        <a href="#ariza">${esc(t.nav.apply)}</a>
      </nav>
      <div class="header-actions">
        <a class="lang" href="${other.path}" hreflang="${other.lang}" lang="${other.lang}" title="${esc(t.nav.otherLabel)}">${esc(t.nav.other)}</a>
        <a class="btn btn-small" href="/login"><span class="login-long">${esc(t.nav.login)}</span><span class="login-short">${esc(t.nav.loginShort)}</span></a>
      </div>
    </div>
  </header>
  <main>${hero(t, qr)}${steps(t)}${features(t)}${pricing(t)}${faq(t)}${apply(t)}
  </main>
  <footer class="site-footer">
    <div class="wrap footer-row">
      <p>© ${year} ${esc(t.footer.rights)}</p>
      <p><a href="tel:${SITE.phoneHref}">${esc(SITE.phone)}</a> <a href="mailto:${SITE.email}">${esc(SITE.email)}</a></p>
    </div>
  </footer>
  <script id="lead-i18n" type="application/json">${i18n}</script>
  <script src="/l/landing.js?v=${jsVersion}" defer></script>
</body>
</html>
`
}
