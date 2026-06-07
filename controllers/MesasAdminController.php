<?php

class MesasAdminController extends Controller {
    protected ?string $module = 'configuracion';

    private MesaModel $mesaModel;

    public function __construct() {
        parent::__construct();
        $this->mesaModel = $this->model('MesaModel');
    }

    public function index() {
        $this->view('configuracion/mesas/index', [
            'title' => 'Gestión de Mesas - ' . APP_NAME,
            'mesas' => $this->mesaModel->getAll()
        ]);
    }

    public function crear() {
        $this->view('configuracion/mesas/form', [
            'title'  => 'Nueva Mesa - ' . APP_NAME,
            'mesa'   => ['id' => 0, 'number' => '', 'capacity' => 4, 'location' => 'Salón'],
            'isEdit' => false
        ]);
    }

    public function guardar() {
        if (!$this->isPost()) {
            $this->redirect('mesasAdmin');
        }

        $data = [
            'number'   => trim($_POST['number'] ?? ''),
            'capacity' => (int) ($_POST['capacity'] ?? 4),
            'location' => trim($_POST['location'] ?? 'Salón')
        ];

        if ($data['number'] === '') {
            $this->redirect('mesasAdmin/crear', 'error', 'El número de mesa es obligatorio.');
        }

        if ($this->mesaModel->create($data)) {
            $this->redirect('mesasAdmin', 'success', 'Mesa creada correctamente.');
        } else {
            $this->redirect('mesasAdmin/crear', 'error', 'No se pudo crear la mesa.');
        }
    }

    public function editar($id = null) {
        $mesa = $this->mesaModel->getById((int) $id);
        if (!$mesa) {
            $this->redirect('mesasAdmin', 'error', 'Mesa no encontrada.');
        }

        $this->view('configuracion/mesas/form', [
            'title'  => 'Editar Mesa - ' . APP_NAME,
            'mesa'   => $mesa,
            'isEdit' => true
        ]);
    }

    public function actualizar($id = null) {
        if (!$this->isPost()) {
            $this->redirect('mesasAdmin');
        }

        $data = [
            'number'   => trim($_POST['number'] ?? ''),
            'capacity' => (int) ($_POST['capacity'] ?? 4),
            'location' => trim($_POST['location'] ?? 'Salón')
        ];

        if ($this->mesaModel->update((int) $id, $data)) {
            $this->redirect('mesasAdmin', 'success', 'Mesa actualizada correctamente.');
        } else {
            $this->redirect('mesasAdmin/editar/' . $id, 'error', 'No se pudo actualizar la mesa.');
        }
    }

    public function eliminar($id = null) {
        if (!$this->isPost()) {
            $this->redirect('mesasAdmin');
        }

        if ($this->mesaModel->delete((int) $id)) {
            $this->redirect('mesasAdmin', 'success', 'Mesa eliminada correctamente.');
        } else {
            $this->redirect('mesasAdmin', 'error', 'No se pudo eliminar la mesa.');
        }
    }
}
