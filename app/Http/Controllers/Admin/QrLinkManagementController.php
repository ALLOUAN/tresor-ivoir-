<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QrLink;
use App\Support\Qr;
use App\Support\QrTargets;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * QR codes à imprimer (plaques des sites, éléments culturels, établissements, affiches) : création vers un contenu du
 * site, fiche imprimable, image PNG, lectures (site / application), désactivation.
 */
class QrLinkManagementController extends Controller
{
    public function index(): View
    {
        $links = QrLink::latest()->paginate(30);

        return view('admin.qr-codes.index', [
            'links' => $links,
            'targets' => $links->getCollection()->mapWithKeys(fn (QrLink $q) => [$q->id => QrTargets::resolve($q)]),
        ]);
    }

    public function create(): View
    {
        return view('admin.qr-codes.create', ['types' => QrTargets::TYPES]);
    }

    /** Recherche des contenus d'un type pour le formulaire (JSON). */
    public function search(Request $request): JsonResponse
    {
        $v = $request->validate(['type' => ['required', Rule::in(array_keys(QrTargets::TYPES))], 'q' => ['nullable', 'string', 'max:100']]);

        return response()->json(['data' => QrTargets::search($v['type'], (string) ($v['q'] ?? ''))]);
    }

    public function store(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'target_type' => ['required', Rule::in(array_keys(QrTargets::TYPES))],
            'target_id' => ['required_unless:target_type,page', 'nullable', 'integer'],
            'target_sector' => ['required_if:target_type,establishment', 'nullable', 'string', 'max:64'],
            'target_path' => ['required_if:target_type,page', 'nullable', 'string', 'max:255'],
        ], [
            'target_id.required_unless' => 'Choisissez le contenu dans la liste.',
            'target_path.required_if' => 'Indiquez la page du site (ex. /cultures ou son adresse complète).',
        ]);
        if ($v['target_type'] === 'page') {
            // Adresse complète du site acceptée : on garde le chemin (le domaine peut changer).
            $path = parse_url((string) $v['target_path'], PHP_URL_PATH) ?: '/';
            $v['target_path'] = '/'.ltrim($path, '/');
        }
        $qr = new QrLink([
            'code' => QrLink::newCode(),
            'label' => $v['label'],
            'target_type' => $v['target_type'],
            'target_id' => $v['target_type'] === 'page' ? null : $v['target_id'],
            'target_sector' => $v['target_type'] === 'establishment' ? $v['target_sector'] : null,
            'target_path' => $v['target_type'] === 'page' ? $v['target_path'] : null,
            'created_by' => $request->user()->id,
        ]);
        if (! QrTargets::resolve($qr)) {
            throw ValidationException::withMessages(['target_id' => 'Ce contenu n\'est pas publié : le QR code ne mènerait nulle part.']);
        }
        $qr->save();

        return redirect()->route('admin.qr-codes.show', $qr)->with('success', 'QR code créé : imprimez-le depuis cette page.');
    }

    public function show(QrLink $qrCode): View
    {
        return view('admin.qr-codes.show', [
            'qr' => $qrCode,
            'target' => QrTargets::resolve($qrCode),
            'image' => Qr::dataUri($qrCode->shortUrl(), 640),
        ]);
    }

    /** Image PNG haute définition à placer sur une affiche ou une plaque. */
    public function png(QrLink $qrCode): Response
    {
        $png = base64_decode(substr(Qr::dataUri($qrCode->shortUrl(), 1200), strlen('data:image/png;base64,')));

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="qr-'.$qrCode->code.'.png"',
        ]);
    }

    public function toggle(QrLink $qrCode): RedirectResponse
    {
        $qrCode->update(['is_active' => ! $qrCode->is_active]);

        return back()->with('success', $qrCode->is_active ? 'QR code réactivé.' : 'QR code désactivé : il ne mène plus nulle part.');
    }

    public function destroy(QrLink $qrCode): RedirectResponse
    {
        $qrCode->delete();

        return redirect()->route('admin.qr-codes.index')->with('success', 'QR code supprimé.');
    }
}
