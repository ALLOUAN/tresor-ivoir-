<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\AudioGuideResource;
use App\Models\CulturalElementMedia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Audioguides de l'application : les enregistrements audio des éléments culturels (onglet « Audio » de la page
 * /elements-culturels/{slug} du site), à écouter dans l'application, écran éteint compris.
 */
class AudioGuideController extends Controller
{
    /** GET /api/v1/audio-guides?page=&per_page= — éléments mis en avant d'abord, puis dans l'ordre du site. */
    public function index(Request $request): JsonResponse
    {
        $v = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);
        $page = CulturalElementMedia::query()
            ->select('cultural_element_media.*')
            ->join('cultural_elements', 'cultural_elements.id', '=', 'cultural_element_media.element_id')
            ->where('cultural_element_media.type', 'audio')
            ->where('cultural_elements.is_active', true)
            ->whereNull('cultural_elements.deleted_at')
            ->with('element.domain')
            ->orderByDesc('cultural_elements.is_featured')
            ->orderBy('cultural_elements.sort_order')
            ->orderBy('cultural_elements.id')
            ->orderBy('cultural_element_media.sort_order')
            ->orderBy('cultural_element_media.id')
            ->paginate($v['per_page'] ?? 20)
            ->withQueryString();

        return response()->json([
            'data' => AudioGuideResource::collection(collect($page->items()))->resolve($request),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ]);
    }
}
