<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\InformationPage;
use App\Services\ContactMessages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Centre d'information (FAQ, guide, pages légales, mêmes contenus que /information/{slug}) et formulaire de contact. */
class InformationController extends Controller
{
    /** GET /api/v1/information-pages — titres, dans l'ordre du site. */
    public function index(): JsonResponse
    {
        return response()->json(['data' => InformationPage::query()->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn (InformationPage $p) => ['slug' => $p->slug, 'title' => $p->localized('title')])->values()]);
    }

    /**
     * GET /api/v1/information-pages/{slug} — contenu en HTML ; les questions (blocs details / summary) sont séparées
     * dans faq pour s'afficher en liste dépliable.
     */
    public function show(string $slug): JsonResponse
    {
        $page = InformationPage::where('slug', $slug)->firstOrFail();
        $html = $this->absoluteLinks((string) $page->localized('body'));
        $faq = [];
        $rest = preg_replace_callback('#<details\b[^>]*>\s*<summary\b[^>]*>(.*?)</summary>(.*?)</details>#is', function (array $m) use (&$faq) {
            $faq[] = ['question' => trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5)), 'answer_html' => trim($m[2])];

            return '';
        }, $html) ?? $html;

        return response()->json(['data' => [
            'slug' => $page->slug,
            'title' => $page->localized('title'),
            'html' => trim($rest),
            'faq' => $faq,
            'web_url' => route('information.show', $page),
        ]]);
    }

    /** POST /api/v1/contact — message à l'équipe (mêmes règles que le formulaire du site). */
    public function contact(Request $request, ContactMessages $messages): JsonResponse
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        return match ($messages->submit($v)) {
            ContactMessages::UNCONFIGURED => response()->json(['message' => __('Le formulaire de contact n\'est pas encore disponible. Contactez-nous par téléphone ou par e-mail.')], 503),
            ContactMessages::SAVED => response()->json(['message' => __('Votre message a bien été enregistré : notre équipe vous répondra dès que possible.')], 201),
            default => response()->json(['message' => __('Votre message a bien été envoyé. Nous vous répondrons dès que possible.')], 201),
        };
    }

    private function absoluteLinks(string $html): string
    {
        return preg_replace_callback('#\b(src|href)=(["\'])/(?!/)#i', fn ($m) => $m[1].'='.$m[2].url('/').'/', $html) ?? $html;
    }
}
