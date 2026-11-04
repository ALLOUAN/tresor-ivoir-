# API de l'application mobile — v1

Adresse de base : `https://<domaine>/api/v1` (en local : `https://tresorsivoire.test/api/v1` ;
depuis l'émulateur Android : `http://10.0.2.2/api/v1`).

> **Référence complète : [`openapi.yaml`](openapi.yaml)** (OpenAPI 3.1) — chaque point d'accès, paramètre,
> champ de réponse et code d'erreur. Ce fichier-ci en est le résumé. Les deux se mettent à jour ensemble.

## Documentation OpenAPI

Outils dans [`contract/`](contract/) (Node 20+, une fois : `cd docs/api/contract && npm install`).

| Commande (dans `docs/api/contract/`) | Rôle |
|---|---|
| `npm run lint` | Vérifie que `openapi.yaml` est une description OpenAPI valide (Redocly) |
| `npm run docs` | Génère `openapi.html`, la documentation lisible (non versionnée) ; l'ouvrir via un serveur local, ex. `php -S 127.0.0.1:8003` dans `docs/api/` |
| `npm run check` | **Contrôle de conformité** sur l'API réelle (`http://127.0.0.1:8001/api/v1` par défaut, `--base=…` pour une autre adresse) |
| `npm run check:auth` | Idem + parcours de compte complet (inscription, connexion, code, déconnexion) — **base jetable uniquement** |

Le contrôle de conformité échoue si :
- un statut ou un corps de réponse ne correspond pas au schéma documenté ;
- l'API renvoie un champ **non documenté** ;
- une route Laravel `/api/v1` n'est pas documentée, ou une route documentée n'existe plus (`php artisan route:list`).

Il liste aussi les réponses documentées qu'il ne provoque pas (429, 503…), couvertes par les tests PHPUnit.

### Lancer `check:auth` sur une base jetable

Le parcours de compte crée un utilisateur : jamais sur la base de développement. Avec la base de test
(`tresors_ivoire_testing`, déjà vidée par `RefreshDatabase` à chaque `php artisan test`), dans Git Bash :

```bash
export APP_ENV=testing DB_DATABASE=tresors_ivoire_testing CACHE_STORE=array MAIL_MAILER=array SESSION_DRIVER=array QUEUE_CONNECTION=sync
php artisan migrate:fresh --force
cd public && APP_URL=http://127.0.0.1:8002 php -S 127.0.0.1:8002 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
# autre terminal :
cd docs/api/contract && node check.mjs --base=http://127.0.0.1:8002/api/v1 --auth
```

(`php artisan serve` ne transmet pas les variables `DB_*` au serveur : d'où `php -S`.)

## Règles communes

| Sujet | Règle |
|---|---|
| Format | Toujours du JSON. Envoyer `Accept: application/json` (l'API le force de toute façon). |
| Langue | En-tête `Accept-Language: fr` ou `en` (français par défaut). La réponse renvoie `Content-Language`. |
| Connexion | Jeton Sanctum : en-tête `Authorization: Bearer <token>`. Un jeton par appareil, valable `MOBILE_TOKEN_TTL_DAYS` jours (90 par défaut). |
| Listes | Paginées : `data`, `links`, `meta` (`current_page`, `last_page`, `per_page`, `total`). Paramètres `page`, `per_page` (max 50). |
| Fiches | `{ "data": { … } }`. |
| Dates | ISO 8601 (`2026-11-02T20:00:00+00:00`, heure d'Abidjan = UTC). |
| Prix | Nombre en francs CFA, `currency: "XOF"`. |
| Images | URL absolues. |
| Limites | 120 requêtes/min par compte (ou adresse IP) ; 10/min pour connexion, inscription, codes. |

## Erreurs

Toujours `{ "message": "…" }`, message traduit, affichable tel quel.

| Code | Cas |
|---|---|
| 401 | Jeton absent, invalide ou expiré → renvoyer vers l'écran de connexion |
| 403 | Compte désactivé, compte administrateur, accès refusé |
| 404 | Fiche introuvable ou non publiée |
| 422 | Données invalides : `errors` = `{ "champ": ["message"] }` |
| 429 | Trop de requêtes (en-tête `Retry-After`) |
| 503 | Service indisponible (ex. envoi d'e-mail en panne) |

## Points d'accès

### Démarrage
| Méthode | Adresse | Description |
|---|---|---|
| GET | `/meta` | Version minimale de l'application (mise à jour obligatoire en dessous), maintenance, contacts, réseaux sociaux, pages légales |

### Compte (`/auth`)
| Méthode | Adresse | Connexion | Corps / description |
|---|---|---|---|
| POST | `/auth/login` | — | `email`, `password`, `device_name` → `token`, `token_type`, `expires_at`, `user` |
| POST | `/auth/register` | — | `first_name`, `last_name`, `email`, `phone?`, `password`, `password_confirmation`, `terms`, `newsletter_opt_in?`, `device_name` → 201 + jeton ; code envoyé par e-mail |
| POST | `/auth/password/forgot` | — | `email` → lien de réinitialisation (page du site) |
| GET | `/auth/me` | oui | Profil |
| POST | `/auth/logout` | oui | Supprime le jeton de cet appareil |
| POST | `/auth/token/refresh` | oui | Nouveau jeton à durée pleine pour cet appareil ; l'ancien est révoqué (à appeler avant `expires_at`) |
| POST | `/auth/email/resend` | oui | Renvoie le code à 6 chiffres |
| POST | `/auth/email/verify` | oui | `code` → `user` avec `email_verified: true` |

Inscription : comptes voyageurs uniquement ; les prestataires s'inscrivent sur le site (abonnement).
Les administrateurs ne se connectent pas à l'application (double authentification sur le site).

### Accueil (jeton facultatif)
| Méthode | Adresse | Description |
|---|---|---|
| GET | `/home` | En un appel : `featured` (« À la une » : positions 1 à 5 de la rédaction, complétées par les derniers articles), `for_you` (8 suggestions du moteur de recommandation, avec leurs raisons), `upcoming_events` (6) |
| GET | `/recommendations` | Sélection « Pour vous » : `k` = 1 à 24 (8 par défaut) ; personnalisée si connecté, démarrage à froid sinon |

Jeton facultatif : un jeton valide personnalise la sélection, un jeton invalide est ignoré (jamais de 401).
Un même lieu présent deux fois au catalogue (prestataire + hébergement) n'apparaît qu'une fois.

### Événements
| Méthode | Adresse | Description |
|---|---|---|
| GET | `/events` | Liste : `periode` = `upcoming` (défaut : à venir **et en cours**) \| `past` \| `all`, `categorie` (slug), `ville`, `q` |
| GET | `/events/{slug}` | Fiche : description HTML, lieu et coordonnées GPS, organisateur, programme, photos, vidéos, `web_url` (partage) |
| GET | `/event-categories` | Catégories avec `events_count` (à venir ou en cours) |

### Pour vous
| Méthode | Adresse | Description |
|---|---|---|
| GET | `/preferences/options` | Choix du questionnaire (3 questions du site) : `interests`, `budgets`, `travel_types` — clés de la taxonomie du moteur, libellés traduits |
| GET / PUT | `/preferences` | Jeton obligatoire : préférences du compte, partagées avec la page /pour-vous du site (`ai_profiles`) |
| DELETE | `/preferences` | Efface les données de personnalisation : compte (préférences + consultations) ou installation (consultations) |
| POST | `/interactions` | `item_key` « type:id » : consultation d'une fiche, comptée une fois par demi-heure, ignorée avec `DNT: 1` |

Visiteur non connecté : ses réponses restent sur son téléphone et accompagnent `/home` et `/recommendations`
(`?interests=culture,nature&budget=eco&travel_type=couple`) ; ses consultations sont rattachées à l'en-tête
`X-Device-Id` (identifiant aléatoire de l'installation, conservé seulement sous forme d'empreinte HMAC).
Le site et l'application enregistrent une consultation de la même façon (`App\Services\Ai\ViewTracker`).

### Annuaire
| Méthode | Adresse | Description |
|---|---|---|
| GET | `/sectors` | Les 7 secteurs (catégories racine actives, dans l'ordre du site) : nom traduit, `icon`, nombre d'établissements actifs |
| GET | `/sectors/{slug}/establishments` | Établissements du secteur, paginés (`page`, `per_page` 1 à 50), dans l'ordre des pages de liste du site ; `art-creations` : les artistes. Filtres combinables : `city` (id), `price` (`low`, `mid`, `high`, `luxury`, hébergements seulement), `rating` (3, 4, 4.5 : note minimale), `verified` |
| GET | `/sectors/{slug}/filters` | Choix utiles des filtres : villes du secteur, tranches de budget, seuils de note, vérifiés — avec le nombre d'établissements de chacun |

Mêmes données que les cartes des pages de liste (`App\Support\HomeSectorShowcase` : requête et carte partagées avec
l'accueil et « Tous nos établissements ») ; `web_url` : fiche de l'établissement, `path` : navigation interne.

### Assistant
| Méthode | Adresse | Description |
|---|---|---|
| POST | `/assistant/messages` | `message` (300 caractères), `history` (derniers échanges, gardés par l'appareil), `lat`/`lng` facultatifs → réponse sourcée (`sources` numérotées), `status`, `handoff`, `suggestions` ; 20 par minute |
| POST | `/assistant/messages/{id}/feedback` | `rating` 1 ou -1 (204) ; 30 par minute |

Même service que le widget du site (`App\Services\Ai\ChatAssistant`, règles partagées dans `ChatAssistantController`).
Le serveur ne conserve aucune conversation : seule la question, anonymisée (e-mails et numéros masqués), est journalisée
pour mesurer les questions sans réponse. Le contrôle de conformité ne pose une vraie question qu'avec `--auth`.

### Tests des appels IA

`node docs/api/contract/ai-check.mjs [--base=…] [--rate-limit] [--out=rapport.json]` appelle l'assistant, les
suggestions et le planificateur comme l'application : réponses (source citée, refus hors sujet, langue, jours du
séjour, avertissement de budget), erreurs (422, 404, 429 avec `Retry-After`) et temps de réponse (médiane, 95e
centile, maximum ; limites : 3 s pour l'assistant, 30 s s'il rédige avec un modèle de langage, 2 s pour les
suggestions, 35 s pour un séjour). Il attend le délai `Retry-After` quand une limite de requêtes est atteinte.

Il écrit (questions journalisées, séjours enregistrés) : à lancer sur la base jetable, remplie avec une copie de la
base de développement (lecture seule de celle-ci) :

```bash
B=/c/laragon/bin/mysql/mysql-8.0.30-winx64/bin
$B/mysqldump -uroot --single-transaction --no-tablespaces --column-statistics=0 tresors_ivoire > dev.sql
$B/mysql -uroot -e "DROP DATABASE IF EXISTS tresors_ivoire_testing; CREATE DATABASE tresors_ivoire_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
$B/mysql -uroot tresors_ivoire_testing < dev.sql && rm dev.sql
```

(`php artisan test` vide ensuite cette base : refaire la copie avant un nouveau contrôle.) La qualité des moteurs
eux-mêmes se mesure hors ligne avec `php artisan ai:evaluate` (mémoire).

### Autour de moi
| Méthode | Adresse | Description |
|---|---|---|
| GET | `/nearby` | `lat`, `lng` (obligatoires), `radius` 0,5 à 50 km (5 par défaut), `category` = `all` \| `eat` \| `sleep` \| `visit` \| `leisure` \| `move`, `open_now` ; ouverts d'abord puis les plus proches (60 au plus), avec temps à pied / en voiture, `open_status`, `open_until`, `path` et `directions_url` |
| GET | `/cities` | Villes ayant des coordonnées (choix d'un point de départ quand la position n'est pas partagée) |

Même calcul que la page /autour-de-moi du site (`App\Services\Maps\NearbyFinder`) : seuls les lieux à position
exacte sont proposés (jamais de distance calculée depuis le centre-ville), sans appel à un service payant.

### Mon séjour
| Méthode | Adresse | Description |
|---|---|---|
| GET | `/trips/options` | Choix du formulaire en 5 étapes : villes, limites (`max_cities`, `max_days`, `max_travelers`), budget proposé selon le profil, rythmes |
| POST | `/trips` | Calcule, rédige et enregistre le séjour (201) ; rattaché au compte si un jeton est fourni ; 10 par minute |
| GET | `/trips/{uuid}` | Séjour déjà calculé : `plan` (jours, étapes, hébergements, coûts, avertissements), `story` (récit), `url` (page du site), `saved` (dans le compte qui demande) |
| GET | `/trips` | Jeton obligatoire : séjours du compte, les plus récents d'abord (« Mes derniers séjours » du site) |
| POST / DELETE | `/trips/{uuid}/save` | Jeton obligatoire : rattache au compte un séjour composé sans être connecté / le retire du compte (le lien reste valable) |

Même traitement que la page /mon-sejour du site (`App\Services\Ai\TripPlans` → `ItineraryPlanner` puis
`ItineraryNarrator`). Le récit par modèle de langage peut prendre jusqu'à 25 s (`ai.llm.timeout`) ; en cas
d'échec ou de réponse non conforme, texte déterministe (`engine: template`). Un plan impossible (aucune ville
valide) renvoie 422 sur `city_ids`. Récit et avertissements suivent `Accept-Language` (fr, en) ; `slot`
reste un identifiant français, traduit par l'application. Le contrôle de conformité ne lance un calcul réussi qu'avec `--auth`
(base jetable), puisqu'il enregistre un séjour.

## Ajouter un module

1. Routes : `routes/api/v1/<module>.php` (chargé automatiquement).
2. Contrôleurs : `app/Http/Controllers/Api/V1/<Module>/`.
3. Format JSON : `app/Http/Resources/Api/V1/` (version courte pour les listes, `…DetailResource` pour la fiche).
4. Validation : `app/Http/Requests/Api/V1/<Module>/`.
5. Logique : réutiliser les modèles, scopes et services du site — jamais de règle métier recopiée.
6. Tests : `tests/Feature/Api/V1/<Module>ApiTest.php`.
7. Documenter dans `openapi.yaml` (chemins + schémas) et résumer ici ; puis `npm run lint` et `npm run check`
   dans `docs/api/contract/` — le contrôle échoue tant qu'une route ou un champ n'est pas documenté.

Une modification incompatible (champ supprimé ou renommé, sens changé) va dans une **v2** ;
ajouter un champ reste possible en v1.
