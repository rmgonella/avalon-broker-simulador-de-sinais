<?php
namespace App\Controllers;

use App\Core\Controller;

class ErrorController extends Controller
{
    public function notFound(): void
    {
        $this->view('layouts.error', [
            'code'    => 404,
            'message' => 'Página não encontrada.',
        ]);
    }

    public function serverError(): void
    {
        $this->view('layouts.error', [
            'code'    => 500,
            'message' => 'Erro interno do servidor.',
        ]);
    }
}
