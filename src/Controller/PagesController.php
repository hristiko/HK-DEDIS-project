<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Http\Response;

class PagesController extends AppController
{
    private function page(string $title, string $activePage = '', array $scripts = []): Response
    {
        $this->request->allowMethod(['get']);
        $this->set(compact('title', 'activePage', 'scripts'));
        return $this->render($this->request->getParam('action'));
    }

    public function home(): Response
    {
        return $this->page($this->userId === null ? 'Welcome' : 'Dashboard', 'dashboard',
            $this->userId === null ? [] : ['https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js', '/assets/js/dashboard.js']);
    }

    public function auth(): Response
    {
        if ($this->userId !== null) return $this->redirect('/');
        $isRegister = $this->request->getQuery('mode') === 'register';
        $pageTitle = $isRegister ? 'Register' : 'Login';
        $this->set(['isRegister' => $isRegister, 'pageTitle' => $pageTitle,
            'action' => $isRegister ? 'register' : 'login', 'registered' => $this->request->getQuery('registered')]);
        return $this->page($pageTitle);
    }

    public function players(): Response { return $this->page('Player Explorer', 'players', ['/assets/js/players.js']); }
    public function player(): Response {
        return $this->page('Player profile', 'players', ['https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js', '/assets/js/player.js']);
    }
    public function comparison(): Response {
        return $this->page('Player Comparison', 'comparison', ['https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js', '/assets/js/comparison.js']);
    }
    public function squads(): Response { return $this->page('Squad Builder', 'squads', ['/assets/js/squads.js']); }
    public function transfers(): Response { return $this->page('Transfer Assistant', 'transfers', ['/assets/js/transfers.js']); }
    public function health(): Response { $this->request->allowMethod(['get']); return $this->json(['status' => 'ok', 'message' => 'CakePHP backend is running']); }
}
