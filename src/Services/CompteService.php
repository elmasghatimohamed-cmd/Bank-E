<?php

namespace Src\Services;

use Exception;
use InvalidArgumentException;
use Src\Models\Compte;
use Src\Models\CompteCourant;
use Src\Models\CompteEpargne;
use Src\Repositories\CompteRepository;

class CompteService
{
    private CompteRepository $compteRepository;

    public function __construct(CompteRepository $compteRepository)
    {
        $this->compteRepository = $compteRepository;
    }

    public function creerCompteCourant(
        string $numeroCompte,
        float $soldeInitial,
        int $clientId,
        float $fraisDepot
    ): CompteCourant {
        if ($this->compteRepository->existsByNumeroCompte($numeroCompte)) {
            throw new InvalidArgumentException("Ce numero de compte existe deja");
        }

        $compte = new CompteCourant(
            $numeroCompte,
            $soldeInitial,
            $clientId,
            $fraisDepot
        );

        if (!$this->compteRepository->save($compte)) {
            throw new Exception("Erreur lors de la creation du compte courant");
        }

        return $compte;
    }

    public function creerCompteEpargne(
        string $numeroCompte,
        float $soldeInitial,
        int $clientId,
        float $tauxInteret
    ): CompteEpargne {
        if ($this->compteRepository->existsByNumeroCompte($numeroCompte)) {
            throw new InvalidArgumentException("Ce numero de compte existe deja");
        }

        $compte = new CompteEpargne(
            $numeroCompte,
            $soldeInitial,
            $clientId,
            $tauxInteret
        );

        if (!$this->compteRepository->save($compte)) {
            throw new Exception("Erreur lors de la creation du compte epargne");
        }

        return $compte;
    }

    public function getCompte(int $id): Compte
    {
        $compte = $this->compteRepository->findById($id);

        if (!$compte) {
            throw new InvalidArgumentException("Compte non trouve");
        }

        return $compte;
    }

    public function getCompteByNumero(string $numeroCompte): Compte
    {
        $compte = $this->compteRepository->findByNumeroCompte($numeroCompte);

        if (!$compte) {
            throw new InvalidArgumentException("Compte non trouve");
        }

        return $compte;
    }

    public function getComptesClient(int $clientId): array
    {
        return $this->compteRepository->findByClientId($clientId);
    }

    public function getTousLesComptes(): array
    {
        return $this->compteRepository->findAll();
    }

    public function crediter(int $compteId, float $montant): void
    {
        $compte = $this->getCompte($compteId);

        $compte->crediter($montant);

        if (!$this->compteRepository->save($compte)) {
            throw new Exception("Erreur lors du credit du compte");
        }
    }

    public function debiter(int $compteId, float $montant): void
    {
        $compte = $this->getCompte($compteId);

        $compte->debiter($montant);

        if (!$this->compteRepository->save($compte)) {
            throw new Exception("Erreur lors du debit du compte");
        }
    }

    public function effectuerVirement(
        int $compteSourceId,
        int $compteDestinationId,
        float $montant
    ): void {
        if ($compteSourceId === $compteDestinationId) {
            throw new InvalidArgumentException("Impossible de faire un virement vers le meme compte");
        }

        $compteSource = $this->getCompte($compteSourceId);
        $compteDestination = $this->getCompte($compteDestinationId);

        $compteSource->debiter($montant);
        $compteDestination->crediter($montant);

        if (
            !$this->compteRepository->save($compteSource) ||
            !$this->compteRepository->save($compteDestination)
        ) {
            throw new Exception("Erreur lors du virement");
        }
    }

    public function supprimerCompte(int $compteId): void
    {
        $compte = $this->getCompte($compteId);

        if (!$compte->peutEtreSupprime()) {
            throw new InvalidArgumentException(
                "Le compte ne peut pas etre supprime car son solde n'est pas nul"
            );
        }

        if (!$this->compteRepository->delete($compteId)) {
            throw new Exception("Erreur lors de la suppression du compte");
        }
    }

    public function appliquerInteretsSurComptesEpargne(): array
    {
        $comptesEpargne = $this->compteRepository->findComptesEpargne();
        $resultats = [];

        foreach ($comptesEpargne as $compte) {
            $interetsCalcules = $compte->calculerInterets();
            $compte->appliquerInterets();

            if ($this->compteRepository->save($compte)) {
                $resultats[] = [
                    'compte_id' => $compte->getId(),
                    'numero_compte' => $compte->getNumeroCompte(),
                    'interets' => $interetsCalcules,
                    'nouveau_solde' => $compte->getSolde()
                ];
            }
        }

        return $resultats;
    }

    public function getSoldeTotal(int $clientId): float
    {
        $comptes = $this->getComptesClient($clientId);
        $total = 0;

        foreach ($comptes as $compte) {
            $total += $compte->getSolde();
        }

        return round($total, 2);
    }

    public function getNombreComptes(int $clientId): int
    {
        return $this->compteRepository->countByClientId($clientId);
    }
}