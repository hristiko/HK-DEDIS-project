<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Controller\Controller;
use Cake\Core\Configure;
use Cake\Event\EventInterface;
use Cake\Http\Response;
use InvalidArgumentException;

class AppController extends Controller
{
    protected array $config;
    protected string $season;
    protected ?int $userId = null;

    public function initialize(): void
    {
        parent::initialize();
        $this->loadComponent('Authentication.Authentication', ['requireIdentity' => false]);
        $this->config = Configure::read('Fpl');
        $this->season = $this->config['active_season'];
        $this->setResponse($this->response->withHeader('Cache-Control', 'no-store'));
    }

    public function beforeFilter(EventInterface $event): ?Response
    {
        parent::beforeFilter($event);
        $identity = $this->request->getAttribute('identity');
        $this->userId = $identity ? (int)$identity->getIdentifier() : null;
        $public = ($this instanceof PagesController && in_array($this->request->getParam('action'), ['home', 'auth', 'health'], true))
            || $this instanceof UsersController;
        if (!$public && !$identity) {
            return $this instanceof PagesController ? $this->redirect('/auth')
                : $this->errorJson('Authentication required.', 401);
        }
        $this->set(['user' => $identity, 'config' => $this->config,
            'csrfToken' => $this->request->getAttribute('csrfToken')]);
        return null;
    }

    protected function json(array $data, int $code = 200): Response
    {
        return $this->response->withStatus($code)->withType('application/json')
            ->withStringBody(json_encode($data, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE));
    }

    protected function errorJson(string $message, int $code = 422): Response
    {
        return $this->json(['status' => 'error', 'message' => $message], $code);
    }

    protected function positiveId(mixed $value): int
    {
        if ((!is_string($value) && !is_int($value)) || !preg_match('/^[1-9][0-9]{0,9}$/D', (string)$value)
            || (int)$value > 4294967295) {
            throw new InvalidArgumentException('Choose a valid numeric ID.');
        }
        return (int)$value;
    }
}
