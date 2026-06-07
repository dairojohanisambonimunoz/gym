<?php

class CategoriasController extends Controller {
    protected ?string $module = 'configuracion';

    private CategoryModel $categoryModel;

    public function __construct() {
        parent::__construct();
        $this->categoryModel = $this->model('CategoryModel');
    }

    public function index() {
        $this->view('configuracion/categorias/index', [
            'title'      => 'Gestión de Categorías - ' . APP_NAME,
            'categorias' => $this->categoryModel->getAll()
        ]);
    }

    public function crear() {
        $this->view('configuracion/categorias/form', [
            'title'     => 'Nueva Categoría - ' . APP_NAME,
            'categoria' => ['id' => 0, 'name' => '', 'image' => null],
            'isEdit'    => false
        ]);
    }

    public function guardar() {
        if (!$this->isPost()) {
            $this->redirect('categorias');
        }

        $data = [
            'name'  => trim($_POST['name'] ?? ''),
            'image' => null
        ];

        if ($data['name'] === '') {
            $this->redirect('categorias/crear', 'error', 'El nombre de la categoría es obligatorio.');
        }

        if ($this->categoryModel->create($data)) {
            $this->redirect('categorias', 'success', 'Categoría creada correctamente.');
        } else {
            $this->redirect('categorias/crear', 'error', 'No se pudo crear la categoría.');
        }
    }

    public function editar($id = null) {
        $categoria = $this->categoryModel->getById((int) $id);
        if (!$categoria) {
            $this->redirect('categorias', 'error', 'Categoría no encontrada.');
        }

        $this->view('configuracion/categorias/form', [
            'title'     => 'Editar Categoría - ' . APP_NAME,
            'categoria' => $categoria,
            'isEdit'    => true
        ]);
    }

    public function actualizar($id = null) {
        if (!$this->isPost()) {
            $this->redirect('categorias');
        }

        $data = [
            'name' => trim($_POST['name'] ?? '')
        ];

        if ($this->categoryModel->update((int) $id, $data)) {
            $this->redirect('categorias', 'success', 'Categoría actualizada correctamente.');
        } else {
            $this->redirect('categorias/editar/' . $id, 'error', 'No se pudo actualizar la categoría.');
        }
    }

    public function eliminar($id = null) {
        if (!$this->isPost()) {
            $this->redirect('categorias');
        }

        if ($this->categoryModel->delete((int) $id)) {
            $this->redirect('categorias', 'success', 'Categoría eliminada correctamente.');
        } else {
            $this->redirect('categorias', 'error', 'No se pudo eliminar la categoría.');
        }
    }
}
