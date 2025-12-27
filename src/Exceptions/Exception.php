<?php

namespace Src\Exceptions;

use Exception;
class ClientNotFoundException extends Exception
{
    protected $code = 404;

    public function __construct(string $message = "Client non trouvé")
    {
        parent::__construct($message, $this->code);
    }
}
class DuplicateEmailException extends Exception
{
    protected $code = 409;

    public function __construct(string $message = "Cet email est déjà utilisé")
    {
        parent::__construct($message, $this->code);
    }
}
class ClientHasAccountsException extends Exception
{
    protected $code = 409;

    public function __construct(string $message = "Le client possède des comptes associés")
    {
        parent::__construct($message, $this->code);
    }
}
class DatabaseException extends Exception
{
    protected $code = 500;

    public function __construct(string $message = "Erreur de base de données")
    {
        parent::__construct($message, $this->code);
    }
}