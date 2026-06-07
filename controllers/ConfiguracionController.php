<?php

class ConfiguracionController extends Controller {
    protected ?string $module = 'configuracion';

    private ConfiguracionModel $configModel;

    public function __construct() {
        parent::__construct();
        $this->configModel = $this->model('ConfiguracionModel');
    }

    public function index() {
        $this->view('configuracion/index', [
            'title'   => 'Configuración - ' . APP_NAME,
            'configs' => $this->configModel->getAll()
        ]);
    }

    public function ver($id = null) {
        $config = $this->configModel->getById((int) $id);
        if (!$config) {
            $this->redirect('configuracion', 'error', 'Configuración no encontrada.');
        }

        $this->view('configuracion/ver', [
            'title'        => 'Ver configuración - ' . APP_NAME,
            'config'       => $config,
            'printerTypes' => ConfiguracionModel::PRINTER_TYPES
        ]);
    }

    public function crear() {
        $this->view('configuracion/form', [
            'title'        => 'Nueva configuración - ' . APP_NAME,
            'config'       => $this->emptyFormData(),
            'printerTypes' => ConfiguracionModel::PRINTER_TYPES,
            'isEdit'       => false
        ]);
    }

    public function guardar() {
        $this->handleSave(false);
    }

    public function editar($id = null) {
        $config = $this->configModel->getById((int) $id);
        if (!$config) {
            $this->redirect('configuracion', 'error', 'Configuración no encontrada.');
        }

        $this->view('configuracion/form', [
            'title'        => 'Editar configuración - ' . APP_NAME,
            'config'       => $config,
            'printerTypes' => ConfiguracionModel::PRINTER_TYPES,
            'isEdit'       => true
        ]);
    }

    public function actualizar($id = null) {
        $this->handleSave(true, (int) $id);
    }

    public function eliminar($id = null) {
        if (!$this->isPost()) {
            $this->redirect('configuracion');
        }

        $result = $this->configModel->delete((int) $id);
        $this->redirect('configuracion', $result['success'] ? 'success' : 'error', $result['message']);
    }

    private function handleSave(bool $isUpdate, int $id = 0): void {
        if (!$this->isPost()) {
            $this->redirect('configuracion');
        }

        $errors = $this->configModel->validateInput($_POST, $isUpdate);
        if (!empty($errors)) {
            $this->redirect(
                $isUpdate ? 'configuracion/editar/' . $id : 'configuracion/crear',
                'error',
                implode(' ', $errors)
            );
        }

        $data = $this->configModel->sanitizeInput($_POST);
        $currentLogo = null;

        if ($isUpdate) {
            $existing = $this->configModel->getById($id);
            if (!$existing) {
                $this->redirect('configuracion', 'error', 'Configuración no encontrada.');
            }
            $currentLogo = $existing['logo'];
        }

        if (!empty($_FILES['logo']['name'])) {
            $upload = $this->configModel->uploadLogo($_FILES['logo'], $currentLogo);
            if (!$upload['success']) {
                $this->redirect(
                    $isUpdate ? 'configuracion/editar/' . $id : 'configuracion/crear',
                    'error',
                    $upload['message']
                );
            }
            $data['logo'] = $upload['path'];
        } elseif ($isUpdate) {
            $data['logo'] = $currentLogo;
        }

        if (!$isUpdate && $this->configModel->countAll() === 0) {
            $data['is_primary'] = 1;
        }

        $result = $isUpdate
            ? $this->configModel->update($id, $data)
            : $this->configModel->create($data);

        $this->redirect('configuracion', $result['success'] ? 'success' : 'error', $result['message']);
    }

    private function emptyFormData(): array {
        return [
            'id'                      => 0,
            'company_name'            => '',
            'tax_id'                  => '',
            'address'                 => '',
            'phone'                   => '',
            'email'                   => '',
            'currency_symbol'         => '$',
            'tax_percentage'          => 16,
            'tax_name'                => 'IVA',
            'tax_enabled'             => 1,
            'logo'                    => null,
            'thermal_printer_name'    => '',
            'thermal_printer_type'    => 'none',
            'thermal_printer_address' => '',
            'paper_width_mm'          => 80,
            'is_primary'              => 0
        ];
    }
}
