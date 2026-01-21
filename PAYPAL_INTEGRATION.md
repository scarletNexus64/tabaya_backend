# PayPal Integration Guide - TABAYA

## Overview
TABAYA supporte désormais les paiements via PayPal, permettant aux utilisateurs de:
- Recharger leur portefeuille avec PayPal
- Payer avec Visa et MasterCard via PayPal
- Payer directement avec leur compte PayPal

## Configuration Backend

### 1. Obtenir les Credentials PayPal

#### Mode Sandbox (Test)
1. Allez sur https://developer.paypal.com/
2. Connectez-vous avec votre compte PayPal
3. Allez dans "Apps & Credentials"
4. Créez une nouvelle application sandbox
5. Copiez le **Client ID** et le **Secret**

#### Mode Live (Production)
1. Même processus mais créez une application "Live"
2. Les credentials seront différents

### 2. Configurer via Filament Admin

1. Connectez-vous au panneau d'administration Filament
2. Allez dans "Service Configuration"
3. Sélectionnez ou créez la configuration pour "PayPal"
4. Remplissez les champs:
   - **Service Type**: `paypal`
   - **Is Active**: Cochez pour activer
   - **PayPal Mode**: `sandbox` (test) ou `live` (production)
   - **PayPal Client ID**: Votre Client ID depuis PayPal Dashboard
   - **PayPal Client Secret**: Votre Secret depuis PayPal Dashboard
   - **PayPal Webhook ID**: (Optionnel, pour les webhooks)

### 3. Alternativement: Configuration via Database Seeder

Vous pouvez aussi créer la configuration via un seeder:

```php
use App\Models\ServiceConfiguration;

ServiceConfiguration::create([
    'service_type' => 'paypal',
    'is_active' => true,
    'paypal_mode' => 'sandbox', // ou 'live' pour production
    'paypal_client_id' => 'YOUR_CLIENT_ID',
    'paypal_client_secret' => 'YOUR_CLIENT_SECRET',
    'paypal_webhook_id' => null, // Optionnel
]);
```

## Endpoints API

### 1. Déposer de l'argent avec PayPal

**Endpoint**: `POST /api/wallet/deposit`

**Headers**:
```
Authorization: Bearer {token}
Content-Type: application/json
```

**Request Body**:
```json
{
  "amount": 50.00,
  "payment_method": "paypal"
}
```

**Response Success**:
```json
{
  "success": true,
  "message": "PayPal order created. Please complete payment.",
  "data": {
    "payment": {
      "id": 123,
      "amount": 50.00,
      "status": "pending",
      "provider": "paypal"
    },
    "approval_url": "https://www.sandbox.paypal.com/checkoutnow?token=...",
    "order_id": "5TH65329EV123",
    "status": "pending",
    "payment_method": "paypal"
  }
}
```

**Étapes pour le client**:
1. Appeler l'endpoint `/api/wallet/deposit` avec `payment_method: "paypal"`
2. Récupérer l'`approval_url` depuis la réponse
3. Ouvrir l'`approval_url` dans un navigateur web (WebView sur mobile)
4. L'utilisateur complète le paiement sur PayPal
5. PayPal redirige vers `/api/payments/paypal/success?token={order_id}`
6. Le backend capture automatiquement le paiement et crédite le portefeuille

### 2. Vérifier le statut d'un ordre PayPal

**Endpoint**: `GET /api/payments/paypal/status/{orderId}`

**Headers**:
```
Authorization: Bearer {token}
```

**Response**:
```json
{
  "success": true,
  "data": {
    "payment": {
      "id": 123,
      "status": "completed",
      "amount": 50.00
    },
    "paypal_status": "COMPLETED"
  }
}
```

### 3. Callbacks PayPal

Ces routes sont appelées automatiquement par PayPal (pas besoin de les appeler manuellement):

- **Success**: `GET /api/payments/paypal/success?token={order_id}`
- **Cancel**: `GET /api/payments/paypal/cancel?token={order_id}`

## Méthodes de Paiement Supportées

L'endpoint `/api/wallet/deposit` accepte maintenant les méthodes suivantes:

- `mtn_money`: Mobile Money MTN (via FreeMoPay)
- `orange_money`: Orange Money (via FreeMoPay)
- `paypal`: PayPal
- `credit_card`: Carte de crédit (via PayPal)
- `debit_card`: Carte de débit (via PayPal)

**Note**: Les paiements par carte (credit_card, debit_card) passent par PayPal en arrière-plan.

## Flow de Paiement PayPal

```
1. Client: POST /api/wallet/deposit {amount: 50, payment_method: "paypal"}
2. Backend: Crée un ordre PayPal
3. Backend: Retourne approval_url
4. Client: Ouvre approval_url dans WebView
5. Utilisateur: Complète le paiement sur PayPal
6. PayPal: Redirige vers /api/payments/paypal/success?token=ORDER_ID
7. Backend: Capture le paiement
8. Backend: Crédite le portefeuille
9. Client: Poll /api/payments/paypal/status/{orderId} ou reçoit callback
```

## Sécurité

- Les credentials PayPal sont stockés en base de données de manière sécurisée
- Les tokens d'accès PayPal sont mis en cache pendant 50 minutes
- Toutes les transactions sont loggées
- La validation des signatures PayPal peut être ajoutée via webhook_id

## Tester en Mode Sandbox

1. Utilisez les credentials Sandbox de PayPal
2. Créez un compte acheteur sandbox sur https://developer.paypal.com/
3. Utilisez ce compte pour tester les paiements

## Conversion de Devises

- Le backend utilise USD pour PayPal
- Vous pouvez adapter le code pour utiliser d'autres devises
- PayPal gère automatiquement la conversion si nécessaire

## Logs

Tous les paiements PayPal sont loggés avec des informations détaillées:

```
storage/logs/laravel.log
```

Cherchez les tags:
- `[PayPal Service]`
- `[Wallet Deposit]`
- `[PayPal]`

## Support

Pour toute question ou problème:
- Consultez la documentation PayPal: https://developer.paypal.com/docs/
- Vérifiez les logs Laravel
- Testez d'abord en mode sandbox

## Migration vers Production

1. Créez des credentials "Live" sur PayPal
2. Mettez à jour la configuration dans Filament Admin
3. Changez `paypal_mode` de `sandbox` à `live`
4. Testez avec de petits montants
5. Vérifiez que les webhooks fonctionnent correctement
