<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\BookingRequestResource;
use App\Http\Resources\Api\V1\BundleResource;
use App\Models\BookingRequest;
use App\Models\Bundle;
use App\Models\Provider;
use App\Models\TouristCity;
use App\Services\BookingPaymentService;
use App\Services\BookingRequestActions;
use App\Services\ProviderPromoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Offres groupées (mêmes règles que BundleController du site) et demandes de réservation du membre : la demande est
 * confirmée par l'organisateur, qui fixe le prix, puis réglée en ligne (solde ou CinetPay). La confirmation d'un
 * paiement vient toujours du serveur.
 */
class BundleController extends Controller
{
    /** GET /api/v1/bundles?ville= — offres actives (mises en avant d'abord) ; meta.cities : villes qui ont une offre. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $city = trim((string) $request->query('ville', ''));
        $bundles = Bundle::active()->with('city')
            ->when($city !== '', fn ($q) => $q->whereHas('city', fn ($c) => $c->where('slug', $city)))
            ->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('price_xof')->get();
        $cities = TouristCity::whereIn('id', Bundle::active()->whereNotNull('city_id')->pluck('city_id'))->orderBy('name')->get();

        return BundleResource::collection($bundles)->additional(['meta' => [
            'cities' => $cities->map(fn (TouristCity $c) => ['slug' => $c->slug, 'name' => $c->name])->values(),
        ]]);
    }

    /** GET /api/v1/bundles/{slug} — programme, ce qui est compris, adresses du séjour, organisateur, autres offres. */
    public function show(Request $request, string $slug): JsonResponse
    {
        $bundle = Bundle::active()->with(['city', 'provider'])->where('slug', $slug)->firstOrFail();
        $others = Bundle::active()->with('city')->whereKeyNot($bundle->id)->orderByDesc('is_featured')->limit(3)->get();

        return response()->json(['data' => [
            ...BundleResource::make($bundle)->resolve($request),
            'description' => trim((string) $bundle->localized('description')) ?: null,
            'highlights' => collect($bundle->highlights ?? [])->map(fn ($h) => trim((string) $h))->filter()->values(),
            'items' => $bundle->includedItems()->map(fn (array $i) => [
                'type' => $i['type'],
                'label' => $i['label'],
                'name' => $i['model']->name,
                'web_url' => $i['url'],
                'path' => $i['url'] ? (parse_url($i['url'], PHP_URL_PATH) ?: null) : null,
            ])->values(),
            'organizer' => $bundle->provider?->name,
            'others' => BundleResource::collection($others)->resolve($request),
        ]]);
    }

    /** POST /api/v1/bundles/{slug}/requests — demande de réservation : l'organisateur la confirme et fixe le prix. */
    public function request(Request $request, string $slug, ProviderPromoService $promos, BookingRequestActions $actions): JsonResponse
    {
        $v = $request->validate([
            'booking_date' => ['required', 'date', 'after_or_equal:today', 'before:+1 year'],
            'party_size' => ['required', 'integer', 'min:1', 'max:200'],
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'message' => ['nullable', 'string', 'max:2000'],
            'promo_code' => ['nullable', 'string', 'max:30'],
        ]);
        $bundle = Bundle::active()->where('slug', $slug)->firstOrFail();
        $provider = $bundle->provider_id ? Provider::find($bundle->provider_id) : null;
        abort_unless($provider, 422, __('Cet établissement ne prend pas de réservation en ligne.'));

        $people = (int) $v['party_size'];
        if ($people < $bundle->min_people || ($bundle->max_people && $people > $bundle->max_people)) {
            throw ValidationException::withMessages(['party_size' => __('Cette offre se réserve pour :min à :max voyageurs.', ['min' => $bundle->min_people, 'max' => $bundle->max_people ?: '∞'])]);
        }
        $check = $promos->check($provider->id, $v['promo_code'] ?? null);
        if ($check['error']) {
            throw ValidationException::withMessages(['promo_code' => $check['error']]);
        }

        $booking = DB::transaction(function () use ($request, $bundle, $provider, $v, $people, $promos, $check) {
            $promo = $check['promo'];
            if ($promo && ! $promos->consume($promo)) {
                $promo = null;
            }

            return BookingRequest::create([
                'provider_id' => $provider->id,
                'user_id' => $request->user()->id,
                'bookable_type' => BookingRequest::TYPE_BUNDLE,
                'bookable_id' => $bundle->id,
                'bookable_name' => $bundle->title,
                'bundle_id' => $bundle->id,
                'promo_code' => $promo?->code,
                // Prix indicatif : l'organisateur le confirme ou l'ajuste en répondant.
                'amount_due_xof' => $bundle->totalFor($people) ?: null,
                'booking_date' => $v['booking_date'],
                'party_size' => $people,
                'full_name' => $v['full_name'],
                'email' => $v['email'],
                'phone' => $v['phone'] ?? null,
                'message' => $v['message'] ?? null,
                'status' => BookingRequest::STATUS_NEW,
            ]);
        });
        $actions->notifyReceived($booking, $provider);

        // refresh : les valeurs par défaut de la base (payment_status) ne sont pas dans le modèle juste créé.
        return (new BookingRequestResource($booking->refresh()->load('provider', 'bundle')))->response()->setStatusCode(201);
    }

