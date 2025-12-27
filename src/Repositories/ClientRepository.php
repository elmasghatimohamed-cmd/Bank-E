<?php

namespace Src\Repositories;

use Src\Models\Client;
use Src\Exceptions\ClientNotFoundException;
use Src\Exceptions\DuplicateEmailException;
use Src\Exceptions\DatabaseException;
use PDO;
use PDOException;
class ClientRepository
{
    private PDO $db;
    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }
    public function findById(int $id): Client
    {
        try {
            $stmt = $this->db->prepare("
                SELECT id, nom, prenom, email, telephone, date_inscription FROM client WHERE id = :id");
            $stmt->bindValue(":id", $id, PDO::PARAM_INT);
            $stmt->execute();

            $data = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$data) {
                throw new ClientNotFoundException("Client avec l'ID $id non trouvé");
            }
            return Client::fromArray($data);
        } catch (PDOException $e) {
            throw new DatabaseException("Erreur lors de la récupération du client: " . $e->getMessage());
        }
    }
    public function findByEmail(string $email): ?Client
    {
        try {
            $stmt = $this->db->prepare("
                SELECT id, nom, prenom, email, telephone, date_inscription FROM client WHERE email = :email");
            $stmt->execute([':email' => strtolower($email)]);

            $data = $stmt->fetch(PDO::FETCH_ASSOC);

            return $data ? Client::fromArray($data) : null;
        } catch (PDOException $e) {
            throw new DatabaseException("Erreur lors de la recherche par email: " . $e->getMessage());
        }
    }
    public function findAll(): array
    {
        try {
            $countStmt = $this->db->query("SELECT COUNT(*) FROM client");
            $total = (int) $countStmt->fetchColumn();

            $stmt = $this->db->query("
            SELECT id, nom, prenom, email, telephone, date_inscription FROM client ORDER BY date_inscription DESC, id DESC");

            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $clients = array_map(fn($row) => Client::fromArray($row), $rows);

            return [
                'data' => $clients,
                'total' => $total,
            ];
        } catch (PDOException $e) {
            throw new DatabaseException("Erreur lors de la récupération des clients: " . $e->getMessage());
        }
    }
    public function create(Client $client): int
    {
        try {
            if ($this->findByEmail($client->getEmail()) !== null) {
                throw new DuplicateEmailException("Un client avec cet email existe déjà");
            }

            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                INSERT INTO client (nom, prenom, email, telephone, date_inscription) VALUES (:nom, :prenom, :email, :telephone, :date_inscription)");

            $stmt->execute([
                ':nom' => $client->getNom(),
                ':prenom' => $client->getPrenom(),
                ':email' => $client->getEmail(),
                ':telephone' => $client->getTelephone(),
                ':date_inscription' => $client->getDateInscription()->format('Y-m-d H:i:s')
            ]);

            $id = (int) $this->db->lastInsertId();
            $this->db->commit();

            return $id;
        } catch (DuplicateEmailException $e) {
            $this->db->rollBack();
            throw $e;
        } catch (PDOException $e) {
            $this->db->rollBack();
            throw new DatabaseException("Erreur lors de la création du client: " . $e->getMessage());
        }
    }
    public function update(Client $client): bool
    {
        try {
            $this->findById($client->getId());

            $existingClient = $this->findByEmail($client->getEmail());
            if ($existingClient && $existingClient->getId() !== $client->getId()) {
                throw new DuplicateEmailException("Un autre client utilise déjà cet email");
            }
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                UPDATE client SET nom = :nom, prenom = :prenom, email = :email, telephone = :telephone WHERE id = :id");

            $stmt->execute([
                ':nom' => $client->getNom(),
                ':prenom' => $client->getPrenom(),
                ':email' => $client->getEmail(),
                ':telephone' => $client->getTelephone(),
                ':id' => $client->getId()
            ]);

            $this->db->commit();

            return $stmt->rowCount() > 0;
        } catch (ClientNotFoundException | DuplicateEmailException $e) {
            $this->db->rollBack();
            throw $e;
        } catch (PDOException $e) {
            $this->db->rollBack();
            throw new DatabaseException("Erreur lors de la mise a jour: " . $e->getMessage());
        }
    }
    public function delete(int $id): bool
    {
        try {
            $this->findById($id);

            $this->db->beginTransaction();

            $stmt = $this->db->prepare('DELETE FROM client WHERE id = :id');
            $stmt->execute([':id' => $id]);

            $this->db->commit();

            return $stmt->rowCount() > 0;
        } catch (ClientNotFoundException $e) {
            $this->db->rollBack();
            throw $e;
        } catch (PDOException $e) {
            $this->db->rollBack();
            throw new DatabaseException("Erreur lors de la suppression: " . $e->getMessage());
        }
    }
    public function hasAccounts(int $clientId): bool
    {
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(*) FROM compte WHERE client_id = :client_id");
            $stmt->execute([':client_id' => $clientId]);
            return (int) $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            return false;
        }
    }
}