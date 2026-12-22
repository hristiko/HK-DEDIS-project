<?php
declare(strict_types=1);

namespace App\Controller;

use App\Services\AuthService;
use Cake\Http\Middleware\SessionCsrfProtectionMiddleware;
use Cake\Http\Response;
use InvalidArgumentException;

class UsersController extends AppController
{
    public function account(): Response
    {
        $this->request->allowMethod(['post']);
        $action = $this->request->getData('action');
        if ($action === 'logout') {
            $this->Authentication->logout();
            $session = $this->request->getSession();
            $session->delete('import_preview');
            $session->delete('last_import_request');
            $this->setRequest(SessionCsrfProtectionMiddleware::replaceToken($this->request));
            return $this->json(['status' => 'ok', 'message' => 'Logout successful.']);
        }
        if ($this->userId !== null) return $this->errorJson('You are already logged in.', 409);
        $email = $this->request->getData('email');
        $password = $this->request->getData('password');
        if (!is_string($email) || !is_string($password)) return $this->errorJson('Enter an email address and a password.', 400);
        $service = new AuthService($this->fetchTable('Users'));
        if ($action === 'register') {
            try {
                if (!$service->register($email, $password)) return $this->errorJson('Email address is already registered.', 409);
                return $this->json(['status' => 'ok', 'message' => 'Registration successful.'], 201);
            } catch (InvalidArgumentException $error) {
                return $this->errorJson($error->getMessage());
            }
        }
        if ($action !== 'login') return $this->errorJson('Invalid account action.', 400);
        $user = $service->authenticate($email, $password);
        if ($user === null) return $this->errorJson('Invalid email or password.', 401);
        $this->Authentication->setIdentity($user);
        $this->setRequest(SessionCsrfProtectionMiddleware::replaceToken($this->request));
        return $this->json(['status' => 'ok', 'user' => $user, 'message' => 'Login successful.']);
    }
}
