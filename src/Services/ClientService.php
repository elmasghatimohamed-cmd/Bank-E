<?php

namespace Src\Services;

use Src\Models\Client;
use Src\Repositories\ClientRepository;
use Src\Exceptions\ClientNotFoundException;
use Src\Exceptions\DuplicateEmailException;
use Src\Exceptions\ClientHasAccountsException;
use Src\Exceptions\DatabaseException;
use InvalidArgumentException;
class ClientService
{
    private ClientRepository $clientRepository;

    public function __construct(
        ClientRepository $clientRepository,
    ) {
        $this->clientRepository = $clientRepository;
    }
    public function creerClient(
        string $nom,
        string $prenom,
        string $email,
        ?string $telephone = null
    ): array {
        try {
            $client = new Client($nom, $prenom, $email, $telephone);
            $id = $this->clientRepository->create($client);
            $clientCree = $this->clientRepository->findById($id);
            return [
                'success' => true,
                'id' => $id,
                'client' => $clientCree->toArray(),
                'message' => 'Client créé avec succes'
            ];
        } catch (InvalidArgumentException $e) {
            throw $e;
        } catch (DuplicateEmailException $e) {
            throw $e;
        } catch (DatabaseException $e) {
            throw $e;
        }
    }
    public function listerClients(): array
    {
        try {
            $resultat = $this->clientRepository->findAll();
            $resultat['data'] = array_map(
                fn(Client $client) => $client->toArray(),
                $resultat['data']
            );
            return $resultat;
        } catch (DatabaseException $e) {
            throw $e;
        }
    }
    public function consulterClient(int $id): array
    {
        try {
            $client = $this->clientRepository->findById($id);

            return [
                'client' => $client->toArray(),
                'has_accounts' => $this->clientRepository->hasAccounts($id)
            ];
        } catch (ClientNotFoundException $e) {
            throw $e;
        }
    }
    public function modifierClient(int $id, array $donnees): array
    {
        try {
            $client = $this->clientRepository->findById($id);
            $client->update($donnees);
            $updated = $this->clientRepository->update($client);
            return [
                'success' => true,
                'updated' => $updated,
                'client' => $client->toArray(),
                'message' => $updated ? 'Client modifie avec succes' : 'Aucune modification detectee'
            ];
        } catch (ClientNotFoundException | InvalidArgumentException | DuplicateEmailException $e) {
            throw $e;
        } catch (DatabaseException $e) {
            throw $e;
        }
    }

    public function supprimerClient(int $id): array
    {
        try {
            $client = $this->clientRepository->findById($id);
            if ($this->clientRepository->hasAccounts($id)) {
                throw new ClientHasAccountsException(
                    "Impossible de supprimer le client. Il possede un ou plusieurs comptes actifs."
                );
            }
            $deleted = $this->clientRepository->delete($id);
            return [
                'success' => true,
                'deleted' => $deleted,
                'message' => 'Client supprime avec succes'
            ];
        } catch (ClientNotFoundException | ClientHasAccountsException $e) {
            throw $e;
        } catch (DatabaseException $e) {
            throw $e;
        }
    }
}