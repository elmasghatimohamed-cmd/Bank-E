<?php

namespace Src\Repositories;

use PDO;
use Src\Models\Compte;
use Src\Models\CompteCourant;
use Src\Models\CompteEpargne;
use DateTime;

class CompteRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findAll(): array
    {
        $stmt = $this->pdo->query("
            SELECT * FROM comptes ORDER BY date_creation DESC
        ");

        $comptes = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $comptes[] = Compte::fromArray($row);
        }

        return $comptes;
    }

    public function findById(int $id): ?Compte
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM comptes WHERE id = :id
        ");
        $stmt->execute(['id' => $id]);

        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        return $data ? Compte::fromArray($data) : null;
    }

    public function findByNumeroCompte(string $numeroCompte): ?Compte
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM comptes WHERE numero_compte = :numero_compte
        ");
        $stmt->execute(['numero_compte' => $numeroCompte]);

        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        return $data ? Compte::fromArray($data) : null;
    }

    public function findByClientId(int $clientId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM comptes WHERE client_id = :client_id ORDER BY date_creation DESC
        ");
        $stmt->execute(['client_id' => $clientId]);

        $comptes = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $comptes[] = Compte::fromArray($row);
        }

        return $comptes;
    }

    public function save(Compte $compte): bool
    {
        if ($compte->getId() === null) {
            return $this->insert($compte);
        }

        return $this->update($compte);
    }

    private function insert(Compte $compte): bool
    {
        $data = $compte->toArray();

        if ($compte instanceof CompteCourant) {
            $sql = "
                INSERT INTO comptes (numero_compte, solde, date_creation, client_id, type, frais_depot)
                VALUES (:numero_compte, :solde, :date_creation, :client_id, :type, :frais_depot)
            ";
        } else {
            $sql = "
                INSERT INTO comptes (numero_compte, solde, date_creation, client_id, type, taux_interet)
                VALUES (:numero_compte, :solde, :date_creation, :client_id, :type, :taux_interet)
            ";
        }

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            'numero_compte' => $data['numero_compte'],
            'solde' => $data['solde'],
            'date_creation' => $data['date_creation'],
            'client_id' => $data['client_id'],
            'type' => $data['type'],
            $compte instanceof CompteCourant ? 'frais_depot' : 'taux_interet' =>
                $compte instanceof CompteCourant ? $data['frais_depot'] : $data['taux_interet']
        ]);
    }

    private function update(Compte $compte): bool
    {
        $data = $compte->toArray();

        if ($compte instanceof CompteCourant) {
            $sql = "
                UPDATE comptes 
                SET solde = :solde, frais_depot = :frais_depot
                WHERE id = :id
            ";
            $params = [
                'id' => $data['id'],
                'solde' => $data['solde'],
                'frais_depot' => $data['frais_depot']
            ];
        } else {
            $sql = "
                UPDATE comptes 
                SET solde = :solde, taux_interet = :taux_interet
                WHERE id = :id
            ";
            $params = [
                'id' => $data['id'],
                'solde' => $data['solde'],
                'taux_interet' => $data['taux_interet']
            ];
        }

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM comptes WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    public function existsByNumeroCompte(string $numeroCompte): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM comptes WHERE numero_compte = :numero_compte
        ");
        $stmt->execute(['numero_compte' => $numeroCompte]);

        return $stmt->fetchColumn() > 0;
    }

    public function countByClientId(int $clientId): int
    {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM comptes WHERE client_id = :client_id
        ");
        $stmt->execute(['client_id' => $clientId]);

        return (int) $stmt->fetchColumn();
    }

    public function findComptesEpargne(): array
    {
        $stmt = $this->pdo->query("
            SELECT * FROM comptes WHERE type = 'epargne' ORDER BY date_creation DESC
        ");

        $comptes = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $comptes[] = CompteEpargne::createFromArray($row);
        }

        return $comptes;
    }
}