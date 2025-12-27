<?php

namespace Src\Models;

use DateTime;
use InvalidArgumentException;
abstract class Compte
{
    protected ?int $id;
    protected string $numeroCompte;
    protected float $solde;
    protected DateTime $dateCreation;
    protected int $clientId;

    public function __construct(
        string $numeroCompte,
        float $solde,
        int $clientId,
        ?int $id = null,
        ?DateTime $dateCreation = null
    ) {
        $this->setNumeroCompte($numeroCompte);
        $this->setSolde($solde);
        $this->setClientId($clientId);
        $this->dateCreation = $dateCreation ?? new DateTime();
    }
    abstract public function getType(): string;
    abstract public function toArray(): array;
    public static function fromArray(array $data): self
    {
        if (isset($data['taux_interet'])) {
            return CompteEpargne::createFromArray($data);
        } elseif (isset($data['frais_depot'])) {
            return CompteCourant::createFromArray($data);
        }

        throw new InvalidArgumentException("Type de compte non determine");
    }
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumeroCompte(): string
    {
        return $this->numeroCompte;
    }

    public function getSolde(): float
    {
        return $this->solde;
    }

    public function getClientId(): int
    {
        return $this->clientId;
    }

    public function getDateCreation(): DateTime
    {
        return $this->dateCreation;
    }
    protected function setNumeroCompte(string $numeroCompte): void
    {
        $numeroCompte = trim($numeroCompte);

        if (empty($numeroCompte)) {
            throw new InvalidArgumentException("Le numero de compte ne peut pas etre vide");
        }
        if (!preg_match('/^[A-Z]{2}\d{8,12}$/', $numeroCompte)) {
            throw new InvalidArgumentException(
                "Format de numero de compte invalide (attendu: 2 lettres + 8-12 chiffres)"
            );
        }

        $this->numeroCompte = strtoupper($numeroCompte);
    }

    protected function setSolde(float $solde): void
    {
        if ($solde < 0) {
            throw new InvalidArgumentException("Le solde ne peut pas etre negatif");
        }

        $this->solde = round($solde, 2);
    }

    protected function setClientId(int $clientId): void
    {
        if ($clientId < 1) {
            throw new InvalidArgumentException("ID client invalide");
        }
        $this->clientId = $clientId;
    }
    public function peutEtreSupprime(): bool
    {
        return $this->solde == 0;
    }
    public function crediter(float $montant): void
    {
        if ($montant <= 0) {
            throw new InvalidArgumentException("Le montant doit etre positif");
        }

        $this->solde = $this->solde + $montant;
    }
    public function debiter(float $montant): void
    {
        if ($montant <= 0) {
            throw new InvalidArgumentException("Le montant doit etre positif");
        }

        if ($montant > $this->solde) {
            throw new InvalidArgumentException("Solde insuffisant");
        }

        $this->solde = round($this->solde - $montant, 2);
    }
}