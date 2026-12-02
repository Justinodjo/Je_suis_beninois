<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Services\FedaPayService;
use FedaPay\Webhook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Reçoit les notifications FedaPay (transaction.approved / declined / canceled).
 * Route publique, hors CSRF (routes/api.php) : l'authenticité est garantie par la signature.
 */
class FedaPayWebhookController extends Controller
{
    public function handle(Request $request, FedaPayService $fedapay)
    {
        $secret = config('boutique.fedapay.webhook_secret');

        if (! $secret) {
            Log::error('FedaPay webhook : FEDAPAY_WEBHOOK_SECRET manquant');
            return response()->json(['error' => 'not configured'], 500);
        }

        $payload = $request->getContent();

        try {
            $event = Webhook::constructEvent($payload, (string) $request->header('X-FEDAPAY-SIGNATURE'), $secret);
        } catch (\Throwable $e) {
            Log::warning('FedaPay webhook : signature invalide', ['erreur' => $e->getMessage()]);
            return response()->json(['error' => 'invalid signature'], 400);
        }

        $data = json_decode($payload, true) ?: [];
        $nom  = (string) (data_get($data, 'name') ?? ($event->name ?? ''));
        $transactionId = (string) (data_get($data, 'entity.id') ?? ($event->entity->id ?? ''));

        if ($transactionId === '') {
            Log::warning('FedaPay webhook : identifiant de transaction introuvable', ['evenement' => $nom]);
            return response()->json(['received' => true]);
        }

        $commande = Commande::where('fedapay_transaction_id', $transactionId)->first();

        if (! $commande) {
            // Transaction inconnue (ou ancienne tentative de paiement) : on accuse réception.
            return response()->json(['received' => true]);
        }

        try {
            switch ($nom) {
                case 'transaction.approved':
                    // On confirme auprès de FedaPay avant de valider la commande.
                    if (FedaPayService::estPaye($fedapay->statutTransaction($transactionId))) {
                        $commande->marquerPayee();
                    }
                    break;

                case 'transaction.declined':
                    if ($commande->statut === 'en_attente') {
                        $commande->update(['statut' => 'echouee']);
                    }
                    break;

                case 'transaction.canceled':
                    if ($commande->statut === 'en_attente') {
                        $commande->update(['statut' => 'annulee']);
                    }
                    break;
            }
        } catch (\Throwable $e) {
            // Réponse non-2xx : FedaPay réessaiera automatiquement.
            Log::error('FedaPay webhook : traitement en échec', [
                'evenement' => $nom, 'commande' => $commande->numero, 'erreur' => $e->getMessage(),
            ]);
            return response()->json(['error' => 'processing failed'], 500);
        }

        return response()->json(['received' => true]);
    }
}
