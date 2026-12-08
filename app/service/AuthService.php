<?php
declare(strict_types=1);

namespace app\service;

use app\model\User;
use app\repository\UserRepository;
use app\utils\ValidationException;

/** Règles métier de l'inscription et de la connexion. */
class AuthService
{
    private UserRepository $users;

    public function __construct(UserRepository $users)
    {
        $this->users = $users;
    }

    /** Crée un compte (rôle 'user' imposé par la base) et renvoie son identifiant. */
    public function register(array $input): int
    {
        $name = trim((string) ($input['name'] ?? ''));
        $email = User::normalizeEmail((string) ($input['email'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $confirm = (string) ($input['password_confirm'] ?? '');

        $errors = [];

        $length = mb_strlen($name);
        if ($length < User::NAME_MIN || $length > User::NAME_MAX) {
            $errors['name'] = 'Le nom doit contenir entre ' . User::NAME_MIN . ' et ' . User::NAME_MAX . ' caractères.';
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 190) {
            $errors['email'] = 'Adresse e-mail invalide.';
        } elseif ($this->users->findByEmail($email) !== null) {
            $errors['email'] = 'Un compte existe déjà avec cette adresse.';
        }

        if (strlen($password) < User::PASSWORD_MIN) {
            $errors['password'] = 'Le mot de passe doit contenir au moins ' . User::PASSWORD_MIN . ' caractères.';
        } elseif ($password !== $confirm) {
            $errors['password_confirm'] = 'Les deux mots de passe ne correspondent pas.';
        }

        if ($errors) {
            throw new ValidationException($errors);
        }

        // Le mot de passe n'est jamais stocké en clair, seulement son empreinte.
        return $this->users->create($name, $email, password_hash($password, PASSWORD_DEFAULT));
    }

    /** Vérifie les identifiants et renvoie l'utilisateur connecté. */
    public function login(array $input): User
    {
        $email = User::normalizeEmail((string) ($input['email'] ?? ''));
        $password = (string) ($input['password'] ?? '');

        $errors = [];
        if ($email === '') {
            $errors['email'] = 'Saisissez votre e-mail.';
        }
        if ($password === '') {
            $errors['password'] = 'Saisissez votre mot de passe.';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }

        // Même message que l'e-mail existe ou non : on ne révèle rien.
        $user = $this->users->findByEmail($email);
        if ($user === null || !password_verify($password, $user->passwordHash)) {
            throw new ValidationException(['form' => 'E-mail ou mot de passe incorrect.']);
        }
        return $user;
    }
}
