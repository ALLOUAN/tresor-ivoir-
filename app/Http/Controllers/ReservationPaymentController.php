<?php

namespace App\Http\Controllers;

use App\Models\Accommodation;
use App\Models\Reservation;
use App\Models\ReservationPayment;
use App\Services\CinetPayService;
use App\Services\ReservationPayments;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReservationPaymentController extends Controller
{
    public function confirmation(Reservation $reservation): View
    {
        abort_unless($reservation->payment_status === Reservation::PAYMENT_DEPOSIT_PAID, 404);

        $reservation->load('provider', 'accommodation', 'guestRegistration');

        return view('reservations.confirmation', compact('reservation'));
    }

    // ── ÉTAPE 1 : Initiation AJAX ─────────────────────────────────────────

    public function initiate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'accommodation_id' => ['required', 'integer', 'exists:accommodations,id'],
            'room_id' => ['nullable', 'string', 'max:40'],
            'room_name' => ['required', 'string', 'max:255'],
            'room_price_xof' => ['required', 'integer', 'min:1'],
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'rooms_count' => ['required', 'integer', 'min:1', 'max:20'],
            'guests_count' => ['required', 'integer', 'min:1', 'max:50'],
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'message' => ['nullable', 'string', 'max:2000'],
            'payment_method' => ['nullable', 'in:cinetpay,wallet'],
            'promo_code' => ['nullable', 'string', 'max:30'],
        ]);
        $paymentMethod = $validated['payment_method'] ?? 'cinetpay';

        $accommodation = Accommodation::findOrFail($validated['accommodation_id']);

        $room = ! empty($validated['room_id'])
            ? $accommodation->findRoomById($validated['room_id'])
            : $accommodation->findRoomByName($validated['room_name']);
        if (! $room) {
            return response()->json([
                'success' => false,
                'message' => 'Chambre introuvable pour cet hébergement.',
            ], 422);
        }

        // Même création que pour l'application (prix du serveur, disponibilité sous verrou, code promo, acompte).
        $reservation = app(ReservationPayments::class)->createPending($accommodation, $room, $validated, Auth::id(), $paymentMethod);
        if (is_string($reservation)) {
            return response()->json(['success' => false, 'message' => $reservation], 422);
        }

        return response()->json([
            'success' => true,
            'redirect_url' => $reservation->guestRegistrationUrl(),
        ]);
    }

    // ── ÉTAPE 1B : Déclenchement du paiement (après la fiche d'enregistrement) ─

    public function pay(Request $request, Reservation $reservation, CinetPayService $cinetPay): RedirectResponse
    {
        abort_unless($reservation->guestRegistration, 403);

        if ($reservation->payment_status === Reservation::PAYMENT_DEPOSIT_PAID) {
            return redirect()->to($reservation->confirmationUrl());
        }

        if ($reservation->payment_method === 'wallet') {
            try {
                app(WalletService::class)->payReservationFromWallet($reservation, Auth::user());
            } catch (\RuntimeException $e) {
                $reservation->update(['payment_status' => Reservation::PAYMENT_FAILED]);

                return redirect()->to($reservation->guestRegistrationUrl())->with('error', $e->getMessage());
            }

            ReservationPayment::create([
                'reservation_id' => $reservation->id,
                'amount' => $reservation->deposit_amount_xof,
                'currency' => 'XOF',
                'gateway' => 'wallet',
                'status' => 'completed',
                'paid_at' => now(),
                'ip_address' => $request->ip(),
            ]);

            return redirect()->to($reservation->confirmationUrl());
        }

        if (! $cinetPay->isConfigured()) {
            return redirect()->to($reservation->guestRegistrationUrl())
                ->with('error', __('Le paiement en ligne n\'est pas encore configuré. Contactez l\'hôtel directement.'));
        }

        [$firstName, $lastName] = $this->splitName($reservation->full_name);

        $result = $cinetPay->initPayment([
            'amount' => $reservation->deposit_amount_xof,
            'designation' => 'Acompte réservation — '.$reservation->accommodation_name,
            'client_first_name' => $firstName,
            'client_last_name' => $lastName,
            'client_email' => $reservation->email,
            'success_url' => route('reservations.payment.return'),
            'failed_url' => route('reservations.payment.return'),
            'notify_url' => route('reservations.payment.webhook'),
        ]);

        if (! $result['success']) {
            $reservation->update(['payment_status' => Reservation::PAYMENT_FAILED]);

            return redirect()->to($reservation->guestRegistrationUrl())
                ->with('error', $result['message'] ?? 'Erreur lors de l\'initialisation du paiement.');
        }

        $payment = ReservationPayment::create([
            'reservation_id' => $reservation->id,
            'amount' => $reservation->deposit_amount_xof,
            'currency' => 'XOF',
            'gateway' => 'cinetpay',
            'gateway_txn_id' => $result['merchant_transaction_id'],
            'status' => 'pending',
            'ip_address' => $request->ip(),
            'metadata' => [
                'payment_token' => $result['payment_token'] ?? null,
                'notify_token' => $result['notify_token'] ?? null,
            ],
        ]);

        session([
            'pending_reservation_payment_id' => $payment->id,
        ]);

        return redirect()->away($result['payment_url']);
    }

    // ── ÉTAPE 2A : Retour navigateur après paiement ───────────────────────

    public function returnFromGateway(Request $request, CinetPayService $cinetPay): RedirectResponse
    {
        $token = (string) ($request->query('merchant_transaction_id')
            ?? $request->query('payment_token')
            ?? $request->query('transaction_id')
            ?? $request->query('cpm_trans_id')
            ?? '');

        $payment = $this->resolvePayment($token);

        if (! $payment) {
            return redirect()->route('home')
                ->with('error', __('Paiement introuvable. Contactez le support si vous avez été débité.'));
        }

        if ($payment->status === 'completed') {
            session()->forget('pending_reservation_payment_id');

            return redirect()->to($payment->reservation->confirmationUrl())
                ->with('success', __('Votre acompte a bien été payé !'));
        }

        $statusResult = $cinetPay->checkPaymentStatus($payment->gateway_txn_id);

        if ($statusResult['success']) {
            app(ReservationPayments::class)->markCompleted($payment);
            session()->forget('pending_reservation_payment_id');

            return redirect()->to($payment->reservation->confirmationUrl())
                ->with('success', __('Votre acompte a bien été payé !'));
        }

        if (($statusResult['status'] ?? '') === 'PENDING') {
            return redirect()->to($payment->reservation->establishmentUrl())
                ->with('info', __('Votre paiement est en cours de traitement. Vous serez notifié dès confirmation.'));
        }

        app(ReservationPayments::class)->markFailed($payment, 'Retour CinetPay : statut '.($statusResult['status'] ?? '?'));

        return redirect()->to($payment->reservation->establishmentUrl())
            ->with('error', __('Le paiement n\'a pas abouti. Vous pouvez réessayer.'));
    }

    // ── ÉTAPE 2B : Webhook CinetPay ───────────────────────────────────────

    public function webhook(Request $request, CinetPayService $cinetPay): JsonResponse
    {
        $token = (string) ($request->input('merchant_transaction_id')
            ?? $request->input('cpm_trans_id')
            ?? $request->input('transaction_id')
            ?? $request->input('payment_token')
            ?? '');

        if ($token === '') {
            return response()->json(['ok' => false, 'message' => 'token manquant'], 400);
        }

        $payment = ReservationPayment::where('gateway_txn_id', $token)->first();

        if (! $payment) {
            return response()->json(['ok' => false, 'message' => 'Paiement introuvable'], 404);
        }

        if ($payment->status === 'completed') {
            return response()->json(['ok' => true, 'message' => 'Déjà traité']);
        }

        $statusResult = $cinetPay->checkPaymentStatus($payment->gateway_txn_id);

        if ($statusResult['success']) {
            app(ReservationPayments::class)->markCompleted($payment);

            return response()->json(['ok' => true]);
        }

        app(ReservationPayments::class)->markFailed($payment, 'Webhook CinetPay : statut '.($statusResult['status'] ?? '?'));

        return response()->json(['ok' => false, 'message' => 'Paiement non confirmé']);
    }

    // ── Traitement interne ────────────────────────────────────────────────
    // Confirmation et échec d'un paiement : App\Services\ReservationPayments (partagé avec l'application).

    protected function resolvePayment(string $token): ?ReservationPayment
    {
        if ($token !== '') {
            $payment = ReservationPayment::where('gateway_txn_id', $token)->first();
            if ($payment) {
                return $payment;
            }
        }

        $paymentId = session('pending_reservation_payment_id');
        if ($paymentId) {
            return ReservationPayment::find($paymentId);
        }

        return null;
    }

    /** @return array{0:string,1:string} */
    protected function splitName(string $fullName): array
    {
        $parts = preg_split('/\s+/', trim($fullName), 2);

        return [$parts[0] ?? $fullName, $parts[1] ?? '-'];
    }
}
