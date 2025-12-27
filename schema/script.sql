
CREATE TABLE Client (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(255) NOT NULL,
    prenom VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    telephone VARCHAR(20),
    date_inscription DATE NOT NULL
);

CREATE TABLE Compte (
    id INT PRIMARY KEY,
    numero_compte VARCHAR(50) NOT NULL UNIQUE,
    solde DECIMAL(10, 2) NOT NULL,
    date_creation DATE NOT NULL,
    client_id INT NOT NULL,
    FOREIGN KEY (client_id) REFERENCES Client(id)
);


CREATE TABLE CompteEpargne (
    id INT PRIMARY KEY,
    taux_interet DECIMAL(5, 4) NOT NULL,
    FOREIGN KEY (id) REFERENCES Compte(id)
);

CREATE TABLE CompteCourant (
    id INT PRIMARY KEY,
    frais_depot DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (id) REFERENCES Compte(id)
);


CREATE TABLE Transaction (
    id INT PRIMARY KEY,
    compte_id INT NOT NULL,
    type_transaction ENUM('depot', 'retrait') NOT NULL, 
    montant DECIMAL(10, 2) NOT NULL,
    date_transaction DATE NOT NULL,
    FOREIGN KEY (compte_id) REFERENCES Compte(id)
);
