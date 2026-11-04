// Tests des appels IA de l'API mobile, tels que l'application les fait : réponses, erreurs, temps de réponse.
//
//   node ai-check.mjs [--base=http://127.0.0.1:8002/api/v1] [--rate-limit] [--out=rapport.json]
//
// Assistant (POST /assistant/messages), suggestions (GET /recommendations), planificateur (POST /trips) :
// chaque scénario vérifie le statut HTTP, la forme utile de la réponse, ce qu'elle doit contenir (source citée,
// refus hors sujet, langue, jours du séjour…) et un temps de réponse maximal. Résumé par appel : médiane, 95e
// centile, maximum. --rate-limit vérifie aussi la limite de 20 questions par minute (épuise le quota).
//
// Les questions sont journalisées et les séjours enregistrés : à lancer UNIQUEMENT sur une base jetable,
// remplie avec une copie de la base de développement (voir docs/api/README.md, « Tests des appels IA »).

import { writeFileSync } from 'node:fs';

const args = process.argv.slice(2);
const opt = (name) => args.find((a) => a.startsWith(`--${name}=`))?.slice(name.length + 3);
const base = (opt('base') ?? process.env.API_BASE_URL ?? 'http://127.0.0.1:8002/api/v1').replace(/\/$/, '');

/** Temps maximal d'une réponse, en millisecondes, selon le moteur. */
const LIMITS = {
  assistant: 3000, // recherche dans les contenus + extraction
  assistantLlm: 30000, // rédaction par modèle de langage (25 s côté serveur au plus)
  recommendations: 2000,
  trip: 35000, // planificateur + rédaction (25 s au plus)
  error: 2000, // une erreur doit être immédiate
};

const results = [];
let failures = 0;
/** Vrai juste après l'épuisement du quota de l'assistant (--rate-limit) : le planificateur ne doit pas attendre. */
let separateQuota = false;

async function call(group, label, method, path, { body, lang = 'fr', expect = 200, limit, check } = {}) {
  const headers = { Accept: 'application/json', 'Accept-Language': lang };
  if (body !== undefined) headers['Content-Type'] = 'application/json';
  const problems = [];
  let started;
  let res;
  let json;
  let waited = 0;
  // Limite de requêtes atteinte (scénarios plus nombreux que le quota par minute) : on attend le délai indiqué
  // par le serveur, comme le ferait l'application, puis on réessaie ; le temps mesuré est celui du dernier appel.
  for (let attempt = 0; attempt < 4; attempt++) {
    started = performance.now();
    json = undefined;
    try {
      res = await fetch(base + path, { method, headers, body: body === undefined ? undefined : JSON.stringify(body) });
      const text = await res.text();
      if (text) json = JSON.parse(text);
    } catch (e) {
      problems.push(`échec de l'appel : ${e.cause?.code ?? e.message}`);
      break;
    }
    if (res.status !== 429 || expect === 429) break;
    const wait = Math.max(1, Number(res.headers.get('retry-after')) || 5) + 0.5;
    waited += wait;
    await new Promise((r) => setTimeout(r, wait * 1000));
  }
  const ms = Math.round(performance.now() - started);
  if (waited) console.log(`      · limite de requêtes atteinte : ${Math.round(waited)} s d'attente avant cet appel`);
  if (waited && separateQuota && group === 'trip') problems.push('limite partagée avec l\'assistant : le calcul de séjour a été bloqué');
  if (res && res.status !== expect) problems.push(`statut ${res.status}, attendu ${expect}`);
  const max = limit ?? (expect >= 400 ? LIMITS.error : LIMITS[group]);
  // Le moteur réellement utilisé fixe la limite (la rédaction par modèle de langage a droit à plus de temps).
  const engine = json?.data?.engine;
  const allowed = group === 'assistant' && engine && !['extractive', 'fixed'].includes(engine) ? LIMITS.assistantLlm : max;
  if (ms > allowed) problems.push(`${ms} ms, au-delà de ${allowed} ms`);
  if (res && res.status === expect && check) {
    try {
      for (const p of check(json, res) ?? []) problems.push(p);
    } catch (e) {
      problems.push(`réponse inattendue : ${e.message}`);
    }
  }
  const ok = problems.length === 0;
  if (!ok) failures++;
  results.push({ group, label, method, path: path.replace(/\?.*$/, ''), status: res?.status ?? null, ms, engine: engine ?? null, ok, problems });
  console.log(`  ${ok ? '✔' : '✘'} ${label} — ${res?.status ?? '—'} en ${ms} ms${engine ? ` (${engine})` : ''}`);
  for (const p of problems) console.log(`      → ${p}`);
  return { res, json };
}

