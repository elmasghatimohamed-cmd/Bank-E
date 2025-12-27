<?php

namespace Src\Models;

use DateTime;
use InvalidArgumentException;

class Transaction
{
    private ?int $id;
    private int $compteId;
    private string $type;
    private float $montant;
    private DateTime $dateTransaction;

    public function __construct(
        int $compteId,
        string $type,
        float $montant,
        ?int $id = null,
        ?DateTime $dateTransaction = null
    ) {
        $this->setCompteId($compteId);
        $this->setType($type);
        $this->setMontant($montant);

        $this->id = $id;
        $this->dateTransaction = $dateTransaction ?? new DateTime();
    }

    private function setCompteId(int $id): void
    {
        if ($id < 1) {
            throw new InvalidArgumentException("ID compte invalide");
        }
        $this->compteId = $id;
    }

    private function setType(string $type): void
    {
        $typesAutorises = ['depot', 'retrait'];

        if (!in_array($type, $typesAutorises)) {
            throw new InvalidArgumentException("Type de transaction invalide");
        }

        $this->type = $type;
    }

    private function setMontant(float $montant): void
    {
        if ($montant <= 0) {
            throw new InvalidArgumentException("Le montant doit être positif");
        }

        $this->montant = round($montant, 2);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCompteId(): int
    {
        return $this->compteId;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getMontant(): float
    {
        return $this->montant;
    }

    public function getDateTransaction(): DateTime
    {
        return $this->dateTransaction;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'compte_id' => $this->compteId,
            'type' => $this->type,
            'montant' => $this->montant,
            'date_transaction' => $this->dateTransaction->format('Y-m-d H:i:s')
        ];
    }
}
