<?php
declare(strict_types=1);

namespace app\utils;

/** Données invalides : porte les messages d'erreur, champ par champ. */
class ValidationException extends \RuntimeException
{
    /** @var array<string,string> ex. ['email' => 'Adresse invalide.'] */
    private array $errors;

    public function __construct(array $errors)
    {
        parent::__construct('Données invalides.');
        $this->errors = $errors;
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
