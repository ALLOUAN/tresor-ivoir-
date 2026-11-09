<?php

namespace App\Services;

use App\Models\Artwork;
use App\Models\ArtworkEdition;
use App\Models\ArtworkOrder;
use App\Models\User;
use App\Notifications\VisitorSystemNotification;
use Illuminate\Support\Facades\DB;

/**
 * Paiement d'une commande d'œuvre — partagé par la page de l'œuvre (ArtworkPurchaseController) et l'application
 * (Api\V1\Art\ArtOrderController) : lancement du paiement CinetPay du versement dû, vérification auprès de CinetPay
 * (retour du navigateur, webhook ou application), finalisation sous verrou. La confirmation vient toujours de
 * CinetPay, jamais du client.
 */
class ArtPurchasePayments
{
    public function __construct(
        private readonly CinetPayService $cinetPay,
        private readonly ArtSalesService $sales,
    ) {}

    /**
     * Lance le paiement CinetPay du versement dû (totalité, ou prochaine échéance d'un paiement en plusieurs fois).
     *
     * @param  array{success_url?: string, failed_url?: string}  $urls
     * @return array{success: bool, payment_url?: string, message?: string}
     */
    public function startCinetPay(ArtworkOrder $order, User $user, array $urls = []): array
    {
        if (! $this->cinetPay->isConfigured()) {
            return ['success' => false, 'message' => __('Le paiement en ligne n\'est pas encore disponible : payez avec votre solde.')];
        }
        $result = $this->cinetPay->initPayment([
            'amount' => $this->sales->dueNow($order), 'designation' => 'Œuvre — '.$order->artwork?->title,
            'client_first_name' => $user->first_name, 'client_last_name' => $user->last_name, 'client_email' => $user->email,
            'success_url' => $urls['success_url'] ?? route('art.purchase.return'), 'failed_url' => $urls['failed_url'] ?? route('art.purchase.return'),
            'notify_url' => route('art.purchase.webhook'),
        ]);
        if (! $result['success']) {
            return ['success' => false, 'message' => $result['message'] ?? __('Erreur lors de l\'initialisation du paiement.')];
        }
        $order->update(['gateway' => 'cinetpay', 'gateway_txn_id' => $result['merchant_transaction_id'],
            'pending_installment' => $order->payment_plan === 'layaway' ? $order->nextInstallment()['n'] : null]);

        return ['success' => true, 'payment_url' => $result['payment_url']];
    }

    /**
     * Demande à CinetPay l'état du dernier paiement lancé et l'enregistre (échéance ou achat). Retourne true si un
     * paiement a été confirmé (ou l'était déjà).
     */
    public function verify(ArtworkOrder $order): bool
    {
        if ($order->payment_plan === 'layaway' && $order->pending_installment) {
            if ($this->cinetPay->checkPaymentStatus($order->gateway_txn_id)['success'] ?? false) {
                $this->settleInstallment($order);

                return true;
            }

            return false;
        }
        if ($order->status === ArtworkOrder::STATUS_PAID) {
            return true;
        }
        if ($order->status !== ArtworkOrder::STATUS_PENDING_PAYMENT || ! $order->gateway_txn_id) {
            return false;
        }
        if ($this->cinetPay->checkPaymentStatus($order->gateway_txn_id)['success'] ?? false) {
            $this->complete($order, $order->gateway_txn_id);

            return true;
        }

        return false;
    }

    /** Échéance d'un paiement en plusieurs fois reçue par CinetPay ; la dernière finalise la commande. */
    public function settleInstallment(ArtworkOrder $order): void
    {
        if ($this->sales->settleInstallment($order, (int) $order->pending_installment)) {
            $this->sales->completeLayaway($order);
        }
    }

