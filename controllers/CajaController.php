<?php

class CajaController extends Controller {
    protected ?string $module = 'caja';

    private CajaModel $cajaModel;

    public function __construct() {
        parent::__construct();
        $this->cajaModel = $this->model('CajaModel');
    }

    public function index() {
        $this->view('caja/index', [
            'title'     => 'Caja - ' . APP_NAME,
            'isOpen'    => $this->cajaModel->isOpen(),
            'status'    => $this->cajaModel->getStatusLabel(),
            'summary'   => $this->cajaModel->getSessionSummary(),
            'currency'  => ($this->cajaModel->getConfiguration())['currency_symbol'] ?? '$',
            'movements' => $this->cajaModel->getMovementHistory(50)
        ]);
    }

    public function abrir() {
        $this->handlePost(fn () => $this->cajaModel->openCaja(Auth::userId(), $_POST['amount'] ?? 0, trim($_POST['description'] ?? '')));
    }

    public function cerrar() {
        $this->handlePost(fn () => $this->cajaModel->closeCaja(Auth::userId(), trim($_POST['description'] ?? '')));
    }

    public function ingreso() {
        $this->handlePost(fn () => $this->cajaModel->registerIncome(Auth::userId(), $_POST['amount'] ?? 0, trim($_POST['description'] ?? '')));
    }

    public function egreso() {
        $this->handlePost(fn () => $this->cajaModel->registerExpense(Auth::userId(), $_POST['amount'] ?? 0, trim($_POST['description'] ?? '')));
    }

    public function estado() {
        $this->jsonResponse([
            'is_open' => $this->cajaModel->isOpen(),
            'status'  => $this->cajaModel->getStatusLabel(),
            'summary' => $this->cajaModel->getSessionSummary()
        ]);
    }

    private function handlePost(callable $action): void {
        if (!$this->isPost()) {
            $this->redirect('caja');
        }

        $result = $action();
        $this->redirect('caja', $result['success'] ? 'success' : 'error', $result['message']);
    }
}
