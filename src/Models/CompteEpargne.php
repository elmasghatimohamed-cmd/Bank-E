<?php

namespace Src\Models;
use DateTime;
use InvalidArgumentException;

class CompteEpargne extends Compte
{
    private float $tauxInteret;

    public function __construct(
        string $numeroCompte,
        float $solde,
        int $clientId,
        float $tauxInteret,
        ?int $id = null,
        ?DateTime $dateCreation = null
    ) {
        parent::__construct($numeroCompte, $solde, $clientId, $id, $dateCreation);
        $this->setTauxInteret($tauxInteret);
    }

    public static function createFromArray(array $data): self
    {
        return new self(
            $data['numero_compte'],
            (float) $data['solde'],
            (int) $data['client_id'],
            (float) $data['taux_interet'],
            $data['id'] ?? null,
            isset($data['date_creation']) ? new DateTime($data['date_creation']) : null
        );
    }

    public function getType(): string
    {
        return 'epargne';
    }

    public function getTauxInteret(): float
    {
        return $this->tauxInteret;
    }

    private function setTauxInteret(float $tauxInteret): void
    {
        if ($tauxInteret < 0 || $tauxInteret > 1) {
            throw new InvalidArgumentException(
                "Le taux d'interet doit etre entre 0 et 1"
            );
        }

        $this->tauxInteret = round($tauxInteret, 4);
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'numero_compte' => $this->numeroCompte,
            'solde' => $this->solde,
            'date_creation' => $this->dateCreation->format('Y-m-d H:i:s'),
            'client_id' => $this->clientId,
            'type' => $this->getType(),
            'taux_interet' => $this->tauxInteret
        ];
    }
    public function calculerInterets(): float
    {
        return round($this->solde * $this->tauxInteret, 2);
    }
    public function appliquerInterets(): void
    {
        $interets = $this->calculerInterets();
        $this->solde = round($this->solde + $interets, 2);
    }
}