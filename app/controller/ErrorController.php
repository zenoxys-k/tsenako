<?php
declare(strict_types=1);

namespace app\controller;

/** Page 404 pour toute adresse qui ne correspond à aucune route. */
class ErrorController extends BaseController
{
    public function notFound(): void
    {
        $this->abort(404);
    }
}
