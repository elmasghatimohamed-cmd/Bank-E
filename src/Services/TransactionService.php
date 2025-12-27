<?php

namespace Src\Services;

use Exception;
use InvalidArgumentException;
use Src\Models\Transaction;
use Src\Models\Compte;
use Src\Models\CompteCourant;
use Src\Models\CompteEpargne;
use Src\Repositories\TransactionRepository;
use Src\Repositories\CompteRepository;
use Src\Exceptions\DatabaseException;

class TransactionService
{
    private TransactionRepository $transactionRepository;
    private CompteRepository $compteRepository;
    private const FRAIS_DEPOT_COMPTE_COURANT = 1.0;
    private const DECOUVERT_MAX_COMPTE_COURANT = -500.0;

    public function __construct(
        TransactionRepository $transactionRepository,
        CompteRepository $compteRepository
    ) {
        $this->transactionRepository = $transactionRepository;
        $this->compteRepository = $compteRepository;
    }

    public function effectuerDepot(int $compteId, float $montant): array
    {
        if ($montant <= 0) {
            throw new InvalidArgumentException("Le montant du dépôt doit être positif");
        }

        $compte = $this->compteRepository->findById($compteId);
        if (!$compte) {
            throw new InvalidArgumentException("Compte non trouvé");
        }

        $montantInitial = $compte->getSolde();
        $fraisAppliques = 0.0;
        $montantCredite = $montant;

        try {
            if ($compte instanceof CompteCourant) {
                $fraisAppliques = self::FRAIS_DEPOT_COMPTE_COURANT;
                $montantCredite = $montant - $fraisAppliques;

                if ($montantCredite <= 0) {
                    throw new InvalidArgumentException(
                        "Le montant du dépôt doit être supérieur aux frais de " .
                        self::FRAIS_DEPOT_COMPTE_COURANT . "$"
                    );
                }
            }
            $compte->crediter($montant);

            if (!$this->compteRepository->save($compte)) {
                throw new Exception("Erreur lors de la mise à jour du solde");
            }

            $transaction = new Transaction($compteId, 'depot', $montant);
            $transactionId = $this->transactionRepository->create($transaction);

            return [
                'success' => true,
                'transaction_id' => $transactionId,
                'compte_id' => $compteId,
                'type_compte' => $compte->getType(),
                'montant_depose' => $montant,
                'frais_appliques' => $fraisAppliques,
                'montant_credite' => $montantCredite,
                'solde_avant' => $montantInitial,
                'solde_apres' => $compte->getSolde(),
                'date_transaction' => $transaction->getDateTransaction()->format('Y-m-d H:i:s'),
                'message' => 'Dépôt effectué avec succès'
            ];
        } catch (InvalidArgumentException $e) {
            throw $e;
        } catch (Exception $e) {
            throw new Exception("Erreur lors du dépôt: " . $e->getMessage());
        }
    }
    public function effectuerRetrait(int $compteId, float $montant): array
    {
        if ($montant <= 0) {
            throw new InvalidArgumentException("Le montant du retrait doit être positif");
        }

        $compte = $this->compteRepository->findById($compteId);
        if (!$compte) {
            throw new InvalidArgumentException("Compte non trouvé");
        }

        $montantInitial = $compte->getSolde();
        $soldeApresRetrait = $montantInitial - $montant;

        if ($compte instanceof CompteCourant) {
            if ($soldeApresRetrait < self::DECOUVERT_MAX_COMPTE_COURANT) {
                throw new InvalidArgumentException(
                    sprintf(
                        "Retrait refusé : le découvert autorisé est de %.2f$. Solde actuel : %.2f$, montant demandé : %.2f$",
                        abs(self::DECOUVERT_MAX_COMPTE_COURANT),
                        $montantInitial,
                        $montant
                    )
                );
            }
        } elseif ($compte instanceof CompteEpargne) {
            if ($montant > $montantInitial) {
                throw new InvalidArgumentException(
                    sprintf(
                        "Retrait refusé : solde insuffisant. Solde actuel : %.2f$, montant demandé : %.2f$",
                        $montantInitial,
                        $montant
                    )
                );
            }
        }

        try {
            $compte->debiter($montant);

            if (!$this->compteRepository->save($compte)) {
                throw new Exception("Erreur lors de la mise à jour du solde");
            }

            $transaction = new Transaction($compteId, 'retrait', $montant);
            $transactionId = $this->transactionRepository->create($transaction);

            return [
                'success' => true,
                'transaction_id' => $transactionId,
                'compte_id' => $compteId,
                'type_compte' => $compte->getType(),
                'montant_retire' => $montant,
                'solde_avant' => $montantInitial,
                'solde_apres' => $compte->getSolde(),
                'en_decouvert' => $compte->getSolde() < 0,
                'date_transaction' => $transaction->getDateTransaction()->format('Y-m-d H:i:s'),
                'message' => 'Retrait effectué avec succès'
            ];
        } catch (InvalidArgumentException $e) {
            throw $e;
        } catch (Exception $e) {
            throw new Exception("Erreur lors du retrait: " . $e->getMessage());
        }
    }
    public function consulterHistorique(int $compteId, ?int $limit = null): array
    {
        $compte = $this->compteRepository->findById($compteId);
        if (!$compte) {
            throw new InvalidArgumentException("Compte non trouvé");
        }

        try {
            $transactions = $this->transactionRepository->findByCompteId($compteId, $limit);
            $totalTransactions = $this->transactionRepository->countByCompteId($compteId);

            $totalDepots = 0.0;
            $totalRetraits = 0.0;
            $nombreDepots = 0;
            $nombreRetraits = 0;

            $transactionsArray = [];
            foreach ($transactions as $transaction) {
                $transactionsArray[] = $transaction->toArray();

                if ($transaction->getType() === 'depot') {
                    $totalDepots += $transaction->getMontant();
                    $nombreDepots++;
                } else {
                    $totalRetraits += $transaction->getMontant();
                    $nombreRetraits++;
                }
            }

            return [
                'compte' => [
                    'id' => $compte->getId(),
                    'numero_compte' => $compte->getNumeroCompte(),
                    'type' => $compte->getType(),
                    'solde_actuel' => $compte->getSolde()
                ],
                'transactions' => $transactionsArray,
                'statistiques' => [
                    'total_transactions' => $totalTransactions,
                    'transactions_affichees' => count($transactions),
                    'nombre_depots' => $nombreDepots,
                    'nombre_retraits' => $nombreRetraits,
                    'total_depots' => round($totalDepots, 2),
                    'total_retraits' => round($totalRetraits, 2),
                    'solde_net' => round($totalDepots - $totalRetraits, 2)
                ]
            ];
        } catch (DatabaseException $e) {
            throw $e;
        }
    }
    public function getTransaction(int $transactionId): Transaction
    {
        $transaction = $this->transactionRepository->findById($transactionId);

        if (!$transaction) {
            throw new InvalidArgumentException("Transaction non trouvée");
        }

        return $transaction;
    }
    public function getToutesLesTransactions(?int $limit = null): array
    {
        try {
            $transactions = $this->transactionRepository->findAll($limit);

            return array_map(
                fn(Transaction $transaction) => $transaction->toArray(),
                $transactions
            );
        } catch (DatabaseException $e) {
            throw $e;
        }
    }
    public function getTransactionsParType(int $compteId, string $type, ?int $limit = null): array
    {
        if (!in_array($type, ['depot', 'retrait'])) {
            throw new InvalidArgumentException("Type de transaction invalide");
        }

        $compte = $this->compteRepository->findById($compteId);
        if (!$compte) {
            throw new InvalidArgumentException("Compte non trouvé");
        }

        try {
            $transactions = $this->transactionRepository->findByCompteIdAndType($compteId, $type, $limit);

            return array_map(
                fn(Transaction $transaction) => $transaction->toArray(),
                $transactions
            );
        } catch (DatabaseException $e) {
            throw $e;
        }
    }
}