<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Event;
use App\Models\Provider;
use App\Models\VisitorFavorite;
use App\Notifications\VisitorSystemNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class VisitorFavoriteController extends Controller
{
    /** Modèle d'un type de favori (provider, article, event) — partagé avec l'application (Api\V1\FavoriteController). */
    public static function modelFor(string $type): string
    {
        return match ($type) {
            'provider' => Provider::class,
            'article' => Article::class,
            default => Event::class,
        };
    }

    public function index(): View
    {
        $favorites = Auth::user()->favorites()
            ->with('favoritable')
            ->latest()
            ->paginate(20);

        return view('visitor.favorites', compact('favorites'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:provider,article,event'],
            'id' => ['required', 'integer'],
        ]);

        $modelClass = self::modelFor($data['type']);

        $target = $modelClass::findOrFail($data['id']);
        $user = Auth::user();

        VisitorFavorite::firstOrCreate([
            'user_id' => $user->id,
            'favoritable_type' => $modelClass,
            'favoritable_id' => $target->id,
        ]);

        $label = $this->labelFor($target);
        $user->notify(new VisitorSystemNotification(
            'Nouveau favori',
            'Le contenu "'.$label.'" a bien été ajouté à votre wishlist.',
            route('visitor.favorites.index'),
        ));

        return back()->with('success', __('Ajouté à vos favoris.'));
    }

    /** Cœur / signet des cartes : ajoute ou retire un établissement, un article ou un événement des favoris, sans recharger la page. */
    public function toggle(Request $request): \Illuminate\Http\JsonResponse
    {
        $request->merge(['type' => $request->input('type', 'provider'), 'id' => $request->input('id', $request->input('provider_id'))]);
        $data = $request->validate([
            'type' => ['required', 'in:provider,article,event'],
            'id' => ['required', 'integer'],
        ]);
        $modelClass = self::modelFor($data['type']);
        if (! $modelClass::whereKey($data['id'])->exists()) {
            return response()->json(['message' => __('Contenu introuvable.'), 'errors' => ['id' => [__('Contenu introuvable.')]]], 422);
        }
        $favorite = VisitorFavorite::where('user_id', Auth::id())
            ->where('favoritable_type', $modelClass)
            ->where('favoritable_id', $data['id'])
            ->first();
        if ($favorite) {
            $favorite->delete();

            return response()->json(['favorited' => false, 'message' => __('Retiré de vos favoris.')]);
        }
        VisitorFavorite::create(['user_id' => Auth::id(), 'favoritable_type' => $modelClass, 'favoritable_id' => $data['id']]);

        return response()->json(['favorited' => true, 'message' => __('Ajouté à vos favoris.')]);
    }

    public function destroy(VisitorFavorite $favorite): RedirectResponse
    {
        if ($favorite->user_id !== Auth::id()) {
            abort(403, 'Accès refusé.');
        }

        $favorite->delete();

        return back()->with('success', __('Favori retiré.'));
    }

    private function labelFor(mixed $model): string
    {
        if ($model instanceof Provider) {
            return $model->name;
        }
        if ($model instanceof Article) {
            return $model->title_fr;
        }

        return $model instanceof Event ? $model->title_fr : 'élément';
    }
}
