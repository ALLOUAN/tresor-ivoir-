<?php

namespace App\Services\Ai;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Rédaction du programme en français à partir du plan calculé.
 *
 *  - « template » : rédaction déterministe, sans service externe (par défaut).
 *  - « anthropic » : un modèle de langage reformule le plan ; sa réponse est vérifiée
 *    (JSON valide, un texte par jour, toutes les étapes citées) et, au moindre écart,
 *    le texte déterministe est utilisé à la place. Le modèle ne choisit jamais les étapes.
 */
class ItineraryNarrator
{
    /** @return array{engine:string,intro:string,days:string[]} */
    public function narrate(array $plan): array
    {
        $driver = config('ai.llm.driver');
        if ($driver === 'anthropic' && config('ai.llm.api_key')) {
            $llm = $this->viaAnthropic($plan);
            if ($llm !== null) {
                return $llm;
            }
        }

        return $this->template($plan);
    }

    public function template(array $plan): array
    {
        $s = $plan['summary'];
        $cities = implode(', ', $s['cities']);
        $intro = __('Votre séjour de :days à :cities pour :travelers, avec un coût estimé à :cost FCFA', [
            'days' => $s['days'] > 1 ? __(':count jours', ['count' => $s['days']]) : __('1 jour'),
            'cities' => $cities,
            'travelers' => $s['travelers'] > 1 ? __(':count personnes', ['count' => $s['travelers']]) : __('1 personne'),
            'cost' => self::amount($s['total_cost']),
        ]).($s['budget'] > 0 ? __(' pour un budget de :budget FCFA', ['budget' => self::amount($s['budget'])]) : '').'.';

        $days = [];
        foreach ($plan['days'] as $d) {
            $parts = [];
            if ($d['transfer']) {
                $parts[] = __('Départ pour :city (environ :km km).', ['city' => $d['transfer']['to'], 'km' => $d['transfer']['km']]);
            }
            $act = array_values(array_filter($d['stops'], fn ($x) => $x['kind'] === 'activity'));
            foreach ($act as $i => $a) {
                $lead = match (true) {
                    $a['slot'] === 'Soirée' => __('En soirée, ne manquez pas :title', ['title' => $a['title']]),
                    $i === 0 => __('Le matin, rendez-vous à :title', ['title' => $a['title']]),
                    default => __('Ensuite, découvrez :title', ['title' => $a['title']]),
                };
                $parts[] = $lead.($a['cost'] > 0 ? __(' (:amount FCFA pour le groupe)', ['amount' => self::amount($a['cost'])]) : __(' (gratuit ou prix non communiqué)')).'.';
            }
            $meal = collect($d['stops'])->firstWhere('kind', 'meal');
            if ($meal) {
                $parts[] = __('Pour le déjeuner : :title.', ['title' => $meal['title']]);
            } elseif (collect($d['stops'])->contains('kind', 'free_meal')) {
                $parts[] = __('Déjeuner libre.');
            }
            if (! $act) {
                $parts[] = __('Journée libre : aucune autre activité publiée à proximité ne correspond à vos critères.');
            }
            if ($d['lodging']) {
                $parts[] = __('Nuit à :title (chambre « :room »).', ['title' => $d['lodging']['title'], 'room' => $d['lodging']['room']]);
            }
            $days[] = implode(' ', $parts);
        }

        return ['engine' => 'template', 'intro' => $intro, 'days' => $days];
    }

    /** Montant lisible dans la langue de la demande (« 45 000 » / « 45,000 »). */
    private static function amount(int|float $n): string
    {
        return number_format($n, 0, ',', app()->getLocale() === 'en' ? ',' : ' ');
    }

    private function viaAnthropic(array $plan): ?array
    {
        $facts = [
            'sejour' => $plan['summary'],
            'jours' => array_map(fn ($d) => [
                'jour' => $d['index'], 'date' => Carbon::parse($d['date'])->locale(app()->getLocale())->translatedFormat('l j F'), 'ville' => $d['city'],
                'transfert' => $d['transfer'],
                'hebergement' => $d['lodging'] ? ['nom' => $d['lodging']['title'], 'chambre' => $d['lodging']['room']] : null,
                'etapes' => array_map(fn ($s) => ['moment' => $s['slot'], 'nom' => $s['title'], 'cout_groupe_fcfa' => $s['cost']], $d['stops']),
            ], $plan['days']),
        ];

        $language = app()->getLocale() === 'en' ? 'anglais' : 'français';
        $system = "Tu rédiges en {$language} le programme d'un séjour touristique en Côte d'Ivoire à partir de données JSON. "
            ."Règles strictes : n'utilise QUE les lieux, prix et chiffres fournis ; n'invente aucun lieu, horaire ni prix ; "
            ."cite chaque étape par son nom exact ; ton chaleureux et sobre ; pas de liste à puces. "
            .'Réponds uniquement par un objet JSON : {"intro": "...", "days": ["texte du jour 1", "texte du jour 2", ...]} '
            .'avec exactement un texte par jour (2 à 4 phrases).';

        try {
            $res = Http::withHeaders(['x-api-key' => config('ai.llm.api_key'), 'anthropic-version' => '2023-06-01'])
                ->timeout((int) config('ai.llm.timeout', 25))
                ->post('https://api.anthropic.com/v1/messages', [
                    'model' => config('ai.llm.model'), 'max_tokens' => 1800, 'system' => $system,
                    'messages' => [['role' => 'user', 'content' => json_encode($facts, JSON_UNESCAPED_UNICODE)]],
                ]);
            if (! $res->successful()) {
                Log::warning('AI narrator: HTTP '.$res->status());

                return null;
            }
            $text = (string) data_get($res->json(), 'content.0.text', '');
            if (preg_match('/\{.*\}/s', $text, $m)) {
                $text = $m[0];
            }
            $data = json_decode($text, true);
        } catch (\Throwable $e) {
            Log::warning('AI narrator failed: '.$e->getMessage());

            return null;
        }

        return $this->validated($plan, is_array($data) ? $data : []);
    }

    /** Refuse toute réponse qui ne cite pas toutes les étapes de chaque jour. */
    public function validated(array $plan, array $data): ?array
    {
        if (! isset($data['intro'], $data['days']) || ! is_array($data['days']) || count($data['days']) !== count($plan['days'])) {
            return null;
        }
        foreach ($plan['days'] as $i => $d) {
            $text = mb_strtolower(strip_tags((string) $data['days'][$i]));
            foreach ($d['stops'] as $s) {
                if ($s['kind'] !== 'free_meal' && ! str_contains($text, mb_strtolower($s['title']))) {
                    return null;
                }
            }
        }

        return [
            'engine' => 'anthropic',
            'intro' => trim(strip_tags((string) $data['intro'])),
            'days' => array_map(fn ($t) => trim(strip_tags((string) $t)), $data['days']),
        ];
    }
}
