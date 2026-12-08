<?php
declare(strict_types=1);

namespace app\utils;

/** Élément introuvable : le contrôleur la convertit en page 404. */
class NotFoundException extends \RuntimeException
{
}
