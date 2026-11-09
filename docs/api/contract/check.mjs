// Contrôle de conformité : l'API réelle respecte-t-elle docs/api/openapi.yaml ?
//
//   node check.mjs [--base=http://127.0.0.1:8001/api/v1] [--auth]
//
// Pour chaque appel : statut attendu, statut documenté, corps conforme au schéma,
// aucun champ renvoyé sans être documenté. Vérifie aussi que chaque route Laravel /api/v1 est documentée.
// --auth ajoute les parcours de compte (inscription, connexion…) : ils créent un compte,
// à lancer UNIQUEMENT sur une base jetable (voir docs/api/README.md).

import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import Ajv2020 from 'ajv/dist/2020.js';
import addFormats from 'ajv-formats';
import YAML from 'yaml';

const here = dirname(fileURLToPath(import.meta.url));
const laravelRoot = resolve(here, '../../..');
const spec = YAML.parse(readFileSync(resolve(here, '../openapi.yaml'), 'utf8'));

const args = process.argv.slice(2);
const withAuth = args.includes('--auth');
const base = (args.find((a) => a.startsWith('--base='))?.slice(7) ?? process.env.API_BASE_URL ?? 'http://127.0.0.1:8001/api/v1').replace(/\/$/, '');

const ajv = new Ajv2020({ allErrors: true, strict: false, validateSchema: false });
addFormats(ajv);
ajv.addFormat('password', true);
ajv.addSchema(spec, 'spec');

