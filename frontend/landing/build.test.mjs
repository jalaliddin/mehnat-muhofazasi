// Landing yig'ilishi: node --test frontend/landing/build.test.mjs
import { test, before } from 'node:test'
import assert from 'node:assert/strict'
import { readFileSync, existsSync, rmSync } from 'node:fs'
import { fileURLToPath } from 'node:url'
import { dirname, join } from 'node:path'
import { build } from './build.mjs'

const here = dirname(fileURLToPath(import.meta.url))
const out = join(here, 'dist-test')
const read = p => readFileSync(join(out, p), 'utf8')
const ldJson = html => [...html.matchAll(/<script type="application\/ld\+json">([\s\S]*?)<\/script>/g)].map(m => JSON.parse(m[1]))

before(() => {
  rmSync(out, { recursive: true, force: true })
  build(out)
})

test('builds both language pages with assets', () => {
  for (const p of ['index.html', 'ru/index.html', 'robots.txt', 'sitemap.xml', 'l/landing.css', 'l/landing.js', 'l/og.png']) {
    assert.ok(existsSync(join(out, p)), `${p} missing`)
  }
  assert.match(read('index.html'), /<html lang="uz">/)
  assert.match(read('ru/index.html'), /<html lang="ru">/)
})

test('canonical, hreflang and og:image are absolute', () => {
  const uz = read('index.html')
  const ru = read('ru/index.html')
  assert.match(uz, /<link rel="canonical" href="https:\/\/mehnatmuhofazasi\.uz\/">/)
  assert.match(ru, /<link rel="canonical" href="https:\/\/mehnatmuhofazasi\.uz\/ru\/">/)
  for (const html of [uz, ru]) {
    assert.match(html, /<link rel="alternate" hreflang="uz" href="https:\/\/mehnatmuhofazasi\.uz\/">/)
    assert.match(html, /<link rel="alternate" hreflang="ru" href="https:\/\/mehnatmuhofazasi\.uz\/ru\/">/)
    assert.match(html, /<link rel="alternate" hreflang="x-default" href="https:\/\/mehnatmuhofazasi\.uz\/">/)
    assert.match(html, /<meta property="og:image" content="https:\/\/mehnatmuhofazasi\.uz\/l\/og\.png">/)
    assert.match(html, /<title>[^<]{20,70}<\/title>/)
    assert.match(html, /<meta name="description" content="[^"]{80,170}">/)
  }
})

test('JSON-LD parses and has FAQPage and offers', () => {
  for (const html of [read('index.html'), read('ru/index.html')]) {
    const types = ldJson(html).flatMap(d => (d['@graph'] || [d]).map(x => x['@type']))
    assert.ok(types.includes('FAQPage'), 'FAQPage')
    assert.ok(types.includes('Organization'), 'Organization')
    const offers = ldJson(html).flatMap(d => d['@graph'] || [d]).flatMap(x => x.offers || x.hasOfferCatalog?.itemListElement || [])
    assert.ok(offers.length >= 4, 'four offers')
    assert.ok(offers.every(o => o.priceCurrency === 'UZS'))
  }
})

test('tariff prices and contacts are exact', () => {
  for (const html of [read('index.html'), read('ru/index.html')]) {
    for (const price of ['25 000', '2 000 000', '15 000']) assert.ok(html.includes(price), price)
    assert.ok(html.includes('href="tel:+998975150510"'))
    assert.ok(html.includes('+998 97 515 05 10'))
    assert.ok(html.includes('href="mailto:info@mehnatmuhofazasi.uz"'))
  }
})

test('robots.txt hides the app and points to the sitemap', () => {
  const robots = read('robots.txt')
  for (const path of ['/api/', '/dashboard', '/login', '/test/', '/sertifikat/']) {
    assert.match(robots, new RegExp(`^Disallow: ${path.replace(/\//g, '\\/')}$`, 'm'))
  }
  assert.match(robots, /^Sitemap: https:\/\/mehnatmuhofazasi\.uz\/sitemap\.xml$/m)
})

test('sitemap lists only the two landing pages', () => {
  const locs = [...read('sitemap.xml').matchAll(/<loc>([^<]+)<\/loc>/g)].map(m => m[1])
  assert.deepEqual(locs, ['https://mehnatmuhofazasi.uz/', 'https://mehnatmuhofazasi.uz/ru/'])
})

test('form posts to the leads API with the backend field names', () => {
  const uz = read('index.html')
  assert.match(uz, /data-endpoint="\/api\/public\/leads"/)
  for (const name of ['organization_name', 'contact_name', 'phone', 'email', 'trainees_count', 'message', 'website']) {
    assert.match(uz, new RegExp(`name="${name}"`), name)
  }
  assert.match(uz, /name="locale" value="uz"/)
  assert.match(read('ru/index.html'), /name="locale" value="ru"/)
})

test('hidden attribute wins over display rules (form hides after success)', () => {
  const css = read('l/landing.css')
  assert.match(css, /\[hidden\]\s*\{\s*display:\s*none\s*!important;?\s*\}/)
})

test('without JavaScript the form is hidden and never sends data in the URL', () => {
  for (const file of ['index.html', 'ru/index.html']) {
    const html = read(file)
    assert.match(html, /<form id="lead-form"[^>]*\smethod="post"/, `${file}: native submit must be POST`)
    const head = html.slice(0, html.indexOf('</head>'))
    assert.match(head, /<noscript><style>#lead-form\s*\{\s*display:\s*none\s*!important;?\s*\}<\/style><\/noscript>/, `${file}: form hidden without JS`)
    const form = html.slice(html.indexOf('<form id="lead-form"'), html.indexOf('</form>'))
    assert.doesNotMatch(form, /<noscript>/, `${file}: no-JS message must sit outside the hidden form`)
    assert.match(html, /<noscript><p class="form-error is-visible">/, `${file}: no-JS message present`)
  }
})

test('copy does not promise deadline reminders (nothing schedules them)', () => {
  assert.doesNotMatch(read('index.html'), /eslatma/i)
  assert.doesNotMatch(read('ru/index.html'), /напомина/i)
})

test('pages link the brand favicon set by versioned URLs', () => {
  for (const file of ['index.html', 'ru/index.html']) {
    const html = read(file)
    assert.match(html, /<link rel="icon" href="\/favicon\.ico\?v=2" sizes="32x32">/, file)
    assert.match(html, /<link rel="icon" href="\/favicon\.svg\?v=2" type="image\/svg\+xml">/, file)
    assert.match(html, /<link rel="apple-touch-icon" href="\/apple-touch-icon\.png\?v=2">/, file)
    assert.doesNotMatch(html, /href="\/favicon\.ico"/, `${file}: old unversioned link stays cached for a year`)
  }
})