    /**
     * Le paiement CinetPay a, à ce stade, déjà réellement abouti (vérifié par
     * checkPaymentStatus avant l'appel à cette méthode) — l'argent est encaissé quoi
     * qu'il arrive. La seule question ici est donc l'état du stock, jamais si l'argent
     * doit être pris ou non. Si le stock est déjà épuisé (survente — deux acheteurs
     * quasi simultanés sur une pièce unique), la commande est marquée STATUS_OVERSOLD
     * plutôt que STATUS_PAID : jamais silencieusement confondue avec une vente
     * normale à expédier, l'argent reste crédité normalement (artiste + commission)
     * pour que le remboursement manuel admin existant (recordManualRefundForArtworkOrder)
     * puisse le reprendre sans logique financière nouvelle, et les admins actifs sont
     * notifiés immédiatement.
     */
    public function complete(ArtworkOrder $order, string $token): void
    {
        DB::transaction(function () use ($order, $token) {
            $order = ArtworkOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->status !== ArtworkOrder::STATUS_PENDING_PAYMENT) {
                return; // déjà traité (webhook + retour navigateur concurrents)
            }

            $artwork = Artwork::whereKey($order->artwork_id)->lockForUpdate()->first();
            if ($order->artwork_edition_id) {
                // Édition limitée : le tirage a son propre stock, l'original n'est pas touché.
                $edition = ArtworkEdition::whereKey($order->artwork_edition_id)->lockForUpdate()->first();
                $oversold = ! $edition || $edition->remaining() < 1;
            } else {
                $oversold = ! $artwork || $artwork->stock_quantity <= 0;
                if (! $oversold) {
                    $artwork->decrement('stock_quantity');
                    if ($artwork->fresh()->stock_quantity <= 0) {
                        $artwork->update(['status' => Artwork::STATUS_SOLD]);
                    }
                }
            }

            $order->update([
                'status' => $oversold ? ArtworkOrder::STATUS_OVERSOLD : ArtworkOrder::STATUS_PAID,
                'paid_at' => now(),
                'gateway_txn_id' => $token,
            ]);

            app(WalletService::class)->creditSaleForArtworkOrder($order);
            if (! $oversold) {
                $this->sales->onPaid($order);
            }

            if ($order->buyer_user_id && ($buyer = User::find($order->buyer_user_id))) {
                $buyer->notify($oversold
                    ? new VisitorSystemNotification(
                        'Paiement reçu — pièce indisponible',
                        'Votre paiement pour "'.($artwork->title ?? $order->artwork?->title).'" a bien été reçu, mais cette pièce en exemplaire unique vient d\'être vendue à un autre acheteur. Notre équipe va procéder à votre remboursement.',
                        route('visitor.art-orders.index'),
                    )
                    : new VisitorSystemNotification(
                        'Commande confirmée',
                        'Votre achat de "'.($artwork->title ?? $order->artwork?->title).'" est confirmé.',
                        route('visitor.art-orders.index'),
                    ));
            }

            if (! $oversold) {
                app(\App\Services\Alerts\ProviderAlerts::class)->artworkSold($order);
            }

            $artistUser = $order->provider?->user;
            if ($artistUser && ! $oversold) {
                $artistUser->notify(new VisitorSystemNotification(
                    'Nouvelle vente',
                    'Vous avez vendu "'.($artwork->title ?? $order->artwork?->title).'" pour '.number_format((int) $order->artist_net_amount_xof, 0, ',', ' ').' XOF.',
                    route('provider.art-orders.show', $order),
                ));
            }

            if ($oversold) {
                foreach (User::where('role', 'admin')->where('is_active', true)->get() as $admin) {
                    $admin->notify(new VisitorSystemNotification(
                        'Survente détectée — remboursement à traiter',
                        'La commande '.$order->reference.' ("'.($artwork->title ?? $order->artwork?->title).'") a été payée alors que le stock était déjà épuisé. Remboursement manuel nécessaire.',
                        route('admin.art-orders.show', $order),
                    ));
                }
            }
        });
    }
}
