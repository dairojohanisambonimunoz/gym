<?php

class MantenimientoController extends Controller {
    protected ?string $module = 'configuracion';
    private DatabaseModel $dbModel;

    public function __construct() {
        parent::__construct();
        $this->dbModel = $this->model('DatabaseModel');
    }

    public function index() {
        $this->view('configuracion/mantenimiento/index', [
            'title'   => 'Mantenimiento de Base de Datos - ' . APP_NAME,
            'backups' => $this->dbModel->getBackupsList()
        ]);
    }

    public function backup() {
        $result = $this->dbModel->createBackup();
        if ($result['success']) {
            $this->redirect('mantenimiento', 'success', 'Backup creado correctamente: ' . $result['fileName']);
        } else {
            $this->redirect('mantenimiento', 'error', 'Error al crear backup: ' . $result['message']);
        }
    }

    public function reset() {
        if (!$this->isPost()) $this->redirect('mantenimiento');

        $result = $this->dbModel->resetDatabase();
        if ($result['success']) {
            $msg = 'Base de datos reiniciada. Inicie sesión con las credenciales por defecto (admin / password).';
            // Cerrar sesión tras reset para evitar inconsistencias
            session_destroy();
            
            // Iniciar una nueva sesión para el mensaje de éxito
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            
            $this->redirect('login', 'success', $msg);
        } else {
            $this->redirect('mantenimiento', 'error', $result['message']);
        }
    }

    public function restore($fileName = null) {
        if (!$this->isPost() || !$fileName) $this->redirect('mantenimiento');

        $filePath = 'backups/' . $fileName;
        $result = $this->dbModel->restoreBackup($filePath);

        if ($result['success']) {
            $this->redirect('mantenimiento', 'success', 'Respaldo restaurado correctamente.');
        } else {
            $this->redirect('mantenimiento', 'error', $result['message']);
        }
    }

    public function descargar($fileName = null) {
        $filePath = 'backups/' . $fileName;
        if (file_exists($filePath)) {
            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($filePath));
            readfile($filePath);
            exit;
        }
        $this->redirect('mantenimiento', 'error', 'Archivo no encontrado.');
    }
}
