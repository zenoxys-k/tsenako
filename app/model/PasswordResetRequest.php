<?php
declare(strict_types=1);

namespace app\model;

/**
 * Table `password_reset_requests` : limite des demandes de réinitialisation.
 */
class PasswordResetRequest
{
    public const MAX_PER_EMAIL = 3;
    public const MAX_PER_IP = 10;
    public const WINDOW_MINUTES = 60;
}
