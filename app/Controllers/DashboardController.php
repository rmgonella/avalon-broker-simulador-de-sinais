<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\SignalModel;
use App\Models\CandleModel;
use App\Models\SettingsModel;

class DashboardController extends Controller
{
    public function index(): void
    {
        $this->requireLogin();

        $signalModel   = new SignalModel();
        $settingsModel = new SettingsModel();

        $liveSignals  = $signalModel->getLive(10);
        $generalStats = $signalModel->getGeneralStats();
        $allStats     = $signalModel->getStats();
        $settings     = $settingsModel->getAllAsArray();
        $engineAtivo  = ($settings['engine_ativo'] ?? '1') === '1';

        $this->view('dashboard.index', [
            'liveSignals'  => $liveSignals,
            'generalStats' => $generalStats,
            'allStats'     => $allStats,
            'engineAtivo'  => $engineAtivo,
            'settings'     => $settings,
            'pageTitle'    => 'Dashboard - Sinais ao Vivo',
        ]);
    }

    public function signals(): void
    {
        $this->requireLogin();

        $signalModel = new SignalModel();
        $signals = $signalModel->getLive(30);

        $this->view('dashboard.signals', [
            'signals'   => $signals,
            'pageTitle' => 'Sinais ao Vivo',
        ]);
    }

    public function history(): void
    {
        $this->requireLogin();

        $signalModel = new SignalModel();
        $page       = max(1, (int)$this->get('page', 1));
        $par        = $this->get('par', '');
        $resultado  = $this->get('resultado', '');
        $perPage    = 20;

        $signals = $signalModel->getHistory($page, $perPage, $par, $resultado);
        $total   = $signalModel->countHistory($par, $resultado);
        $pages   = ceil($total / $perPage);

        $this->view('dashboard.history', [
            'signals'   => $signals,
            'page'      => $page,
            'pages'     => $pages,
            'total'     => $total,
            'par'       => $par,
            'resultado' => $resultado,
            'pageTitle' => 'Histórico de Sinais',
        ]);
    }

    public function stats(): void
    {
        $this->requireLogin();

        $signalModel = new SignalModel();
        $allStats    = $signalModel->getStats();
        $general     = $signalModel->getGeneralStats();
        $byTimeframe = $signalModel->getWinrateByTimeframe();
        $bestPar     = $signalModel->getBestPar();
        $worstPar    = $signalModel->getWorstPar();

        $this->view('dashboard.stats', [
            'allStats'    => $allStats,
            'general'     => $general,
            'byTimeframe' => $byTimeframe,
            'bestPar'     => $bestPar,
            'worstPar'    => $worstPar,
            'pageTitle'   => 'Estatísticas de Assertividade',
        ]);
    }
}
