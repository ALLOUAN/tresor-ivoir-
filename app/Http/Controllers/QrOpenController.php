<?php

namespace App\Http\Controllers;

use App\Models\QrLink;
use App\Support\QrTargets;
use Illuminate\Http\RedirectResponse;

/** GET /q/{code} — QR code imprimé lu par un appareil photo : mène à la page du contenu sur le site (lecture comptée). */
class QrOpenController extends Controller
{
    public function __invoke(string $code): RedirectResponse
    {
        $qr = QrLink::where('code', QrLink::normalize($code))->where('is_active', true)->first();
        $target = $qr ? QrTargets::resolve($qr) : null;
        if (! $qr || ! $target) {
            return redirect()->route('home')->with('error', __('Ce QR code ne mène plus à aucun contenu.'));
        }
        $qr->recordScan(fromApp: false);

        return redirect()->to($target['web_url']);
    }
}