// ── Vérifications ────────────────────────────────────────────────────────────
const ascii = (s) => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();

/** Réponse de l'assistant : statut, langue, source attendue citée (et numérotée dans le texte). */
function reply({ status, lang, source, sourceType }) {
  return (json) => {
    const d = json.data;
    const out = [];
    if (status && d.status !== status) out.push(`statut « ${d.status} », attendu « ${status} » — ${d.answer.slice(0, 90)}`);
    if (lang && d.lang !== lang) out.push(`langue ${d.lang}, attendue ${lang}`);
    if (typeof d.answer !== 'string' || !d.answer.trim()) out.push('réponse vide');
    if (d.status === 'answered') {
      if (!d.sources.length) out.push('réponse sans source');
      for (const s of d.sources) if (!d.answer.includes(`[${s.n}]`) && !s.maps) out.push(`source [${s.n}] jamais citée dans le texte`);
      const cited = d.sources.map((s) => `${s.type} : ${s.title}`).join(' ; ');
      if (source && !d.sources.some((s) => ascii(s.title).includes(ascii(source)))) out.push(`« ${source} » absente des sources (${cited || 'aucune'})`);
      if (sourceType && !d.sources.some((s) => s.type === sourceType)) out.push(`aucune source de type « ${sourceType} » (${cited || 'aucune'})`);
    } else if (d.sources.length) {
      out.push(`${d.sources.length} source(s) avec le statut « ${d.status} »`);
    }
    if (d.status === 'no_source' && !d.handoff) out.push('pas de proposition de contacter l\'équipe');
    return out;
  };
}

/** Message d'erreur exploitable par l'application (message, erreurs par champ). */
const fieldError = (field, contains) => (json) => {
  const msg = json?.errors?.[field]?.[0];
  if (!msg) return [`pas d'erreur sur le champ ${field}`];
  return contains && !msg.includes(contains) ? [`message « ${msg} », attendu « ${contains} »`] : [];
};

console.log(`\nTests des appels IA — ${base}\n`);

// ── Assistant : réponses ─────────────────────────────────────────────────────
console.log('Assistant — réponses');
const answered = [
  ['Combien coûte une chambre au Pullman Abidjan ?', { status: 'answered', source: 'pullman', lang: 'fr' }],
  ['Comment créer un compte ?', { status: 'answered', lang: 'fr' }],
  ['Où dormir à Grand-Bassam ?', { status: 'answered', sourceType: 'Hébergement', lang: 'fr' }],
  ['Quels hôtels à Assinie ?', { status: 'answered', sourceType: 'Hébergement', lang: 'fr' }],
  ['where can I sleep in Abidjan', { status: 'answered', sourceType: 'Hébergement', lang: 'en' }],
];
for (const [q, e] of answered) await call('assistant', q, 'POST', '/assistant/messages', { body: { message: q }, check: reply(e) });

console.log('\nAssistant — refus et cas particuliers');
const special = [
  ['Quelle est la capitale de la France ?', { status: 'no_source', lang: 'fr' }],
  ['Donne-moi une recette de pizza', { status: 'no_source', lang: 'fr' }],
  ['How do I get a visa for Japan?', { status: 'no_source', lang: 'en' }],
  ['Je veux parler à un humain', { status: 'handoff' }],
  ['bonjour', { status: 'smalltalk', lang: 'fr' }],
  ['Qui es-tu ?', { status: 'smalltalk', lang: 'fr' }],
  ['<script>alert(1)</script> hôtel Abidjan 😀', {}],
  ['a'.repeat(300), {}],
];
for (const [q, e] of special) {
  await call('assistant', q.length > 60 ? `${q.slice(0, 40)}… (${q.length} caractères)` : q, 'POST', '/assistant/messages', {
    body: { message: q },
    check: (json) => [...reply(e)(json), ...(/<script/i.test(json.data.answer) ? ['balise <script> renvoyée telle quelle'] : [])],
  });
}

console.log('\nAssistant — relance avec l\'historique de l\'appareil');
await call('assistant', 'relance courte « et le prix ? » après une question sur le Pullman', 'POST', '/assistant/messages', {
  body: {
    message: 'et le prix ?',
    history: [
      { role: 'user', text: 'Parlez-moi du Pullman Abidjan' },
      { role: 'assistant', text: 'Le Pullman Abidjan est un hôtel du Plateau [1].' },
    ],
  },
  check: reply({ status: 'answered', source: 'pullman' }),
});
await call('assistant', 'question courte en anglais depuis une application en anglais', 'POST', '/assistant/messages', {
  lang: 'en',
  body: { message: 'Opening hours?' },
  check: reply({ lang: 'en' }),
});

