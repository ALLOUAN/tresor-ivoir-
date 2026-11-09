<?php

namespace App\Http\Controllers\Api\V1\Art;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ArtOrderResource;
use App\Models\Artwork;
use App\Models\ArtworkOrder;
use App\Models\Wallet;
use App\Services\ArtPurchasePayments;
use App\Services\ArtSalesService;
use App\Services\CinetPayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

/**
 * Achat d'une œuvre depuis l'application, mêmes règles que la page de l'œuvre (ArtSalesService) : devis, commande
 * (original, édition limitée ou offre acceptée ; livraison, assurance ; paiement intégral ou en 3 fois), paiement par
 * le solde du portefeuille ou par CinetPay (Mobile Money, carte) sur la page de paiement CinetPay ; la confirmation
 * vient toujours du serveur (webhook, ou vérification demandée par l'application auprès de CinetPay).
 */
class ArtOrderController extends Controller
{
    private const ORDER_RULES = [
        'edition_id' => ['nullable', 'integer'],
        'offer_id' => ['nullable', 'integer'],
        'delivery_mode' => ['required', 'in:pickup,abidjan,country'],
        'insurance' => ['nullable', 'boolean'],
        'plan' => ['nullable', 'in:full,layaway'],
    ];

    /**
     * GET /api/v1/artworks/{slug}/quote — détail du prix pour une version, une livraison, l'assurance et un mode de
     * paiement (échéances du paiement en 3 fois). Les offres acceptées ne sont lisibles que par leur auteur connecté.
     */
    public function quote(Request $request, string $slug, ArtSalesService $sales): JsonResponse
    {
        $in = $request->validate(['delivery_mode' => ['nullable', 'in:pickup,abidjan,country']] + self::ORDER_RULES);
        $artwork = Artwork::published()->with('provider')->where('slug', $slug)->firstOrFail();
        try {
            $q = $sales->quote($artwork, $request->user('sanctum'), $in + ['insurance' => $request->boolean('insurance')]);
        } catch (\InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        }

        return response()->json(['data' => [
            'lines' => collect($q['lines'])->map(fn ($l) => ['label' => (string) $l['label'], 'amount_xof' => (int) $l['amount_xof']])->values(),
            'total_xof' => (int) $q['total'],
            'delivery_mode' => $q['mode'],
            'insurance_xof' => (int) $q['insurance'],
            'plan' => $q['plan'],
            'installments' => collect($q['installments'])->map(fn ($i) => ['n' => $i['n'], 'amount_xof' => (int) $i['amount_xof'], 'due_on' => $i['due_on']])->values(),
            'due_now_xof' => (int) ($q['plan'] === 'layaway' ? $q['installments'][0]['amount_xof'] : $q['total']),
            'wallet_balance_xof' => ($u = $request->user('sanctum')) ? (int) (Wallet::where('user_id', $u->id)->value('balance_available_xof') ?? 0) : null,
            'online_payment' => app(CinetPayService::class)->isConfigured(),
        ]]);
    }

