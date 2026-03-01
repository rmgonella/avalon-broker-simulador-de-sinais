<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\SignalModel;
use App\Models\CandleModel;
use App\Models\SettingsModel;
use App\Models\UserModel;
use App\Services\SignalEngine;

class AdminController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();

        $signalModel   = new SignalModel();
        $settingsModel = new SettingsModel();
        $userModel     = new UserModel();

        $generalStats = $signalModel->getGeneralStats();
        $allStats     = $signalModel->getStats();
        $liveSignals  = $signalModel->getLive(10);
        $settings     = $settingsModel->getAllAsArray();
        $totalUsers   = $userModel->count();
        $bestPar      = $signalModel->getBestPar();
        $worstPar     = $signalModel->getWorstPar();
        $byTimeframe  = $signalModel->getWinrateByTimeframe();
        $engineAtivo  = ($settings['engine_ativo'] ?? '1') === '1';

        $this->view('admin.index', [
            'generalStats' => $generalStats,
            'allStats'     => $allStats,
            'liveSignals'  => $liveSignals,
            'settings'     => $settings,
            'totalUsers'   => $totalUsers,
            'bestPar'      => $bestPar,
            'worstPar'     => $worstPar,
            'byTimeframe'  => $byTimeframe,
            'engineAtivo'  => $engineAtivo,
            'pageTitle'    => 'Painel Administrativo',
        ]);
    }

    public function signals(): void
    {
        $this->requireAdmin();

        $signalModel = new SignalModel();
        $page       = max(1, (int)$this->get('page', 1));
        $par        = $this->get('par', '');
        $resultado  = $this->get('resultado', '');
        $perPage    = 25;

        $signals = $signalModel->getHistory($page, $perPage, $par, $resultado);
        $total   = $signalModel->countHistory($par, $resultado);
        $pages   = ceil($total / $perPage);

        $this->view('admin.signals', [
            'signals'   => $signals,
            'page'      => $page,
            'pages'     => $pages,
            'total'     => $total,
            'par'       => $par,
            'resultado' => $resultado,
            'csrf'      => $this->csrfToken(),
            'pageTitle' => 'Gerenciar Sinais',
        ]);
    }

    public function settings(): void
    {
        $this->requireAdmin();

        $settingsModel = new SettingsModel();
        $settings = $settingsModel->getAllAsArray();

        $this->view('admin.settings', [
            'settings'  => $settings,
            'csrf'      => $this->csrfToken(),
            'success'   => $this->getFlash('success'),
            'error'     => $this->getFlash('error'),
            'pageTitle' => 'Configurações do Sistema',
        ]);
    }

    public function saveSettings(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();

        $settingsModel = new SettingsModel();

        $allowed = [
            'ema1', 'ema2', 'ema3', 'ema4', 'rsi_periodo', 'score_minimo',
            'pares_ativos', 'timeframes_ativos', 'max_sinais_hora',
            'filtro_lateralizacao', 'filtro_volatilidade',

            // Feed externo
            'feed_mode',
            'feed_tv_base_url', 'feed_tv_path', 'feed_symbol_template',
            'feed_rest_url_template',
            'feed_auth_token', 'feed_cookie', 'feed_extra_headers',
            'feed_timeout_sec'
        ];

        $data = [];
        foreach ($allowed as $key) {
            if (isset($_POST[$key])) {
                $data[$key] = trim($_POST[$key]);
            }
        }

        // Validações básicas
        $numericFields = ['ema1', 'ema2', 'ema3', 'ema4', 'rsi_periodo', 'score_minimo', 'max_sinais_hora', 'feed_timeout_sec'];
        foreach ($numericFields as $f) {
            if (isset($data[$f]) && (!is_numeric($data[$f]) || (int)$data[$f] <= 0)) {
                $this->flash('error', "O campo {$f} deve ser um número positivo.");
                $this->redirect('/admin/settings');
                return;
            }
        }

        $settingsModel->saveMany($data);
        $this->flash('success', 'Configurações salvas com sucesso!');
        $this->redirect('/admin/settings');
    }

    public function users(): void
    {
        $this->requireAdmin();

        $userModel = new UserModel();
        $users = $userModel->getAllUsers();

        $this->view('admin.users', [
            'users'     => $users,
            'csrf'      => $this->csrfToken(),
            'success'   => $this->getFlash('success'),
            'pageTitle' => 'Gerenciar Usuários',
        ]);
    }

    public function deleteUser(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();

        $id = (int)$this->post('id', 0);
        if ($id && $id !== (int)$_SESSION['user_id']) {
            $userModel = new UserModel();
            $userModel->delete($id);
        }
        $this->flash('success', 'Usuário removido.');
        $this->redirect('/admin/users');
    }

    public function candles(): void
    {
        $this->requireAdmin();

        $candleModel   = new CandleModel();
        $settingsModel = new SettingsModel();
        $settings      = $settingsModel->getAllAsArray();
        $pares         = $candleModel->getPares();
        $timeframes    = $candleModel->getTimeframes();

        $this->view('admin.candles', [
            'pares'      => $pares,
            'timeframes' => $timeframes,
            'settings'   => $settings,
            'csrf'       => $this->csrfToken(),
            'success'    => $this->getFlash('success'),
            'error'      => $this->getFlash('error'),
            'pageTitle'  => 'Gerenciar Candles',
        ]);
    }

    public function stats(): void
    {
        $this->requireAdmin();

        $signalModel = new SignalModel();
        $allStats    = $signalModel->getStats();
        $general     = $signalModel->getGeneralStats();
        $byTimeframe = $signalModel->getWinrateByTimeframe();
        $bestPar     = $signalModel->getBestPar();
        $worstPar    = $signalModel->getWorstPar();

        $this->view('admin.stats', [
            'allStats'    => $allStats,
            'general'     => $general,
            'byTimeframe' => $byTimeframe,
            'bestPar'     => $bestPar,
            'worstPar'    => $worstPar,
            'pageTitle'   => 'Estatísticas Avançadas',
        ]);
    }

    public function toggleEngine(): void
    {
        $this->requireAdmin();

        $settingsModel = new SettingsModel();
        $current = $settingsModel->get('engine_ativo', '1');
        $settingsModel->set('engine_ativo', $current === '1' ? '0' : '1');

        $this->json(['status' => 'ok', 'engine_ativo' => $current !== '1']);
    }

    public function clearSignals(): void
    {
        $this->requireAdmin();

        $signalModel = new SignalModel();
        $deleted = $signalModel->deleteAll();

        $this->json(['status' => 'ok', 'deleted' => $deleted]);
    }

    public function deleteSignal(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();

        $id = (int)$this->post('id', 0);
        if ($id) {
            $signalModel = new SignalModel();
            $signalModel->delete($id);
        }
        $this->redirect('/admin/signals');
    }

    public function updateResult(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf();

        $id        = (int)$this->post('id', 0);
        $resultado = $this->post('resultado', '');

        if ($id && in_array($resultado, ['WIN', 'LOSS', 'PENDENTE'])) {
            $signalModel = new SignalModel();
            $signalModel->updateResult($id, $resultado);
        }
        $this->redirect('/admin/signals');
    }
}