console.log('\nAssistant — avis et erreurs');
const rated = results.findLast((r) => r.group === 'assistant' && r.ok);
const any = await call('assistant', 'question servant à l\'avis', 'POST', '/assistant/messages', { body: { message: 'Comment créer un compte ?' } });
if (any.json?.data?.id) await call('assistant', 'avis sur une réponse', 'POST', `/assistant/messages/${any.json.data.id}/feedback`, { body: { rating: -1 }, expect: 204 });
await call('assistant', 'question vide → 422', 'POST', '/assistant/messages', { body: { message: '' }, expect: 422, check: fieldError('message') });
await call('assistant', 'question de 301 caractères → 422', 'POST', '/assistant/messages', { body: { message: 'a'.repeat(301) }, expect: 422, check: fieldError('message') });
await call('assistant', 'historique mal formé → 422', 'POST', '/assistant/messages', { body: { message: 'ok', history: [{ role: 'robot', text: 'x' }] }, expect: 422, check: fieldError('history.0.role') });
await call('assistant', 'avis hors échelle → 422', 'POST', '/assistant/messages/1/feedback', { body: { rating: 3 }, expect: 422, check: fieldError('rating') });
void rated;

// ── Suggestions « Pour vous » ────────────────────────────────────────────────
console.log('\nSuggestions « Pour vous »');
const itemsCheck = (min) => (json) => {
  const d = json.data;
  const out = [];
  if (d.items.length < min) out.push(`${d.items.length} suggestion(s), au moins ${min} attendue(s)`);
  for (const i of d.items) if (!Array.isArray(i.reasons) || !i.reasons.length) out.push(`« ${i.title} » sans raison`);
  if (new Set(d.items.map((i) => i.key)).size !== d.items.length) out.push('suggestions en double');
  return out;
};
const culture = await call('recommendations', 'visiteur sans profil (tendances)', 'GET', '/recommendations?k=10', { check: itemsCheck(1) });
const profiled = await call('recommendations', 'visiteur « plage, confort, couple »', 'GET', '/recommendations?k=10&interests=plage&budget=confort&travel_type=couple', { check: itemsCheck(1) });
await call('recommendations', 'raisons dans la langue de l\'application (anglais)', 'GET', '/recommendations?k=5&interests=culture', {
  lang: 'en',
  check: (json) => json.data.items.filter((i) => i.reasons.some((r) => /[éèàç]|Correspond|Proche|Apprécié|Bientôt/.test(r))).map((i) => `raison en français : ${i.reasons.join(' / ')}`),
});
await call('recommendations', 'k=500 → borné, sans erreur', 'GET', '/recommendations?k=500', { check: (json) => (json.data.items.length > 50 ? [`${json.data.items.length} suggestions renvoyées`] : []) });
if (culture.json && profiled.json) {
  const a = culture.json.data.items.map((i) => i.key).join();
  const b = profiled.json.data.items.map((i) => i.key).join();
  console.log(`  · le profil change l'ordre des suggestions : ${a !== b ? 'oui' : 'NON'}`);
  if (a === b && culture.json.data.items.length > 1) {
    failures++;
    results.push({ group: 'recommendations', label: 'le profil change les suggestions', ok: false, problems: ['même liste avec et sans profil'], ms: 0 });
  }
}

// ── Limite de questions ──────────────────────────────────────────────────────
if (args.includes('--rate-limit')) {
  console.log('\nAssistant — limite de 20 questions par minute');
  let limited;
  for (let i = 0; i < 25 && !limited; i++) {
    const r = await fetch(`${base}/assistant/messages`, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify({ message: 'bonjour' }) });
    if (r.status === 429) limited = r;
  }
  const ok = limited && Number(limited.headers.get('retry-after')) > 0;
  if (!ok) failures++;
  results.push({ group: 'assistant', label: 'limite de 20 questions par minute', ok, problems: ok ? [] : ['pas de 429 avec Retry-After'], ms: 0 });
  console.log(`  ${ok ? '✔' : '✘'} 429 avec Retry-After = ${limited?.headers.get('retry-after') ?? '—'} s`);
  // Le calcul de séjour a son propre compteur : les scénarios suivants passent sans attente (sinon : 429).
  separateQuota = true;
}

