<?php

namespace Src\Models;
use DateTime;
use InvalidArgumentException;

class Client
{
    private ?int $id;
    private string $nom;
    private string $prenom;
    private string $email;
    private ?string $telephone;
    private DateTime $dateInscription;
    public function __construct(
        string $nom,
        string $prenom,
        string $email,
        ?string $telephone = null,
        DateTime|string|null $dateInscription = null,
        ?int $id = null
    ) {
        $this->setId($id);
        $this->setNom($nom);
        $this->setPrenom($prenom);
        $this->setEmail($email);
        $this->setTelephone($telephone);
        $this->setDateInscription($dateInscription);
    }
    public static function fromArray(array $data): self
    {
        return new self(
            $data['nom'] ?? '',
            $data['prenom'] ?? '',
            $data['email'] ?? '',
            $data['telephone'] ?? null,
            $data['date_inscription'] ?? null,
            $data['id'] ?? null
        );
    }
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'prenom' => $this->prenom,
            'email' => $this->email,
            'telephone' => $this->telephone,
            'date_inscription' => $this->dateInscription->format('Y-m-d H:i:s')
        ];
    }
    public function getId(): ?int
    {
        return $this->id;
    }
    public function getNom(): string
    {
        return $this->nom;
    }
    public function getPrenom(): string
    {
        return $this->prenom;
    }
    public function getEmail(): string
    {
        return $this->email;
    }
    public function getTelephone(): ?string
    {
        return $this->telephone;
    }
    public function getDateInscription(): DateTime
    {
        return $this->dateInscription;
    }
    private function setId(?int $id): void
    {
        if ($id !== null && $id < 1) {
            throw new InvalidArgumentException("L'ID doit être un entier positif");
        }
        $this->id = $id;
    }
    private function setNom(string $nom): void
    {
        $nom = trim($nom);
        if (empty($nom)) {
            throw new InvalidArgumentException("Le nom ne peut pas être vide");
        }
        if (strlen($nom) < 2 || strlen($nom) > 50) {
            throw new InvalidArgumentException("Le nom doit contenir entre 2 et 50 caractères");
        }
        if (!preg_match('/^[\p{L}\s\'-]+$/u', $nom)) {
            throw new InvalidArgumentException("Le nom contient des caractères invalides");
        }
        $this->nom = $nom;
    }
    private function setPrenom(string $prenom): void
    {
        $prenom = trim($prenom);
        if (empty($prenom)) {
            throw new InvalidArgumentException("Le prénom ne peut pas être vide");
        }
        if (strlen($prenom) < 2 || strlen($prenom) > 50) {
            throw new InvalidArgumentException("Le prénom doit contenir entre 2 et 50 caractères");
        }
        if (!preg_match('/^[\p{L}\s\'-]+$/u', $prenom)) {
            throw new InvalidArgumentException("Le prénom contient des caractères invalides");
        }
        $this->prenom = $prenom;
    }
    private function setEmail(string $email): void
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException("L'email n'est pas valide");
        }
        $this->email = $email;
    }
    private function setTelephone(?string $telephone): void
    {
        if ($telephone === null || trim($telephone) === '') {
            $this->telephone = null;
            return;
        }

        $telephone = preg_replace('/[\s\-\(\)]/', '', $telephone);
        if (!preg_match('/^\+?[1-9]\d{7,14}$/', $telephone)) {
            throw new InvalidArgumentException("Le format du téléphone n'est pas valide");
        }

        $this->telephone = $telephone;
    }
    private function setDateInscription(DateTime|string|null $dateInscription): void
    {
        if ($dateInscription === null) {
            $this->dateInscription = new DateTime();
            return;
        }
        if (is_string($dateInscription)) {
            try {
                $this->dateInscription = new DateTime($dateInscription);
            } catch (\Exception $e) {
                throw new InvalidArgumentException("Format de date invalide");
            }
        } else {
            $this->dateInscription = $dateInscription;
        }
    }
    public function update(array $data): void
    {
        if (isset($data['nom'])) {
            $this->setNom($data['nom']);
        }
        if (isset($data['prenom'])) {
            $this->setPrenom($data['prenom']);
        }
        if (isset($data['email'])) {
            $this->setEmail($data['email']);
        }
        if (isset($data['telephone'])) {
            $this->setTelephone($data['telephone']);
        }
    }
}