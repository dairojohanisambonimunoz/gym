<?php

class HomeController extends Controller {
    protected ?string $module = 'home';

    private HomeModel $homeModel;

    public function __construct() {
        parent::__construct();
        $this->homeModel = $this->model('HomeModel');
    }

    public function index() {
        $tableStats = $this->homeModel->getTableStats();

        $quickLinks = [
            ['module' => 'mesas',      'label' => 'Mesas',      'icon' => 'chair',         'url' => 'mesas',      'color' => 'warning'],
            ['module' => 'pos',        'label' => 'POS',        'icon' => 'cash-register', 'url' => 'pos',        'color' => 'primary'],
            ['module' => 'caja',       'label' => 'Caja',       'icon' => 'wallet',        'url' => 'caja',       'color' => 'success'],
            ['module' => 'inventario', 'label' => 'Inventario', 'icon' => 'boxes',         'url' => 'inventario', 'color' => 'secondary'],
            ['module' => 'reportes',   'label' => 'Reportes',   'icon' => 'chart-bar',     'url' => 'reportes',   'color' => 'info'],
            ['module' => 'usuarios',   'label' => 'Usuarios',   'icon' => 'users-cog',     'url' => 'usuarios',   'color' => 'dark'],
        ];

        $modules = [];
        foreach ($quickLinks as $link) {
            if (Auth::canAccess($link['module'])) {
                $modules[] = $link;
            }
        }

        $this->view('home/index', [
            'title'            => 'Dashboard - ' . APP_NAME,
            'dailySales'       => $this->homeModel->getDailySales(),
            'monthlySales'     => $this->homeModel->getMonthlySales(),
            'occupiedTables'   => $tableStats['occupied'] ?? 0,
            'availableTables'  => $tableStats['available'] ?? 0,
            'topProducts'      => $this->homeModel->getTopProducts(),
            'cashStatus'       => $this->homeModel->getCashStatus(),
            'salesChart'       => $this->homeModel->getSalesLastWeek(),
            'lowStockProducts' => $this->homeModel->getLowStockProducts(8),
            'lowStockCount'    => $this->homeModel->countLowStockProducts(),
            'quickModules'     => $modules
        ]);
    }
}
