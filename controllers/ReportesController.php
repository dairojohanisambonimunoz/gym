<?php

class ReportesController extends Controller {
    protected ?string $module = 'reportes';

    private ReporteModel $reporteModel;
    private array $config;

    public function __construct() {
        parent::__construct();
        $this->loadComposer();
        $this->reporteModel = $this->model('ReporteModel');
        $this->config = $this->reporteModel->getConfiguration();
    }

    public function index() {
        $this->view('reportes/index', [
            'title'   => 'Reportes - ' . APP_NAME,
            'reports' => ReporteModel::REPORT_TYPES
        ]);
    }

    public function ver($tipo = null) {
        if (!$this->reporteModel->isValidType($tipo)) {
            $this->redirect('reportes', 'error', 'Tipo de reporte no válido.');
        }

        $filters = $this->reporteModel->parseFilters($tipo, $_GET);
        $report = $this->reporteModel->getReportData($tipo, $filters);

        $this->view('reportes/ver', [
            'title'      => $this->reporteModel->getTypeLabel($tipo) . ' - Reportes',
            'tipo'       => $tipo,
            'tipoLabel'  => $this->reporteModel->getTypeLabel($tipo),
            'filters'    => $filters,
            'columns'    => $report['columns'],
            'rows'       => $report['rows'],
            'summary'    => $report['summary'],
            'users'      => $tipo === 'usuarios' ? $this->reporteModel->getUsers() : [],
            'config'     => $this->config,
            'periodText' => $this->buildPeriodText($tipo, $filters)
        ]);
    }

    public function exportar($tipo = null, $formato = null) {
        if (!$this->reporteModel->isValidType($tipo)) {
            http_response_code(404);
            echo 'Reporte no encontrado.';
            exit;
        }

        $formato = strtolower($formato ?? '');
        if (!in_array($formato, ['excel', 'xlsx', 'pdf'], true)) {
            http_response_code(400);
            echo 'Formato no válido.';
            exit;
        }

        $filters = $this->reporteModel->parseFilters($tipo, $_GET);
        $report = $this->reporteModel->getReportData($tipo, $filters);
        $title = $this->reporteModel->getTypeLabel($tipo);
        $meta = [
            'company' => $this->config['company_name'] ?? APP_NAME,
            'period'  => $this->buildPeriodText($tipo, $filters)
        ];

        $exporter = new ReporteExporter($this->config['currency_symbol'] ?? '$');

        if ($formato === 'pdf') {
            $exporter->exportPdf($title, $report['columns'], $report['rows'], $report['summary'], $meta);
        }

        $exporter->exportExcel($title, $report['columns'], $report['rows'], $report['summary'], $meta);
    }

    private function buildPeriodText(string $tipo, array $filters): string {
        if ($tipo === 'ventas_mes') {
            return 'Año ' . (int) $filters['year'];
        }
        if ($tipo === 'inventario') {
            $parts = [];
            if (!empty($filters['q'])) $parts[] = 'Búsqueda: ' . $filters['q'];
            if (!empty($filters['solo_bajo'])) $parts[] = 'Solo stock bajo';
            return $parts ? implode(' · ', $parts) : 'Stock actual';
        }
        if (!empty($filters['date_from']) && !empty($filters['date_to'])) {
            return date('d/m/Y', strtotime($filters['date_from']))
                . ' - ' . date('d/m/Y', strtotime($filters['date_to']));
        }
        return '';
    }
}