// ── Lecture de la spécification ─────────────────────────────────────────────
const esc = (s) => s.replace(/~/g, '~0').replace(/\//g, '~1');
const at = (pointer) => pointer.slice(2).split('/').map((p) => p.replace(/~1/g, '/').replace(/~0/g, '~')).reduce((o, k) => o?.[k], spec);
const deref = (s) => {
  while (s?.$ref) s = at(s.$ref);
  return s;
};

/** Pointeur JSON du schéma de réponse (statut donné) d'une opération, ou null. */
function responseSchemaPointer(path, method, status) {
  let ptr = `#/paths/${esc(path)}/${method}/responses/${status}`;
  let resp = at(ptr);
  if (resp?.$ref) {
    ptr = resp.$ref;
    resp = deref(resp);
  }
  return resp?.content?.['application/json']?.schema ? `${ptr}/content/application~1json/schema` : null;
}

const validators = new Map();
function validatorFor(pointer) {
  if (!validators.has(pointer)) validators.set(pointer, ajv.compile({ $ref: `spec${pointer}` }));
  return validators.get(pointer);
}

/**
 * Toutes les parties d'un schéma (allOf aplati ; pour oneOf/anyOf, la branche qui correspond le mieux à la donnée :
 * null pour null, sinon, pour un objet, celle qui documente le plus de ses champs et à laquelle il en manque le moins).
 */
function parts(schema, data) {
  schema = deref(schema);
  if (!schema) return [];
  const out = [schema, ...(schema.allOf ?? []).flatMap((s) => parts(s, data))];
  for (const key of ['oneOf', 'anyOf']) {
    const branches = (schema[key] ?? []).map(deref).filter((b) => (b.type === 'null') === (data === null));
    const branch = branches.length > 1 && data && typeof data === 'object' && !Array.isArray(data)
      ? branches.map((b) => [b, fit(b, data)]).reduce((best, cur) => (cur[1] > best[1] ? cur : best))[0]
      : branches[0];
    if (branch) out.push(...parts(branch, data));
  }
  return out;
}

/** Adéquation d'une branche à un objet : champs documentés présents, moins les champs exigés absents. */
function fit(branch, data) {
  const ps = parts(branch, data);
  const known = new Set(ps.flatMap((p) => Object.keys(p.properties ?? {})));
  const required = new Set(ps.flatMap((p) => p.required ?? []));
  const keys = Object.keys(data);
  return keys.filter((k) => known.has(k)).length - [...required].filter((k) => !(k in data)).length * 2;
}

/** Champs présents dans la réponse mais absents de la documentation. */
function undocumented(data, schema, where, out) {
  if (data === null || typeof data !== 'object') return out;
  const ps = parts(schema, data);
  if (Array.isArray(data)) {
    const items = ps.map((p) => p.items).filter(Boolean);
    if (items.length) data.forEach((d, i) => undocumented(d, { allOf: items }, `${where}[${i}]`, out));
    return out;
  }
  const props = {};
  for (const p of ps) {
    for (const [k, v] of Object.entries(p.properties ?? {})) props[k] = props[k] ? { allOf: [props[k], v] } : v;
  }
  const extra = ps.map((p) => p.additionalProperties).find((a) => a !== undefined);
  for (const [k, v] of Object.entries(data)) {
    if (props[k]) undocumented(v, props[k], `${where}.${k}`, out);
    else if (extra && typeof extra === 'object') undocumented(v, extra, `${where}.${k}`, out);
    else if (extra !== true) out.push(`${where}.${k}`);
  }
  return out;
}

// ── Appels ──────────────────────────────────────────────────────────────────
const exercised = new Set();
let failures = 0;
let passes = 0;

// L'API limite à 120 appels par minute et par adresse IP (routes publiques) : la vérification, qui en fait près de
// 200, se met en pause avant de dépasser 110 par minute — sinon les derniers contrôles échoueraient en 429.
const sent = [];
async function respectRateLimit() {
  const now = Date.now();
  while (sent.length && now - sent[0] > 60_000) sent.shift();
  if (sent.length >= 110) {
    const wait = 60_000 - (now - sent[0]) + 500;
    console.log(`  · pause de ${Math.ceil(wait / 1000)} s (limite de l'API : 120 appels par minute)`);
    await new Promise((r) => setTimeout(r, wait));
    sent.length = 0;
  }
  sent.push(Date.now());
}

async function call(label, method, path, { url = path, body, token, lang, headers: extra = {}, expect }) {
  await respectRateLimit();
  const headers = { Accept: 'application/json', 'Accept-Language': lang ?? 'fr', ...extra };
  if (body !== undefined) headers['Content-Type'] = 'application/json';
  if (token) headers.Authorization = `Bearer ${token}`;

  const problems = [];
  let res;
  let json;
  try {
    res = await fetch(base + url, { method, headers, body: body === undefined ? undefined : JSON.stringify(body) });
    const text = await res.text();
    // 204 : réponse vide attendue.
    if (res.status !== 204) {
      try {
        json = JSON.parse(text);
      } catch {
        problems.push(`réponse non JSON : ${text.slice(0, 120)}`);
      }
    }
  } catch (e) {
    problems.push(`serveur injoignable (${e.cause?.code ?? e.message})`);
  }

  if (res) {
    const m = method.toLowerCase();
    exercised.add(`${method} ${path} ${res.status}`);
    if (res.status !== expect) problems.push(`statut ${res.status}, attendu ${expect}`);
    if (!spec.paths[path]?.[m]) {
      problems.push('opération non documentée');
    } else if (!spec.paths[path][m].responses[res.status]) {
      problems.push(`statut ${res.status} non documenté pour cette opération`);
    } else if (json !== undefined) {
      if (!res.headers.get('content-type')?.includes('application/json')) problems.push('Content-Type ≠ application/json');
      const ptr = responseSchemaPointer(path, m, res.status);
      if (ptr) {
        const validate = validatorFor(ptr);
        if (!validate(json)) {
          for (const err of validate.errors.slice(0, 5)) problems.push(`schéma : ${err.instancePath || '/'} ${err.message}`);
        }
        const extra = undocumented(json, { $ref: ptr }, '', []);
        for (const f of [...new Set(extra.map((e) => e.replace(/\[\d+\]/g, '[]')))]) problems.push(`champ non documenté : ${f}`);
      }
    }
  }

  if (problems.length) {
    failures++;
    console.log(`  ✘ ${label}`);
    for (const p of problems) console.log(`      → ${p}`);
  } else {
    passes++;
    console.log(`  ✔ ${label}`);
  }
  return { status: res?.status, json, headers: res?.headers };
}

// ── Scénarios ───────────────────────────────────────────────────────────────
console.log(`\nContrôle de conformité — ${base}\n`);

console.log('Démarrage');
const metaFr = await call('GET /meta', 'GET', '/meta', { expect: 200 });
if (metaFr.headers?.get('content-language') !== 'fr') console.log('  ✘ Content-Language: fr attendu'), failures++;
const metaEn = await call('GET /meta (anglais)', 'GET', '/meta', { lang: 'en', expect: 200 });
if (metaEn.headers?.get('content-language') !== 'en') console.log('  ✘ Content-Language: en attendu'), failures++;

console.log('\nAccueil');
await call('GET /home', 'GET', '/home', { expect: 200 });
await call('GET /home (anglais)', 'GET', '/home', { lang: 'en', expect: 200 });
await call('GET /home jeton invalide → ignoré', 'GET', '/home', { token: '1|faux', expect: 200 });
await call('GET /recommendations?k=3', 'GET', '/recommendations', { url: '/recommendations?k=3', expect: 200 });
await call('GET /recommendations?k=500 → borné', 'GET', '/recommendations', { url: '/recommendations?k=500', expect: 200 });

console.log('\nPour vous');
await call('GET /preferences/options', 'GET', '/preferences/options', { expect: 200 });
await call('GET /preferences/options (anglais)', 'GET', '/preferences/options', { lang: 'en', expect: 200 });
const device = { 'X-Device-Id': 'controle-conformite-0001' };
await call('GET /recommendations profil visiteur', 'GET', '/recommendations', { url: '/recommendations?interests=culture,nature&budget=eco&travel_type=couple', headers: device, expect: 200 });
await call('GET /home profil visiteur', 'GET', '/home', { url: '/home?interests=plage', headers: device, expect: 200 });
const someEvent = (await call('GET /events (clé pour consultation)', 'GET', '/events', { url: '/events?periode=all', expect: 200 })).json?.data?.[0];
if (someEvent) await call('POST /interactions (visiteur)', 'POST', '/interactions', { body: { item_key: `event:${someEvent.id}` }, headers: device, expect: 202 });
await call('POST /interactions clé invalide → 422', 'POST', '/interactions', { body: { item_key: 'article:1' }, headers: device, expect: 422 });
await call('POST /interactions fiche inexistante → 404', 'POST', '/interactions', { body: { item_key: 'event:999999999' }, headers: device, expect: 404 });
await call('DELETE /preferences (visiteur)', 'DELETE', '/preferences', { headers: device, expect: 204 });
await call('GET /preferences sans jeton → 401', 'GET', '/preferences', { expect: 401 });

console.log('\nMon séjour');
await call('GET /trips/options', 'GET', '/trips/options', { expect: 200 });
await call('GET /trips/options profil visiteur', 'GET', '/trips/options', { url: '/trips/options?budget=eco', expect: 200 });
// Le calcul réussi enregistre un séjour : il n'est lancé qu'avec --auth (base jetable).
await call('POST /trips vide → 422', 'POST', '/trips', { body: {}, expect: 422 });
await call('POST /trips ville inconnue → 422', 'POST', '/trips', { body: { city_ids: [999999999], days: 2, budget_xof: 200000, travelers: 2, pace: 'modere' }, expect: 422 });
await call('GET /trips/{uuid} inconnu → 404', 'GET', '/trips/{uuid}', { url: '/trips/00000000-0000-4000-8000-000000000000', expect: 404 });
await call('GET /trips sans jeton → 401', 'GET', '/trips', { expect: 401 });
await call('POST /trips/{uuid}/save sans jeton → 401', 'POST', '/trips/{uuid}/save', { url: '/trips/00000000-0000-4000-8000-000000000000/save', expect: 401 });
await call('DELETE /trips/{uuid}/save sans jeton → 401', 'DELETE', '/trips/{uuid}/save', { url: '/trips/00000000-0000-4000-8000-000000000000/save', expect: 401 });

console.log('\nAnnuaire');
const sectors = (await call('GET /sectors', 'GET', '/sectors', { expect: 200 })).json?.data ?? [];
await call('GET /sectors (anglais)', 'GET', '/sectors', { lang: 'en', expect: 200 });
for (const s of sectors) {
  await call(`GET /sectors/${s.slug}/establishments`, 'GET', '/sectors/{slug}/establishments', { url: `/sectors/${s.slug}/establishments?per_page=5`, expect: 200 });
}
await call('GET /sectors/{slug}/establishments page 2', 'GET', '/sectors/{slug}/establishments', { url: '/sectors/hotels/establishments?per_page=5&page=2', expect: 200 });
for (const s of sectors) await call(`GET /sectors/${s.slug}/filters`, 'GET', '/sectors/{slug}/filters', { url: `/sectors/${s.slug}/filters`, expect: 200 });
const hotelFilters = sectors.some((s) => s.slug === 'hotels') ? (await call('GET /sectors/hotels/filters (choix)', 'GET', '/sectors/{slug}/filters', { url: '/sectors/hotels/filters', expect: 200 })).json?.data : null;
if (hotelFilters?.cities?.[0]) {
  await call('GET /sectors/hotels/establishments filtrés (ville, budget, note, vérifiés)', 'GET', '/sectors/{slug}/establishments', {
    url: `/sectors/hotels/establishments?city=${hotelFilters.cities[0].id}&price=mid&rating=3&verified=0`,
    expect: 200,
  });
  await call('GET /sectors/hotels/filters avec filtres (nombres croisés)', 'GET', '/sectors/{slug}/filters', {
    url: `/sectors/hotels/filters?city=${hotelFilters.cities[0].id}&price=mid&rating=3&verified=0`,
    expect: 200,
  });
}
for (const s of sectors.filter((x) => x.count > 0)) {
  const first = (await call(`GET /sectors/${s.slug}/establishments (1er, pour la fiche)`, 'GET', '/sectors/{slug}/establishments', { url: `/sectors/${s.slug}/establishments?per_page=1`, expect: 200 })).json?.data?.[0];
  if (!first) continue;
  await call(`GET /sectors/${s.slug}/establishments/{establishment}`, 'GET', '/sectors/{slug}/establishments/{establishment}', { url: `/sectors/${s.slug}/establishments/${first.slug}`, expect: 200 });
  await call(`GET /sectors/${s.slug}/establishments/{establishment}/offers`, 'GET', '/sectors/{slug}/establishments/{establishment}/offers', { url: `/sectors/${s.slug}/establishments/${first.slug}/offers`, expect: 200 });
  await call(`GET /sectors/${s.slug}/establishments/{establishment}/reviews`, 'GET', '/sectors/{slug}/establishments/{establishment}/reviews', { url: `/sectors/${s.slug}/establishments/${first.slug}/reviews`, expect: 200 });
}
await call('GET /sectors/hotels/establishments/inconnu → 404', 'GET', '/sectors/{slug}/establishments/{establishment}', { url: '/sectors/hotels/establishments/inconnu', expect: 404 });
await call('GET /sectors/hotels/establishments/inconnu/reviews → 404', 'GET', '/sectors/{slug}/establishments/{establishment}/reviews', { url: '/sectors/hotels/establishments/inconnu/reviews', expect: 404 });
// Réservation d'un hébergement : première chambre réservable de l'onglet Chambres.
const hotel = sectors.some((x) => x.slug === 'hotels' && x.count > 0)
  ? (await call('GET /sectors/hotels/establishments (pour réserver)', 'GET', '/sectors/{slug}/establishments', { url: '/sectors/hotels/establishments?per_page=1', expect: 200 })).json?.data?.[0]
  : null;
if (hotel) {
  const rooms = (await call('GET onglet Chambres (clé de réservation)', 'GET', '/sectors/{slug}/establishments/{establishment}/offers', { url: `/sectors/hotels/establishments/${hotel.slug}/offers`, expect: 200 })).json?.data?.groups?.[0]?.items ?? [];
  const key = rooms.find((r) => r.booking_key)?.booking_key;
  if (key) {
    const day = (n) => new Date(Date.now() + n * 86400000).toISOString().slice(0, 10);
    await call('GET /stays/{slug}/availability', 'GET', '/stays/{slug}/availability', { url: `/stays/${hotel.slug}/availability?room=${encodeURIComponent(key)}`, expect: 200 });
    await call('GET /stays/{slug}/quote', 'GET', '/stays/{slug}/quote', { url: `/stays/${hotel.slug}/quote?room=${encodeURIComponent(key)}&check_in=${day(30)}&check_out=${day(33)}&rooms=1&guests=2&promo_code=FAUX`, expect: 200 });
    await call('GET /stays/{slug}/quote dates passées → 422', 'GET', '/stays/{slug}/quote', { url: `/stays/${hotel.slug}/quote?room=${encodeURIComponent(key)}&check_in=${day(-3)}&check_out=${day(-1)}`, expect: 422 });
  }
  await call('GET /stays/{slug}/availability chambre inconnue → 404', 'GET', '/stays/{slug}/availability', { url: `/stays/${hotel.slug}/availability?room=inconnue`, expect: 404 });
}
await call('POST /stays/{slug}/bookings sans jeton → 401', 'POST', '/stays/{slug}/bookings', { url: '/stays/inconnu/bookings', body: {}, expect: 401 });
await call('GET /favorites sans jeton → 401', 'GET', '/favorites', { url: '/favorites', expect: 401 });
await call('POST /favorites sans jeton → 401', 'POST', '/favorites', { url: '/favorites', body: {}, expect: 401 });
await call('GET /bookings sans jeton → 401', 'GET', '/bookings', { url: '/bookings', expect: 401 });
await call('POST /bookings/{id}/cancel sans jeton → 401', 'POST', '/bookings/{id}/cancel', { url: '/bookings/1/cancel', expect: 401 });
await call('GET /bookings/{id} sans jeton → 401', 'GET', '/bookings/{id}', { url: '/bookings/1', expect: 401 });
await call('POST /bookings/{id}/payment/verify sans jeton → 401', 'POST', '/bookings/{id}/payment/verify', { url: '/bookings/1/payment/verify', expect: 401 });
await call('GET /sectors/hotels/filters?rating=2 → 422', 'GET', '/sectors/{slug}/filters', { url: '/sectors/hotels/filters?rating=2', expect: 422 });
await call('GET /sectors/restaurants/establishments?price=low → 422', 'GET', '/sectors/{slug}/establishments', { url: '/sectors/restaurants/establishments?price=low', expect: 422 });
await call('GET /sectors/inconnu/filters → 404', 'GET', '/sectors/{slug}/filters', { url: '/sectors/inconnu/filters', expect: 404 });
await call('GET /sectors/inconnu/establishments → 404', 'GET', '/sectors/{slug}/establishments', { url: '/sectors/inconnu/establishments', expect: 404 });
await call('GET /sectors/hotels/establishments?per_page=99 → 422', 'GET', '/sectors/{slug}/establishments', { url: '/sectors/hotels/establishments?per_page=99', expect: 422 });

console.log('\nCulture');
await call('GET /audio-guides', 'GET', '/audio-guides', { url: '/audio-guides?per_page=5', expect: 200 });
await call('GET /audio-guides?per_page=99 → 422', 'GET', '/audio-guides', { url: '/audio-guides?per_page=99', expect: 422 });

console.log('\nQR codes');
await call('GET /qr/{code} inconnu → 404', 'GET', '/qr/{code}', { url: '/qr/ZZZZ9999', expect: 404 });
// Code d'essai de la base jetable (TEST2345 → élément culturel), casse indifférente.
await call('GET /qr/{code}', 'GET', '/qr/{code}', { url: '/qr/test2345', expect: 200 });

console.log('\nRecherche');
await call('GET /search/suggestions', 'GET', '/search/suggestions', { url: '/search/suggestions?q=abidjan', expect: 200 });
await call('GET /search/suggestions (1 caractère : vide)', 'GET', '/search/suggestions', { url: '/search/suggestions?q=a', expect: 200 });
await call('GET /search (regroupé)', 'GET', '/search', { url: '/search?q=abidjan', expect: 200 });
for (const type of ['establishment', 'event', 'article']) {
  await call(`GET /search?type=${type}`, 'GET', '/search', { url: `/search?q=abidjan&type=${type}&per_page=2`, expect: 200 });
}
await call('GET /search (1 caractère) → 422', 'GET', '/search', { url: '/search?q=a', expect: 422 });
await call('GET /search?type=photo → 422', 'GET', '/search', { url: '/search?q=abidjan&type=photo', expect: 422 });

console.log('\nAssistant');
// Une question réussie est journalisée (ai_chat_logs) : elle n'est posée qu'avec --auth (base jetable).
await call('POST /assistant/messages vide → 422', 'POST', '/assistant/messages', { body: {}, expect: 422 });
await call('POST /assistant/messages historique invalide → 422', 'POST', '/assistant/messages', { body: { message: 'ok', history: [{ role: 'robot', text: 'x' }] }, expect: 422 });
await call('POST /assistant/messages/{id}/feedback note invalide → 422', 'POST', '/assistant/messages/{id}/feedback', { url: '/assistant/messages/1/feedback', body: { rating: 5 }, expect: 422 });

console.log('\nAutour de moi');
await call('GET /nearby (Plateau, 10 km)', 'GET', '/nearby', { url: '/nearby?lat=5.33&lng=-4.02&radius=10', expect: 200 });
await call('GET /nearby?category=eat&open_now=1', 'GET', '/nearby', { url: '/nearby?lat=5.33&lng=-4.02&radius=50&category=eat&open_now=1', expect: 200 });
await call('GET /nearby (anglais)', 'GET', '/nearby', { url: '/nearby?lat=5.33&lng=-4.02', lang: 'en', expect: 200 });
await call('GET /nearby sans position → 422', 'GET', '/nearby', { expect: 422 });
await call('GET /nearby?radius=80 → 422', 'GET', '/nearby', { url: '/nearby?lat=5.33&lng=-4.02&radius=80', expect: 422 });
await call('GET /cities', 'GET', '/cities', { expect: 200 });

console.log('\nÉvénements');
await call('GET /events (à venir, défaut)', 'GET', '/events', { expect: 200 });
await call('GET /events?periode=past', 'GET', '/events', { url: '/events?periode=past', expect: 200 });
await call('GET /events?q=… (page vide)', 'GET', '/events', { url: '/events?q=zzqqxxaucunresultat', expect: 200 });
await call('GET /events?periode=demain → 422', 'GET', '/events', { url: '/events?periode=demain', expect: 422 });
await call('GET /events?per_page=99 → 422', 'GET', '/events', { url: '/events?per_page=99', expect: 422 });

const slugs = [];
for (let page = 1; page <= 10; page++) {
  const r = await call(`GET /events?periode=all page ${page}`, 'GET', '/events', { url: `/events?periode=all&per_page=50&page=${page}`, expect: 200 });
  slugs.push(...(r.json?.data ?? []).map((e) => e.slug));
  if (!r.json?.links?.next) break;
}
for (const slug of slugs) await call(`GET /events/${slug}`, 'GET', '/events/{slug}', { url: `/events/${encodeURIComponent(slug)}`, expect: 200 });
await call('GET /events/inexistant → 404', 'GET', '/events/{slug}', { url: '/events/ce-slug-n-existe-pas', expect: 404 });

await call('GET /event-cities', 'GET', '/event-cities', { url: '/event-cities?periode=all', expect: 200 });
await call('GET /events?du=&au= (dates)', 'GET', '/events', { url: '/events?periode=all&du=2026-01-01&au=2026-12-31', expect: 200 });
await call('GET /events au avant du → 422', 'GET', '/events', { url: '/events?du=2026-12-31&au=2026-01-01', expect: 422 });
const cats = await call('GET /event-categories', 'GET', '/event-categories', { expect: 200 });
const cat = cats.json?.data?.[0]?.slug;
if (cat) await call(`GET /events?categorie=${cat}`, 'GET', '/events', { url: `/events?periode=all&categorie=${cat}`, expect: 200 });

console.log('\nTourisme — villes, pages des villes, fiches des sites');
const tcats = await call('GET /tourist-categories', 'GET', '/tourist-categories', { expect: 200 });
const tcities = await call('GET /tourist-cities', 'GET', '/tourist-cities', { expect: 200 });
const tcat = tcats.json?.data?.[0]?.slug;
if (tcat) await call(`GET /tourist-cities?categorie=${tcat}`, 'GET', '/tourist-cities', { url: `/tourist-cities?categorie=${tcat}`, expect: 200 });
await call('GET /tourist-cities?q=… (anglais)', 'GET', '/tourist-cities', { url: '/tourist-cities?q=a', lang: 'en', expect: 200 });
const siteSlugs = [];
for (const [i, c] of (tcities.json?.data ?? []).entries()) {
  const r = await call(`GET /tourist-cities/${c.slug}`, 'GET', '/tourist-cities/{slug}', { url: `/tourist-cities/${encodeURIComponent(c.slug)}`, expect: 200 });
  // Fiches : les sites des 3 premières villes (assez pour couvrir les cas, sans dépasser la limite d'appels).
  if (i < 3) siteSlugs.push(...(r.json?.data?.sites ?? []).map((s) => s.slug));
}
for (const slug of siteSlugs) await call(`GET /tourist-sites/${slug}`, 'GET', '/tourist-sites/{slug}', { url: `/tourist-sites/${encodeURIComponent(slug)}`, expect: 200 });
await call('GET /tourist-cities/inexistante → 404', 'GET', '/tourist-cities/{slug}', { url: '/tourist-cities/ville-inexistante', expect: 404 });
await call('GET /tourist-sites/inexistant → 404', 'GET', '/tourist-sites/{slug}', { url: '/tourist-sites/site-inexistant', expect: 404 });

console.log('\nCultures — peuples, page d\'un peuple');
const cdomains = await call('GET /cultural-domains', 'GET', '/cultural-domains', { expect: 200 });
const cpeoples = await call('GET /cultural-peoples', 'GET', '/cultural-peoples', { expect: 200 });
const cdom = cdomains.json?.data?.[0]?.slug;
if (cdom) await call(`GET /cultural-peoples?domaine=${cdom}`, 'GET', '/cultural-peoples', { url: `/cultural-peoples?domaine=${cdom}&zone=Nord`, expect: 200 });
for (const p of cpeoples.json?.data ?? []) {
  await call(`GET /cultural-peoples/${p.slug}`, 'GET', '/cultural-peoples/{slug}', { url: `/cultural-peoples/${encodeURIComponent(p.slug)}`, lang: p.id % 2 ? 'en' : 'fr', expect: 200 });
}
const elementSlugs = [];
for (let page = 1; page <= 5; page++) {
  const r = await call(`GET /cultural-elements page ${page}`, 'GET', '/cultural-elements', { url: `/cultural-elements?per_page=50&page=${page}`, expect: 200 });
  elementSlugs.push(...(r.json?.data ?? []).map((e) => e.slug));
  if (!r.json?.links?.next) break;
}
if (cdom) await call(`GET /cultural-elements?domaine=${cdom}`, 'GET', '/cultural-elements', { url: `/cultural-elements?domaine=${cdom}&q=a`, expect: 200 });
await call('GET /cultural-elements?ville=man', 'GET', '/cultural-elements', { url: '/cultural-elements?ville=man', expect: 200 });
await call('GET /cultural-elements?per_page=99 → 422', 'GET', '/cultural-elements', { url: '/cultural-elements?per_page=99', expect: 422 });
// Pages des éléments : les 25 premières (assez pour couvrir les cas, sans dépasser la limite d'appels).
for (const slug of elementSlugs.slice(0, 25)) await call(`GET /cultural-elements/${slug}`, 'GET', '/cultural-elements/{slug}', { url: `/cultural-elements/${encodeURIComponent(slug)}`, expect: 200 });
await call('GET /cultural-elements/inexistant → 404', 'GET', '/cultural-elements/{slug}', { url: '/cultural-elements/element-inexistant', expect: 404 });
await call('GET /cultural-peoples/inexistant → 404', 'GET', '/cultural-peoples/{slug}', { url: '/cultural-peoples/peuple-inexistant', expect: 404 });

console.log('\nMagazine — catégories, articles');
const acats = await call('GET /article-categories', 'GET', '/article-categories', { expect: 200 });
await call('GET /articles', 'GET', '/articles', { expect: 200 });
await call('GET /articles (anglais)', 'GET', '/articles', { url: '/articles?per_page=2', lang: 'en', expect: 200 });
await call('GET /articles?a_la_une=1', 'GET', '/articles', { url: '/articles?a_la_une=1', expect: 200 });
const acat = acats.json?.data?.[0]?.slug;
if (acat) await call(`GET /articles?categorie=${acat}`, 'GET', '/articles', { url: `/articles?categorie=${acat}&q=a`, expect: 200 });
const articlesList = await call('GET /articles (pour les fiches)', 'GET', '/articles', { url: '/articles?per_page=50', expect: 200 });
for (const art of articlesList.json?.data ?? []) await call(`GET /articles/${art.slug}`, 'GET', '/articles/{slug}', { url: `/articles/${encodeURIComponent(art.slug)}`, expect: 200 });
await call('GET /articles/inexistant → 404', 'GET', '/articles/{slug}', { url: '/articles/article-inexistant', expect: 404 });
await call('GET /articles?per_page=99 → 422', 'GET', '/articles', { url: '/articles?per_page=99', expect: 422 });

console.log('\nMédiathèque — vidéos, Cinéma d\'Ivoire');
await call('GET /video-categories', 'GET', '/video-categories', { expect: 200 });
const vids = await call('GET /videos', 'GET', '/videos', { expect: 200 });
await call('GET /videos?rubrique=culture', 'GET', '/videos', { url: '/videos?rubrique=culture', expect: 200 });
await call('GET /videos?rubrique=inconnue → 422', 'GET', '/videos', { url: '/videos?rubrique=inconnue', expect: 422 });
for (const v of (vids.json?.data ?? []).slice(0, 10)) await call(`GET /videos/${v.slug}`, 'GET', '/videos/{slug}', { url: `/videos/${encodeURIComponent(v.slug)}`, expect: 200 });
const vid = vids.json?.data?.[0]?.slug;
if (vid) await call('POST /videos/{slug}/vue', 'POST', '/videos/{slug}/vue', { url: `/videos/${encodeURIComponent(vid)}/vue`, expect: 200 });
await call('GET /videos/inexistante → 404', 'GET', '/videos/{slug}', { url: '/videos/video-inexistante', expect: 404 });
await call('GET /film-filters', 'GET', '/film-filters', { expect: 200 });
await call('GET /film-filters?type=fiction', 'GET', '/film-filters', { url: '/film-filters?type=fiction', expect: 200 });
const films = await call('GET /films', 'GET', '/films', { expect: 200 });
await call('GET /films?tri=populaires&type=documentaire', 'GET', '/films', { url: '/films?tri=populaires&type=documentaire&q=a', expect: 200 });
await call('GET /films?type=serie → 422', 'GET', '/films', { url: '/films?type=serie', expect: 422 });
for (const fm of (films.json?.data ?? []).slice(0, 10)) await call(`GET /films/${fm.slug}`, 'GET', '/films/{slug}', { url: `/films/${encodeURIComponent(fm.slug)}`, expect: 200 });
const comics = await call('GET /comics', 'GET', '/comics', { expect: 200 });
await call('GET /comics?rubrique=educatif', 'GET', '/comics', { url: '/comics?rubrique=educatif', lang: 'en', expect: 200 });
for (const c of comics.json?.data ?? []) await call(`GET /comics/${c.slug}`, 'GET', '/comics/{slug}', { url: `/comics/${encodeURIComponent(c.slug)}`, expect: 200 });
await call('GET /comics/inexistante → 404', 'GET', '/comics/{slug}', { url: '/comics/bd-inexistante', expect: 404 });
await call('GET /films/inexistant → 404', 'GET', '/films/{slug}', { url: '/films/film-inexistant', expect: 404 });
// Art & Créations (R4).
await call('GET /artwork-filters', 'GET', '/artwork-filters', { expect: 200 });
await call('GET /artwork-filters (en)', 'GET', '/artwork-filters', { lang: 'en', expect: 200 });
const artworks = await call('GET /artworks', 'GET', '/artworks', { expect: 200 });
await call('GET /artworks?tri=prix_desc&budget=luxury', 'GET', '/artworks', { url: '/artworks?tri=prix_desc&budget=luxury&q=a', expect: 200 });
await call('GET /artworks?budget=zzz → 422', 'GET', '/artworks', { url: '/artworks?budget=zzz', expect: 422 });
for (const a of (artworks.json?.data ?? []).slice(0, 10)) await call(`GET /artworks/${a.slug}`, 'GET', '/artworks/{slug}', { url: `/artworks/${encodeURIComponent(a.slug)}`, expect: 200 });
await call('GET /artworks/inexistante → 404', 'GET', '/artworks/{slug}', { url: '/artworks/oeuvre-inexistante', expect: 404 });
// Achat d'une œuvre (R5) : devis public ; commande et suivi réservés au membre.
for (const a of (artworks.json?.data ?? []).filter((x) => x.status === 'available').slice(0, 3)) {
  await call(`GET /artworks/${a.slug}/quote`, 'GET', '/artworks/{slug}/quote', { url: `/artworks/${encodeURIComponent(a.slug)}/quote?delivery_mode=pickup`, expect: 200 });
}
await call('GET /artworks/{slug}/quote livraison inconnue → 422', 'GET', '/artworks/{slug}/quote', { url: '/artworks/oeuvre-inexistante/quote?delivery_mode=mars', expect: 422 });
await call('POST /artworks/{slug}/orders sans jeton → 401', 'POST', '/artworks/{slug}/orders', { url: '/artworks/oeuvre/orders', body: {}, expect: 401 });
await call('GET /art-orders sans jeton → 401', 'GET', '/art-orders', { expect: 401 });
await call('GET /art-orders/{id} sans jeton → 401', 'GET', '/art-orders/{id}', { url: '/art-orders/1', expect: 401 });
await call('POST /art-orders/{id}/pay sans jeton → 401', 'POST', '/art-orders/{id}/pay', { url: '/art-orders/1/pay', body: {}, expect: 401 });
await call('POST /art-orders/{id}/payment/verify sans jeton → 401', 'POST', '/art-orders/{id}/payment/verify', { url: '/art-orders/1/payment/verify', expect: 401 });
// Offres groupées (R6).
const bundles = await call('GET /bundles', 'GET', '/bundles', { expect: 200 });
await call('GET /bundles?ville=man (en)', 'GET', '/bundles', { url: '/bundles?ville=man', lang: 'en', expect: 200 });
for (const b of bundles.json?.data ?? []) await call(`GET /bundles/${b.slug}`, 'GET', '/bundles/{slug}', { url: `/bundles/${encodeURIComponent(b.slug)}`, expect: 200 });
await call('GET /bundles/inexistante → 404', 'GET', '/bundles/{slug}', { url: '/bundles/offre-inexistante', expect: 404 });
await call('POST /bundles/{slug}/requests sans jeton → 401', 'POST', '/bundles/{slug}/requests', { url: '/bundles/offre/requests', body: {}, expect: 401 });
await call('GET /booking-requests sans jeton → 401', 'GET', '/booking-requests', { expect: 401 });
// Espace prestataire (R7).
for (const [m, p] of [['GET', '/provider/reservations'], ['GET', '/provider/booking-requests']]) await call(`${m} ${p} sans jeton → 401`, m, p, { expect: 401 });
await call('GET /provider/stats sans jeton → 401', 'GET', '/provider/stats', { expect: 401 });
await call('POST /provider/reservations/{id}/status sans jeton → 401', 'POST', '/provider/reservations/{id}/status', { url: '/provider/reservations/1/status', body: {}, expect: 401 });
await call('POST /provider/booking-requests/{id}/respond sans jeton → 401', 'POST', '/provider/booking-requests/{id}/respond', { url: '/provider/booking-requests/1/respond', body: {}, expect: 401 });
// Centre d'information (R10).
const infoPages = await call('GET /information-pages', 'GET', '/information-pages', { expect: 200 });
for (const p of infoPages.json?.data ?? []) await call(`GET /information-pages/${p.slug}`, 'GET', '/information-pages/{slug}', { url: `/information-pages/${encodeURIComponent(p.slug)}`, expect: 200 });
await call('GET /information-pages/inexistante → 404', 'GET', '/information-pages/{slug}', { url: '/information-pages/page-inexistante', expect: 404 });
await call('POST /contact champs manquants → 422', 'POST', '/contact', { body: {}, expect: 422 });
await call('GET /art-certificates mauvais code → 404', 'GET', '/art-certificates/{order}/{code}', { url: '/art-certificates/1/000000000000', expect: 404 });

console.log('\nCompte — accès refusés et validation');
await call('GET /auth/me sans jeton → 401', 'GET', '/auth/me', { expect: 401 });
await call('PUT /auth/me sans jeton → 401', 'PUT', '/auth/me', { body: {}, expect: 401 });
await call('PUT /auth/password sans jeton → 401', 'PUT', '/auth/password', { body: {}, expect: 401 });
await call('GET /auth/me jeton faux → 401', 'GET', '/auth/me', { token: '1|faux', expect: 401 });
await call('POST /auth/logout sans jeton → 401', 'POST', '/auth/logout', { expect: 401 });
await call('POST /auth/token/refresh sans jeton → 401', 'POST', '/auth/token/refresh', { expect: 401 });
await call('POST /auth/email/resend sans jeton → 401', 'POST', '/auth/email/resend', { expect: 401 });
await call('POST /auth/email/verify sans jeton → 401', 'POST', '/auth/email/verify', { body: { code: '123456' }, expect: 401 });
await call('POST /auth/login vide → 422', 'POST', '/auth/login', { body: {}, expect: 422 });
await call('POST /auth/register vide → 422', 'POST', '/auth/register', { body: {}, expect: 422 });
await call('POST /auth/password/forgot vide → 422', 'POST', '/auth/password/forgot', { body: {}, expect: 422 });

if (withAuth) {
  console.log('\nCompte — parcours complet (base jetable)');
  const email = `contrat.${Date.now()}@exemple.ci`;
  const password = 'Akwaba-Contrat-2026!';
  const reg = await call('POST /auth/register → 201', 'POST', '/auth/register', {
    body: { first_name: 'Awa', last_name: 'Koné', email, password, password_confirmation: password, terms: true, device_name: 'Contrôle API' },
    expect: 201,
  });
  const t1 = reg.json?.token;
  await call('POST /auth/register même e-mail → 422', 'POST', '/auth/register', {
    body: { first_name: 'Awa', last_name: 'Koné', email, password, password_confirmation: password, terms: true, device_name: 'Contrôle API' },
    expect: 422,
  });
  await call('GET /auth/me', 'GET', '/auth/me', { token: t1, expect: 200 });
  await call('POST /auth/email/resend', 'POST', '/auth/email/resend', { token: t1, expect: 200 });
  await call('POST /auth/email/verify code mal formé → 422', 'POST', '/auth/email/verify', { token: t1, body: { code: 'abc' }, expect: 422 });
  await call('POST /auth/email/verify code faux → 422', 'POST', '/auth/email/verify', { token: t1, body: { code: '000000' }, expect: 422 });
  await call('POST /auth/login mauvais mot de passe → 422', 'POST', '/auth/login', { body: { email, password: 'faux-faux-faux', device_name: 'Contrôle API 2' }, expect: 422 });
  const login = await call('POST /auth/login', 'POST', '/auth/login', { body: { email, password, device_name: 'Contrôle API 2' }, expect: 200 });
  const t2old = login.json?.token;
  const refreshed = await call('POST /auth/token/refresh', 'POST', '/auth/token/refresh', { token: t2old, expect: 200 });
  const t2 = refreshed.json?.token;
  await call('GET /auth/me ancien jeton après renouvellement → 401', 'GET', '/auth/me', { token: t2old, expect: 401 });
  await call('GET /auth/me nouveau jeton', 'GET', '/auth/me', { token: t2, expect: 200 });
  await call('POST /auth/password/forgot', 'POST', '/auth/password/forgot', { body: { email }, expect: 200 });
  await call('POST /auth/logout (appareil 2)', 'POST', '/auth/logout', { token: t2, expect: 200 });
  await call('GET /auth/me jeton déconnecté → 401', 'GET', '/auth/me', { token: t2, expect: 401 });
  await call('GET /auth/me appareil 1 toujours connecté', 'GET', '/auth/me', { token: t1, expect: 200 });
  await call('PUT /auth/me', 'PUT', '/auth/me', { token: t1, body: { first_name: 'Contrôle', last_name: 'API', email, phone: '0708091011', locale: 'fr' }, expect: 200 });
  await call('PUT /auth/me e-mail invalide → 422', 'PUT', '/auth/me', { token: t1, body: { first_name: 'Contrôle', last_name: 'API', email: 'faux' }, expect: 422 });
  await call('PUT /auth/password mot de passe actuel faux → 422', 'PUT', '/auth/password', { token: t1, body: { current_password: 'faux-faux', new_password: 'Nouveau-2026!', new_password_confirmation: 'Nouveau-2026!' }, expect: 422 });

  console.log('\nPour vous (compte)');
  await call('GET /preferences', 'GET', '/preferences', { token: t1, expect: 200 });
  await call('PUT /preferences', 'PUT', '/preferences', { token: t1, body: { interests: ['culture'], budget: 'moyen', travel_type: 'solo' }, expect: 200 });
  await call('PUT /preferences clé inconnue → 422', 'PUT', '/preferences', { token: t1, body: { interests: ['inconnu'] }, expect: 422 });
  await call('DELETE /preferences (compte)', 'DELETE', '/preferences', { token: t1, expect: 204 });

  console.log('\nAssistant (questions journalisées)');
  const asked = await call('POST /assistant/messages', 'POST', '/assistant/messages', { body: { message: 'Que voir à Grand-Bassam ?' }, expect: 200 });
  await call('POST /assistant/messages (anglais, avec historique)', 'POST', '/assistant/messages', {
    lang: 'en', body: { message: 'And opening hours?', history: [{ role: 'user', text: 'What to see in Grand-Bassam?' }, { role: 'assistant', text: 'Museums [1].' }] }, expect: 200,
  });
  await call('POST /assistant/messages bonjour', 'POST', '/assistant/messages', { body: { message: 'bonjour' }, expect: 200 });
  if (asked.json?.data?.id) await call('POST /assistant/messages/{id}/feedback', 'POST', '/assistant/messages/{id}/feedback', { url: `/assistant/messages/${asked.json.data.id}/feedback`, body: { rating: 1 }, expect: 204 });

  console.log('\nAvis (enregistré, en attente de modération)');
  const rpath = '/sectors/{slug}/establishments/{establishment}/reviews';
  await call('POST avis sans jeton → 401', 'POST', rpath, { url: '/sectors/hotels/establishments/inconnu/reviews', body: {}, expect: 401 });
  // Établissement relié à un prestataire dans la base jetable (scratchpad seed8002_t4.php) ; sinon envoi non contrôlé.
  if (sectors.some((x) => x.slug === 'restaurants' && x.count > 0)) {
    const base = '/sectors/restaurants/establishments/la-table-du-chef/reviews';
    await call('GET mon avis (aucun)', 'GET', `${rpath}/mine`, { url: `${base}/mine`, token: t1, expect: 200 });
    await call('POST avis trop court → 422', 'POST', rpath, { url: base, token: t1, body: { rating: 5, comment: 'Court' }, expect: 422 });
    await call('POST avis → 201', 'POST', rpath, { url: base, token: t1, body: { rating: 5, rating_quality: 5, title: 'Excellent', comment: 'Cuisine savoureuse et service attentionné, je reviendrai.' }, expect: 201 });
    await call('POST avis deux fois → 409', 'POST', rpath, { url: base, token: t1, body: { rating: 4, comment: 'Deuxième avis pour le même établissement.' }, expect: 409 });
    await call('GET mon avis (en attente)', 'GET', `${rpath}/mine`, { url: `${base}/mine`, token: t1, expect: 200 });
  } else {
    console.log('  · aucun établissement relié à un prestataire : envoi non contrôlé');
  }

  console.log('\nNotifications (jeton push)');
  const push = `contrat-${Date.now()}-0123456789abcdefghij`;
  await call('PUT /devices sans compte → 201', 'PUT', '/devices', { body: { token: push, platform: 'android', locale: 'fr' }, expect: 201 });
  await call('PUT /devices connecté → 200', 'PUT', '/devices', { token: t1, body: { token: push, platform: 'android' }, expect: 200 });
  await call('PUT /devices plateforme inconnue → 422', 'PUT', '/devices', { body: { token: push, platform: 'windows' }, expect: 422 });
  await call('POST /devices/unregister', 'POST', '/devices/unregister', { body: { token: push }, expect: 200 });
  await call('GET /notifications sans jeton → 401', 'GET', '/notifications', { expect: 401 });
  await call('GET /notifications', 'GET', '/notifications', { token: t1, expect: 200 });
  await call('POST /notifications/read-all', 'POST', '/notifications/read-all', { token: t1, expect: 200 });
  await call('POST /notifications/{id}/read inconnue → 404', 'POST', '/notifications/{id}/read', { url: '/notifications/00000000-0000-4000-8000-000000000000/read', token: t1, expect: 404 });
  await call('GET /notification-settings', 'GET', '/notification-settings', { token: t1, expect: 200 });
  await call('PUT /notification-settings', 'PUT', '/notification-settings', { token: t1, body: { suggestions: false }, expect: 200 });
  await call('PUT /notification-settings invalide → 422', 'PUT', '/notification-settings', { token: t1, body: { booking: 'oui' }, expect: 422 });

  console.log('\nFavoris');
  const ev = (await call('GET /events (pour un favori)', 'GET', '/events', { url: '/events?per_page=1', expect: 200 })).json?.data?.[0];
  if (ev) {
    await call('POST /favorites', 'POST', '/favorites', { token: t1, body: { type: 'event', id: ev.id }, expect: 201 });
    await call('GET /favorites/ids', 'GET', '/favorites/ids', { token: t1, expect: 200 });
    await call('GET /favorites', 'GET', '/favorites', { token: t1, expect: 200 });
    await call('DELETE /favorites/{type}/{id}', 'DELETE', '/favorites/{type}/{id}', { url: `/favorites/event/${ev.id}`, token: t1, expect: 200 });
  }
  await call('POST /favorites contenu inconnu → 422', 'POST', '/favorites', { token: t1, body: { type: 'event', id: 999999 }, expect: 422 });

  console.log('\nRéservation (compte non confirmé)');
  await call('POST /stays/{slug}/bookings compte non confirmé → 403', 'POST', '/stays/{slug}/bookings', {
    url: '/stays/sofitel-abidjan-hotel-ivoire/bookings', token: t1, expect: 403,
    body: { room: 'Chambre Supérieure', check_in: new Date(Date.now() + 30 * 86400000).toISOString().slice(0, 10), check_out: new Date(Date.now() + 32 * 86400000).toISOString().slice(0, 10), rooms: 1, guests: 2, full_name: 'Contrôle API', email: 'controle@exemple.ci' },
  });
  await call('GET /bookings (compte)', 'GET', '/bookings', { url: '/bookings', token: t1, expect: 200 });
  await call('POST /bookings/{id}/cancel d\'un autre → 404', 'POST', '/bookings/{id}/cancel', { url: '/bookings/999999/cancel', token: t1, expect: 404 });
  await call('GET /bookings/{id} d\'un autre → 404', 'GET', '/bookings/{id}', { url: '/bookings/999999', token: t1, expect: 404 });
  await call('GET /art-orders (compte)', 'GET', '/art-orders', { token: t1, expect: 200 });
  await call('GET /provider/stats compte visiteur → 403', 'GET', '/provider/stats', { token: t1, expect: 403 });
  await call('GET /provider/reservations compte visiteur → 403', 'GET', '/provider/reservations', { token: t1, expect: 403 });
  await call('GET /provider/booking-requests compte visiteur → 403', 'GET', '/provider/booking-requests', { token: t1, expect: 403 });
  await call('GET /booking-requests (compte)', 'GET', '/booking-requests', { token: t1, expect: 200 });
  await call('GET /booking-requests/{id} d\'un autre → 404', 'GET', '/booking-requests/{id}', { url: '/booking-requests/999999', token: t1, expect: 404 });
  await call('POST /booking-requests/{id}/cancel d\'un autre → 404', 'POST', '/booking-requests/{id}/cancel', { url: '/booking-requests/999999/cancel', token: t1, expect: 404 });
  await call('POST /booking-requests/{id}/payment/verify d\'un autre → 404', 'POST', '/booking-requests/{id}/payment/verify', { url: '/booking-requests/999999/payment/verify', token: t1, expect: 404 });
  for (const b of (bundles.json?.data ?? []).slice(0, 1)) {
    const made = await call('POST /bundles/{slug}/requests', 'POST', '/bundles/{slug}/requests', {
      url: `/bundles/${encodeURIComponent(b.slug)}/requests`, token: t1, expect: 201,
      body: { booking_date: new Date(Date.now() + 30 * 86400000).toISOString().slice(0, 10), party_size: b.min_people, full_name: 'Contrôle API', email: 'controle@exemple.ci' },
    });
    if (made.json?.data?.id) {
      await call('GET /booking-requests/{id}', 'GET', '/booking-requests/{id}', { url: `/booking-requests/${made.json.data.id}`, token: t1, expect: 200 });
      await call('POST /booking-requests/{id}/payment/verify', 'POST', '/booking-requests/{id}/payment/verify', { url: `/booking-requests/${made.json.data.id}/payment/verify`, token: t1, expect: 200 });
      await call('POST /booking-requests/{id}/cancel', 'POST', '/booking-requests/{id}/cancel', { url: `/booking-requests/${made.json.data.id}/cancel`, token: t1, expect: 200 });
    }
  }
  await call('GET /art-orders/{id} d\'un autre → 404', 'GET', '/art-orders/{id}', { url: '/art-orders/999999', token: t1, expect: 404 });
  await call('POST /art-orders/{id}/payment/verify d\'un autre → 404', 'POST', '/art-orders/{id}/payment/verify', { url: '/art-orders/999999/payment/verify', token: t1, expect: 404 });
  const buyable = (artworks.json?.data ?? []).find((x) => x.status === 'available');
  if (buyable) {
    await call('POST /artworks/{slug}/orders champs manquants → 422', 'POST', '/artworks/{slug}/orders', { url: `/artworks/${encodeURIComponent(buyable.slug)}/orders`, token: t1, body: {}, expect: 422 });
  }

  console.log('\nMon séjour (calcul enregistré)');
  const city = (await call('GET /trips/options (ville pour le calcul)', 'GET', '/trips/options', { expect: 200 })).json?.data?.cities?.[0];
  if (!city) {
    console.log('  · aucune ville dans cette base : calcul non contrôlé');
  } else {
    const trip = { city_ids: [city.id], days: 2, budget_xof: 300000, travelers: 2, interests: ['culture'], pace: 'modere' };
    const made = await call('POST /trips (visiteur) → 201', 'POST', '/trips', { body: trip, expect: 201 });
    if (made.json?.data?.uuid) await call('GET /trips/{uuid}', 'GET', '/trips/{uuid}', { url: `/trips/${made.json.data.uuid}`, expect: 200 });
    await call('POST /trips (compte) → 201', 'POST', '/trips', { token: t1, body: trip, lang: 'en', expect: 201 });
    const guestUuid = made.json?.data?.uuid;
    if (guestUuid) {
      await call('POST /trips/{uuid}/save (séjour visiteur)', 'POST', '/trips/{uuid}/save', { url: `/trips/${guestUuid}/save`, token: t1, expect: 200 });
      await call('GET /trips (compte)', 'GET', '/trips', { token: t1, expect: 200 });
      await call('DELETE /trips/{uuid}/save', 'DELETE', '/trips/{uuid}/save', { url: `/trips/${guestUuid}/save`, token: t1, expect: 204 });
      await call('DELETE /trips/{uuid}/save déjà retiré → 404', 'DELETE', '/trips/{uuid}/save', { url: `/trips/${guestUuid}/save`, token: t1, expect: 404 });
    }
  }
}

// ── Routes Laravel ↔ documentation ──────────────────────────────────────────
console.log('\nRoutes Laravel ↔ documentation');
const documented = new Set(Object.entries(spec.paths).flatMap(([p, ops]) => Object.keys(ops).map((m) => `${m.toUpperCase()} ${p}`)));
try {
  const routes = JSON.parse(execFileSync('php', ['artisan', 'route:list', '--path=api/v1', '--json'], { cwd: laravelRoot, encoding: 'utf8' }));
  const actual = new Set(routes.map((r) => `${r.method.split('|')[0]} ${r.uri.replace(/^api\/v1/, '')}`));
  const missing = [...actual].filter((r) => !documented.has(r));
  const stale = [...documented].filter((r) => !actual.has(r));
  for (const r of missing) console.log(`  ✘ route non documentée : ${r}`), failures++;
  for (const r of stale) console.log(`  ✘ documentée mais absente de Laravel : ${r}`), failures++;
  if (!missing.length && !stale.length) console.log(`  ✔ ${actual.size} routes, toutes documentées`), passes++;
} catch (e) {
  console.log(`  ✘ lecture des routes impossible : ${e.message.split('\n')[0]}`);
  failures++;
}

// ── Couverture ──────────────────────────────────────────────────────────────
const notExercised = Object.entries(spec.paths).flatMap(([p, ops]) =>
  Object.entries(ops).flatMap(([m, op]) => Object.keys(op.responses).map((s) => `${m.toUpperCase()} ${p} ${s}`)),
).filter((k) => !exercised.has(k));
console.log(`\nRéponses documentées non provoquées par ce contrôle (${notExercised.length}) :`);
for (const k of notExercised) console.log(`  · ${k}`);

console.log(`\n${failures ? '✘' : '✔'} ${passes} vérifications réussies, ${failures} en échec\n`);
process.exit(failures ? 1 : 0);
