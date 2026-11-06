<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\QrLink;
use App\Support\QrTargets;
use Illuminate\Http\JsonResponse;

/** QR codes de Trésors d'Ivoire scannés avec l'application : où mène le code (écran de l'application ou page du site). */
class QrController extends Controller
{
    /** GET /api/v1/qr/{code} — lecture comptée ; 404 si le code est inconnu, désactivé ou ne mène plus à rien. */
    public function show(string $code): JsonResponse
    {
        $qr = QrLink::where('code', QrLink::normalize($code))->where('is_active', true)->first();
        $target = $qr ? QrTargets::resolve($qr) : null;
        abort_if(! $qr || ! $target, 404, __('Ce QR code ne mène plus à aucun contenu.'));
        $qr->recordScan(fromApp: true);

        return response()->json(['data' => [
            'code' => $qr->code,
            'label' => $qr->label,
            'type' => $qr->target_type,
            'title' => $target['title'],
            'path' => $target['path'],
            'web_url' => $target['web_url'],
        ]]);
    }
}
