// Landing sahifani yig'adi: node frontend/landing/build.mjs [chiqish papkasi]
// Natija: index.html, ru/index.html, robots.txt, sitemap.xml va /l/ ostidagi assetlar.
import { mkdirSync, readFileSync, writeFileSync, copyFileSync } from 'node:fs'
import { createHash } from 'node:crypto'
import { fileURLToPath } from 'node:url'
import { dirname, join, resolve } from 'node:path'
import { SITE, CONTENT } from './content.mjs'
import { renderPage } from './template.mjs'

const here = dirname(fileURLToPath(import.meta.url))
const asset = name => join(here, 'assets', name)
const version = file => createHash('sha1').update(readFileSync(file)).digest('hex').slice(0, 10)

// Ilovaning ichki sahifalari qidiruvga chiqmasin (faqat landing indekslanadi).
const PRIVATE_PATHS = [
  '/api/', '/login', '/dashboard', '/organizations', '/employees', '/departments', '/positions',
  '/exams', '/orders', '/notifications', '/reports', '/settings', '/certificates', '/monitoring',
  '/test/', '/sertifikat/', '/storage/', '/assets/',
]

function robots() {
  return ['User-agent: *', ...PRIVATE_PATHS.map(p => `Disallow: ${p}`), '', `Sitemap: ${SITE.url}/sitemap.xml`, ''].join('\n')
}

function sitemap(date) {
  const urls = Object.values(CONTENT).map(
    t => `  <url>
    <loc>${SITE.url}${t.path}</loc>
    <lastmod>${date}</lastmod>
${Object.values(CONTENT).map(a => `    <xhtml:link rel="alternate" hreflang="${a.lang}" href="${SITE.url}${a.path}"/>`).join('\n')}
  </url>`,
  )
  return `<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
${urls.join('\n')}
</urlset>
`
}

export function build(outDir = join(here, 'dist')) {
  const out = resolve(outDir)
  mkdirSync(join(out, 'ru'), { recursive: true })
  mkdirSync(join(out, 'l'), { recursive: true })

  for (const name of ['landing.css', 'landing.js', 'og.png']) copyFileSync(asset(name), join(out, 'l', name))

  const qr = readFileSync(asset('qr.svg'), 'utf8')
    .replace(/<svg[^>]*viewBox="([^"]+)"[^>]*>/, '<svg viewBox="$1" role="img" aria-hidden="true" shape-rendering="crispEdges">')
    .replace(/fill="#000"/g, 'fill="currentColor"')
    .replace(/ class="[^"]*"/g, '')
  const opts = { qr, cssVersion: version(asset('landing.css')), jsVersion: version(asset('landing.js')) }

  writeFileSync(join(out, 'index.html'), renderPage('uz', opts))
  writeFileSync(join(out, 'ru', 'index.html'), renderPage('ru', opts))
  writeFileSync(join(out, 'robots.txt'), robots())
  writeFileSync(join(out, 'sitemap.xml'), sitemap(new Date().toISOString().slice(0, 10)))
  return out
}

if (process.argv[1] && resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
  console.log('landing built:', build(process.argv[2]))
}
