<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\UserModel;

class AuthController extends Controller
{
    public function login(): void
    {
        if ($this->isLoggedIn()) {
            $this->redirect('/dashboard');
        }
        $this->view('auth.login', [
            'csrf'  => $this->csrfToken(),
            'error' => $this->getFlash('error'),
        ]);
    }

    public function doLogin(): void
    {
        $this->verifyCsrf();

        $email = trim($this->post('email', ''));
        $senha = $this->post('senha', '');

        if (!$email || !$senha) {
            $this->flash('error', 'Preencha todos os campos.');
            $this->redirect('/login');
            return;
        }

        $userModel = new UserModel();
        $user = $userModel->findByEmail($email);

        if (!$user || !$userModel->verifyPassword($senha, $user['senha'])) {
            $this->flash('error', 'E-mail ou senha inválidos.');
            $this->redirect('/login');
            return;
        }

        if (!$user['ativo']) {
            $this->flash('error', 'Sua conta está desativada. Contate o administrador.');
            $this->redirect('/login');
            return;
        }

        // Iniciar sessão
        session_regenerate_id(true);
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_nome'] = $user['nome'];
        $_SESSION['user_email']= $user['email'];
        $_SESSION['user_tipo'] = $user['tipo'];

        if ($user['tipo'] === 'admin') {
            $this->redirect('/admin');
        } else {
            $this->redirect('/dashboard');
        }
    }

    public function register(): void
    {
        if ($this->isLoggedIn()) {
            $this->redirect('/dashboard');
        }
        $this->view('auth.register', [
            'csrf'  => $this->csrfToken(),
            'error' => $this->getFlash('error'),
        ]);
    }

    public function doRegister(): void
    {
        $this->verifyCsrf();

        $nome  = trim($this->post('nome', ''));
        $email = trim($this->post('email', ''));
        $senha = $this->post('senha', '');
        $conf  = $this->post('confirmar_senha', '');

        if (!$nome || !$email || !$senha || !$conf) {
            $this->flash('error', 'Preencha todos os campos.');
            $this->redirect('/register');
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->flash('error', 'E-mail inválido.');
            $this->redirect('/register');
            return;
        }

        if (strlen($senha) < 6) {
            $this->flash('error', 'A senha deve ter pelo menos 6 caracteres.');
            $this->redirect('/register');
            return;
        }

        if ($senha !== $conf) {
            $this->flash('error', 'As senhas não coincidem.');
            $this->redirect('/register');
            return;
        }

        $userModel = new UserModel();
        if ($userModel->emailExists($email)) {
            $this->flash('error', 'Este e-mail já está cadastrado.');
            $this->redirect('/register');
            return;
        }

        $userModel->create(['nome' => $nome, 'email' => $email, 'senha' => $senha]);
        $this->flash('error', 'Conta criada com sucesso! Faça login.');
        $this->redirect('/login');
    }

    public function logout(): void
    {
        session_destroy();
        $this->redirect('/login');
    }
}
