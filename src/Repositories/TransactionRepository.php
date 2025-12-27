<?php

namespace Src\Repositories;

use PDO;
use PDOException;
use Src\Models\Transaction;
use Src\Exceptions\DatabaseException;

class TransactionRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }
    public function create(Transaction $transaction): int
    {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO transactions (compte_id, type, montant, date_transaction)
                VALUES (:compte_id, :type, :montant, :date_transaction)
            ");

            $stmt->execute([
                ':compte_id' => $transaction->getCompteId(),
                ':type' => $transaction->getType(),
                ':montant' => $transaction->getMontant(),
                ':date_transaction' => $transaction->getDateTransaction()->format('Y-m-d H:i:s')
            ]);

            return (int) $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            throw new DatabaseException("Erreur lors de la création de la transaction: " . $e->getMessage());
        }
    }
    public function findById(int $id): ?Transaction
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT id, compte_id, type, montant, date_transaction 
                FROM transactions 
                WHERE id = :id
            ");
            $stmt->execute([':id' => $id]);

            $data = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$data) {
                return null;
            }

            return new Transaction(
                (int) $data['compte_id'],
                $data['type'],
                (float) $data['montant'],
                (int) $data['id'],
                new \DateTime($data['date_transaction'])
            );
        } catch (PDOException $e) {
            throw new DatabaseException("Erreur lors de la récupération de la transaction: " . $e->getMessage());
        }
    }
    public function findByCompteId(int $compteId, ?int $limit = null): array
    {
        try {
            $sql = "
                SELECT id, compte_id, type, montant, date_transaction 
                FROM transactions 
                WHERE compte_id = :compte_id 
                ORDER BY date_transaction DESC, id DESC
            ";

            if ($limit !== null && $limit > 0) {
                $sql .= " LIMIT :limit";
            }

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':compte_id', $compteId, PDO::PARAM_INT);

            if ($limit !== null && $limit > 0) {
                $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            }

            $stmt->execute();

            $transactions = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $transactions[] = new Transaction(
                    (int) $row['compte_id'],
                    $row['type'],
                    (float) $row['montant'],
                    (int) $row['id'],
                    new \DateTime($row['date_transaction'])
                );
            }

            return $transactions;
        } catch (PDOException $e) {
            throw new DatabaseException("Erreur lors de la récupération des transactions: " . $e->getMessage());
        }
    }
    public function findAll(?int $limit = null): array
    {
        try {
            $sql = "
                SELECT id, compte_id, type, montant, date_transaction 
                FROM transactions 
                ORDER BY date_transaction DESC, id DESC
            ";

            if ($limit !== null && $limit > 0) {
                $sql .= " LIMIT :limit";
            }

            $stmt = $this->pdo->prepare($sql);

            if ($limit !== null && $limit > 0) {
                $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            }

            $stmt->execute();

            $transactions = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $transactions[] = new Transaction(
                    (int) $row['compte_id'],
                    $row['type'],
                    (float) $row['montant'],
                    (int) $row['id'],
                    new \DateTime($row['date_transaction'])
                );
            }

            return $transactions;
        } catch (PDOException $e) {
            throw new DatabaseException("Erreur lors de la récupération des transactions: " . $e->getMessage());
        }
    }
    public function countByCompteId(int $compteId): int
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) FROM transactions WHERE compte_id = :compte_id
            ");
            $stmt->execute([':compte_id' => $compteId]);

            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            throw new DatabaseException("Erreur lors du comptage des transactions: " . $e->getMessage());
        }
    }
    public function findByCompteIdAndType(int $compteId, string $type, ?int $limit = null): array
    {
        try {
            $sql = "
                SELECT id, compte_id, type, montant, date_transaction 
                FROM transactions 
                WHERE compte_id = :compte_id AND type = :type
                ORDER BY date_transaction DESC, id DESC
            ";

            if ($limit !== null && $limit > 0) {
                $sql .= " LIMIT :limit";
            }

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':compte_id', $compteId, PDO::PARAM_INT);
            $stmt->bindValue(':type', $type, PDO::PARAM_STR);

            if ($limit !== null && $limit > 0) {
                $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            }

            $stmt->execute();

            $transactions = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $transactions[] = new Transaction(
                    (int) $row['compte_id'],
                    $row['type'],
                    (float) $row['montant'],
                    (int) $row['id'],
                    new \DateTime($row['date_transaction'])
                );
            }

            return $transactions;
        } catch (PDOException $e) {
            throw new DatabaseException("Erreur lors de la récupération des transactions par type: " . $e->getMessage());
        }
    }
    public function deleteByCompteId(int $compteId): int
    {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM transactions WHERE compte_id = :compte_id");
            $stmt->execute([':compte_id' => $compteId]);

            return $stmt->rowCount();
        } catch (PDOException $e) {
            throw new DatabaseException("Erreur lors de la suppression des transactions: " . $e->getMessage());
        }
    }
}