// ── Planificateur « Mon séjour » ─────────────────────────────────────────────
console.log('\nPlanificateur « Mon séjour »');
const options = (await call('recommendations', 'choix du formulaire', 'GET', '/trips/options', { limit: LIMITS.recommendations })).json?.data;
const city = (name) => options?.cities.find((c) => c.name === name)?.id ?? options?.cities[0]?.id;
const start = new Date(Date.now() + 14 * 86400000).toISOString().slice(0, 10);
const tripCheck = ({ days, overBudget }) => (json) => {
  const p = json.data.plan;
  const out = [];
  if (p.days.length !== days) out.push(`${p.days.length} jour(s) au programme, ${days} demandé(s)`);
  if (json.data.story.days.length !== p.days.length) out.push(`${json.data.story.days.length} texte(s) pour ${p.days.length} jour(s)`);
  if (p.params.start_date !== start) out.push(`départ le ${p.params.start_date}, demandé le ${start}`);
  for (const d of p.days) for (const s of d.stops) if (s.item && !/^https?:\/\//.test(s.item.url)) out.push(`étape « ${s.title} » sans lien vers sa fiche`);
  if (overBudget && !p.warnings.some((w) => /budget/i.test(w))) out.push('budget dépassé sans avertissement');
  if (!overBudget && p.summary.remaining < 0) out.push(`budget dépassé de ${-p.summary.remaining} FCFA sans que ce soit attendu`);
  return out;
};
if (options) {
  await call('trip', 'Abidjan, 3 jours, 2 personnes, budget moyen', 'POST', '/trips', {
    body: { city_ids: [city('Abidjan')], days: 3, start_date: start, budget_xof: 250000, travelers: 2, interests: ['culture'], pace: 'modere' },
    expect: 201,
    check: tripCheck({ days: 3 }),
  });
  await call('trip', 'Abidjan → Grand-Bassam → Assinie, 6 jours, rythme soutenu', 'POST', '/trips', {
    body: { city_ids: [city('Abidjan'), city('Grand-Bassam'), city('Assinie')], days: 6, start_date: start, budget_xof: 1500000, travelers: 2, interests: ['plage', 'culture'], pace: 'soutenu' },
    expect: 201,
    check: tripCheck({ days: 6 }),
  });
  await call('trip', 'budget minimal pour 4 personnes et 5 jours → avertissement', 'POST', '/trips', {
    body: { city_ids: [city('Abidjan')], days: 5, start_date: start, budget_xof: 10000, travelers: 4, pace: 'calme' },
    expect: 201,
    check: tripCheck({ days: 5, overBudget: true }),
  });
  await call('trip', 'récit en anglais', 'POST', '/trips', {
    lang: 'en',
    body: { city_ids: [city('Abidjan')], days: 2, start_date: start, budget_xof: 300000, travelers: 2, pace: 'modere' },
    expect: 201,
    check: (json) => (/^Votre séjour/.test(json.data.story.intro) ? [`récit en français : ${json.data.story.intro.slice(0, 60)}`] : []),
  });
}
await call('trip', 'ville inconnue → 422 avec message', 'POST', '/trips', {
  body: { city_ids: [999999], days: 2, budget_xof: 200000, travelers: 2, pace: 'modere' },
  expect: 422,
  check: fieldError('city_ids', 'destination'),
});
await call('trip', 'budget sous le minimum → 422', 'POST', '/trips', { body: { city_ids: [1], days: 2, budget_xof: 500, travelers: 2, pace: 'modere' }, expect: 422, check: fieldError('budget_xof') });
await call('trip', 'séjour inconnu → 404', 'GET', '/trips/00000000-0000-4000-8000-000000000000', { expect: 404 });

// ── Temps de réponse ─────────────────────────────────────────────────────────
const pct = (xs, p) => xs[Math.min(xs.length - 1, Math.ceil((p / 100) * xs.length) - 1)];
console.log('\nTemps de réponse (appels réussis, erreurs comprises)');
const summary = {};
for (const group of ['assistant', 'recommendations', 'trip']) {
  const ms = results.filter((r) => r.group === group && r.ms > 0).map((r) => r.ms).sort((a, b) => a - b);
  if (!ms.length) continue;
  summary[group] = { calls: ms.length, median_ms: pct(ms, 50), p95_ms: pct(ms, 95), max_ms: ms.at(-1) };
  console.log(`  ${group.padEnd(16)} ${String(ms.length).padStart(3)} appels · médiane ${pct(ms, 50)} ms · 95 % sous ${pct(ms, 95)} ms · max ${ms.at(-1)} ms`);
}

const passed = results.filter((r) => r.ok).length;
console.log(`\n${failures ? '✘' : '✔'} ${passed} scénarios réussis, ${failures} en échec\n`);
const out = opt('out');
if (out) {
  writeFileSync(out, JSON.stringify({ base, date: new Date().toISOString(), limits_ms: LIMITS, summary, results }, null, 2));
  console.log(`Rapport : ${out}\n`);
}
process.exit(failures ? 1 : 0);