    /**
     * POST /api/v1/artworks/{slug}/orders — crée la commande (verrou sur l'œuvre, comme le site) et lance le paiement :
     * solde du portefeuille (payé tout de suite), ou CinetPay (payment_url à ouvrir ; la commande reste en attente).
     */
    public function store(Request $request, string $slug, ArtSalesService $sales, ArtPurchasePayments $payments): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'visitor', 403, __('Les achats se font avec un compte visiteur.'));
        $data = $request->validate(self::ORDER_RULES + [
            'delivery_address' => ['required_unless:delivery_mode,pickup', 'nullable', 'string', 'max:255'],
            'delivery_city' => ['nullable', 'string', 'max:120'],
            'payment_method' => ['required', 'in:cinetpay,wallet'],
            'phone' => ['required', 'string', 'max:30'],
        ], ['delivery_address.required_unless' => __('Indiquez l\'adresse de livraison.')]);
        $artwork = Artwork::published()->where('slug', $slug)->firstOrFail();
        // Paiement en ligne indisponible : refusé avant de créer une commande qui resterait en attente.
        abort_if($data['payment_method'] === 'cinetpay' && ! app(CinetPayService::class)->isConfigured(), 422,
            __('Le paiement en ligne n\'est pas encore disponible : payez avec votre solde.'));

        try {
            $order = DB::transaction(function () use ($artwork, $sales, $user, $data, $request) {
                Artwork::whereKey($artwork->id)->lockForUpdate()->first();

                return $sales->createOrder($artwork->fresh(), $user, $data + ['insurance' => $request->boolean('insurance'), 'ip' => $request->ip()]);
            });
        } catch (\InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        }

        return $this->payDue($order, $data['payment_method'], $sales, $payments, 201);
    }

    /** GET /api/v1/art-orders — commandes d'œuvres du membre, les plus récentes d'abord (« Mes commandes d'art »). */
    public function index(Request $request): AnonymousResourceCollection
    {
        return ArtOrderResource::collection(
            ArtworkOrder::with(['artwork', 'provider'])->where('buyer_user_id', $request->user()->id)->latest()->latest('id')->get()
        );
    }

    /** GET /api/v1/art-orders/{id} — une commande du membre. */
    public function show(Request $request, int $id): ArtOrderResource
    {
        return new ArtOrderResource($this->own($request, $id));
    }

    /**
     * POST /api/v1/art-orders/{id}/pay — règle le versement dû d'une commande en attente (nouvel essai après un paiement
     * abandonné) ou réservée (échéance suivante d'un paiement en 3 fois).
     */
    public function pay(Request $request, int $id, ArtSalesService $sales, ArtPurchasePayments $payments): JsonResponse
    {
        $order = $this->own($request, $id);
        abort_unless(in_array($order->status, [ArtworkOrder::STATUS_PENDING_PAYMENT, ArtworkOrder::STATUS_RESERVED], true), 422, __('Rien à payer pour cette commande.'));
        $method = $request->validate(['payment_method' => ['required', 'in:cinetpay,wallet']])['payment_method'];

        return $this->payDue($order, $method, $sales, $payments, 200);
    }

    /**
     * POST /api/v1/art-orders/{id}/payment/verify — au retour de la page de paiement, demande à CinetPay l'état du dernier
     * paiement et l'enregistre (même traitement que le webhook) ; renvoie la commande à jour.
     */
    public function verify(Request $request, int $id, ArtPurchasePayments $payments): ArtOrderResource
    {
        $order = $this->own($request, $id);
        if ($order->gateway === 'cinetpay' && $order->gateway_txn_id) {
            $payments->verify($order);
        }

        return new ArtOrderResource($order->refresh()->load(['artwork', 'provider']));
    }

    private function payDue(ArtworkOrder $order, string $method, ArtSalesService $sales, ArtPurchasePayments $payments, int $status): JsonResponse
    {
        $user = request()->user();
        if ($method === 'wallet') {
            try {
                $result = $sales->payFromWallet($order, $user);
            } catch (\RuntimeException $e) {
                abort(422, $e->getMessage());
            }
            if ($order->payment_plan === 'layaway') {
                if ($result === 'paid') {
                    $sales->completeLayaway($order);
                }
            } else {
                $payments->complete($order, 'WALLET-'.$order->id);
            }

            return (new ArtOrderResource($order->refresh()->load(['artwork', 'provider'])))->additional(['payment_url' => null])->response()->setStatusCode($status);
        }

        $result = $payments->startCinetPay($order->load('artwork'), $user);
        abort_unless($result['success'], 422, $result['message'] ?? '');

        return (new ArtOrderResource($order->refresh()->load(['artwork', 'provider'])))
            ->additional(['payment_url' => $result['payment_url']])->response()->setStatusCode($status);
    }

    /** Commande du membre connecté, ou 404 : celle d'un autre n'est pas révélée. */
    private function own(Request $request, int $id): ArtworkOrder
    {
        return ArtworkOrder::with(['artwork', 'provider'])->where('buyer_user_id', $request->user()->id)->findOrFail($id);
    }
}
