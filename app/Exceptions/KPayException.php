<?php

namespace App\Exceptions;

use Exception;
use Throwable;

/**
 * Exception métier levée par KPayService.
 *
 * Elle porte le code HTTP renvoyé par KPay ainsi que le corps de la réponse
 * afin que l'appelant puisse produire un message clair pour l'utilisateur.
 */
class KPayException extends Exception
{
    /**
     * Code HTTP renvoyé par KPay (0 en cas d'erreur réseau).
     */
    protected int $statusCode;

    /**
     * Corps de la réponse KPay (décodé), ou informations de contexte.
     *
     * @var array<string, mixed>
     */
    protected array $context;

    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        string $message,
        int $statusCode = 0,
        array $context = [],
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $statusCode, $previous);

        $this->statusCode = $statusCode;
        $this->context = $context;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * @return array<string, mixed>
     */
    public function getContext(): array
    {
        return $this->context;
    }

    /**
     * Message destiné à l'utilisateur final, en français.
     */
    public function userMessage(): string
    {
        return match (true) {
            $this->statusCode === 401 => "L'accès au service de paiement a été refusé. Veuillez contacter le support.",
            $this->statusCode === 403 => "Cette opération de paiement n'est pas autorisée.",
            $this->statusCode === 404 => "La transaction demandée est introuvable.",
            $this->statusCode === 409 => "Une transaction identique est déjà en cours. Veuillez réessayer dans quelques instants.",
            $this->statusCode === 422 => "Le solde disponible ne permet pas d'effectuer cette opération.",
            $this->statusCode === 429 => "Le service de paiement est temporairement saturé. Veuillez réessayer dans quelques instants.",
            $this->statusCode >= 500 => "Le service de paiement est momentanément indisponible. Veuillez réessayer.",
            default => $this->getMessage(),
        };
    }
}
