<?php

namespace Src\Models;
use DateTime;
use InvalidArgumentException;

class CompteCourant extends Compte
{
    private float $fraisDepot;

    public function __construct(
        string $numeroCompte,
        float $solde,
        int $clientId,
        float $fraisDepot,
        ?int $id = null,
        ?DateTime $dateCreation = null
    ) {
        parent::__construct($numeroCompte, $solde, $clientId, $id, $dateCreation);
        $this->setFraisDepot($fraisDepot);
    }

    public static function createFromArray(array $data): self
    {
        return new self(
            $data['numero_compte'],
            (float) $data['solde'],
            (int) $data['client_id'],
            (float) $data['frais_depot'],
            $data['id'] ?? null,
            isset($data['date_creation']) ? new DateTime($data['date_creation']) : null
        );
    }

    public function getType(): string
    {
        return 'courant';
    }

    public function getFraisDepot(): float
    {
        return $this->fraisDepot;
    }

    private function setFraisDepot(float $fraisDepot): void
    {
        if ($fraisDepot < 0) {
            throw new InvalidArgumentException("Les frais de depot ne peuvent pas etre negatifs");
        }

        $this->fraisDepot = round($fraisDepot, 2);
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
            'frais_depot' => $this->fraisDepot
        ];
    }
    public function crediter(float $montant): void
    {
        if ($montant <= 0) {
            throw new InvalidArgumentException("Le montant doit etre positif");
        }
        $montantNet = round($montant - $this->fraisDepot, 2);

        if ($montantNet <= 0) {
            throw new InvalidArgumentException("Le montant apres frais doit etre positif");
        }

        $this->solde = round($this->solde + $montantNet, 2);
    }
}