    /** GET /api/v1/booking-requests — demandes du membre (tous types), comme « Mes réservations » du site. */
    public function requests(Request $request): AnonymousResourceCollection
    {
        return BookingRequestResource::collection(
            BookingRequest::ownedBy($request->user())->with('provider', 'bundle')->latest('booking_date')->latest('id')->get()
        );
    }

    /** GET /api/v1/booking-requests/{id} — une demande du membre. */
    public function showRequest(Request $request, int $id): BookingRequestResource
    {
        return new BookingRequestResource($this->own($request, $id));
    }

    /** POST /api/v1/booking-requests/{id}/cancel — annule une demande ouverte (paiement en ligne : remboursement dû). */
    public function cancel(Request $request, int $id, BookingRequestActions $actions): JsonResponse
    {
        $booking = $this->own($request, $id);
        abort_unless($booking->isOpen(), 422, __('Cette demande ne peut plus être annulée.'));
        $paid = $actions->cancelByClient($booking);

        return (new BookingRequestResource($booking->refresh()->load('provider', 'bundle')))
            ->additional(['message' => $paid ? __('Demande annulée. Votre paiement vous sera remboursé.') : __('Demande annulée.')])->response();
    }

    /** POST /api/v1/booking-requests/{id}/pay — règle une demande confirmée : solde (payé tout de suite) ou CinetPay. */
    public function pay(Request $request, int $id, BookingPaymentService $payments, BookingRequestActions $actions): JsonResponse
    {
        $booking = $this->own($request, $id);
        $method = $request->validate(['payment_method' => ['required', 'in:cinetpay,wallet']])['payment_method'];
        abort_unless($booking->canBePaidOnline(), 422, __('Cette demande ne peut pas être payée en ligne.'));

        $url = null;
        if ($method === 'wallet') {
            try {
                $payments->payFromWallet($booking, $request->user());
            } catch (\RuntimeException $e) {
                abort(422, $e->getMessage());
            }
            $actions->notifyPaid($booking->fresh());
        } else {
            $result = $actions->startCinetPay($booking, $request->user());
            abort_unless($result['success'], 422, $result['message'] ?? '');
            $url = $result['payment_url'];
        }

        return (new BookingRequestResource($booking->refresh()->load('provider', 'bundle')))->additional(['payment_url' => $url])->response();
    }

    /** POST /api/v1/booking-requests/{id}/payment/verify — au retour du paiement, le serveur interroge CinetPay. */
    public function verify(Request $request, int $id, BookingRequestActions $actions): BookingRequestResource
    {
        $booking = $this->own($request, $id);
        $actions->verifyPayment($booking);

        return new BookingRequestResource($booking->refresh()->load('provider', 'bundle'));
    }

    /** Demande du membre connecté, ou 404 : celle d'un autre n'est pas révélée. */
    private function own(Request $request, int $id): BookingRequest
    {
        return BookingRequest::ownedBy($request->user())->with('provider', 'bundle')->findOrFail($id);
    }
}
