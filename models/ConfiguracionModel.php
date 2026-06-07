<?php

class ConfiguracionModel {
    public const PRINTER_TYPES = [
        'none'    => 'Sin impresora',
        'network' => 'Red (IP)',
        'usb'     => 'USB',
        'windows' => 'Windows (nombre compartido)'
    ];

    private $db;
    private $uploadDir;

    public function __construct() {
        $database = new Database();
        $this->db = $database->connect();
        $this->uploadDir = dirname(__DIR__) . '/uploads/logos/';
    }

    public function getAll() {
        $query = "SELECT * FROM configuration ORDER BY is_primary DESC, company_name ASC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $query = "SELECT * FROM configuration WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Porcentaje de impuesto efectivo según configuración
     */
    public static function getEffectiveTaxRate(array $config) {
        if (empty($config['tax_enabled'])) {
            return 0.0;
        }
        return (float) ($config['tax_percentage'] ?? 0);
    }

    public function getPrimary() {
        $query = "SELECT * FROM configuration
                  ORDER BY is_primary DESC, id ASC
                  LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: $this->getDefaults();
    }

    public function create(array $data) {
        try {
            if (!empty($data['is_primary'])) {
                $this->clearPrimaryFlag();
            }

            $query = "INSERT INTO configuration (
                        company_name, tax_id, address, phone, email,
                        currency_symbol, tax_percentage, tax_name, tax_enabled,
                        logo, thermal_printer_name, thermal_printer_type,
                        thermal_printer_address, paper_width_mm, is_primary
                      ) VALUES (
                        :company_name, :tax_id, :address, :phone, :email,
                        :currency_symbol, :tax_percentage, :tax_name, :tax_enabled,
                        :logo, :thermal_printer_name, :thermal_printer_type,
                        :thermal_printer_address, :paper_width_mm, :is_primary
                      )";

            $stmt = $this->db->prepare($query);
            $this->bindConfigParams($stmt, $data);

            if ($stmt->execute()) {
                $id = (int) $this->db->lastInsertId();
                $this->ensureOnePrimary();
                return ['success' => true, 'message' => 'Configuración creada correctamente.', 'id' => $id];
            }

            return ['success' => false, 'message' => 'No se pudo crear la configuración.'];
        } catch (PDOException $e) {
            error_log('ConfiguracionModel::create: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error al guardar en base de datos.'];
        }
    }

    public function update($id, array $data) {
        $existing = $this->getById($id);
        if (!$existing) {
            return ['success' => false, 'message' => 'Configuración no encontrada.'];
        }

        try {
            if (!empty($data['is_primary'])) {
                $this->clearPrimaryFlag($id);
            }

            $logo = $data['logo'] ?? $existing['logo'];

            $query = "UPDATE configuration SET
                        company_name = :company_name,
                        tax_id = :tax_id,
                        address = :address,
                        phone = :phone,
                        email = :email,
                        currency_symbol = :currency_symbol,
                        tax_percentage = :tax_percentage,
                        tax_name = :tax_name,
                        tax_enabled = :tax_enabled,
                        logo = :logo,
                        thermal_printer_name = :thermal_printer_name,
                        thermal_printer_type = :thermal_printer_type,
                        thermal_printer_address = :thermal_printer_address,
                        paper_width_mm = :paper_width_mm,
                        is_primary = :is_primary
                      WHERE id = :id";

            $stmt = $this->db->prepare($query);
            $data['logo'] = $logo;
            $this->bindConfigParams($stmt, $data);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);

            if ($stmt->execute()) {
                $this->ensureOnePrimary();
                return ['success' => true, 'message' => 'Configuración actualizada correctamente.'];
            }

            return ['success' => false, 'message' => 'No se pudo actualizar la configuración.'];
        } catch (PDOException $e) {
            error_log('ConfiguracionModel::update: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error al actualizar en base de datos.'];
        }
    }

    public function delete($id) {
        $existing = $this->getById($id);
        if (!$existing) {
            return ['success' => false, 'message' => 'Configuración no encontrada.'];
        }

        $count = $this->countAll();
        if ($count <= 1) {
            return ['success' => false, 'message' => 'No puede eliminar la única configuración del sistema.'];
        }

        $query = "DELETE FROM configuration WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);

        if ($stmt->execute()) {
            if (!empty($existing['logo'])) {
                $this->deleteLogoFile($existing['logo']);
            }
            $this->ensureOnePrimary();
            return ['success' => true, 'message' => 'Configuración eliminada correctamente.'];
        }

        return ['success' => false, 'message' => 'No se pudo eliminar la configuración.'];
    }

    public function validateInput(array $input, $isUpdate = false) {
        $errors = [];

        if (trim($input['company_name'] ?? '') === '') {
            $errors[] = 'El nombre del negocio es obligatorio.';
        }

        $taxPercentage = (float) ($input['tax_percentage'] ?? 0);
        if ($taxPercentage < 0 || $taxPercentage > 100) {
            $errors[] = 'El porcentaje de impuesto debe estar entre 0 y 100.';
        }

        $paperWidth = (int) ($input['paper_width_mm'] ?? 80);
        if (!in_array($paperWidth, [58, 80], true)) {
            $errors[] = 'El ancho de papel debe ser 58 mm u 80 mm.';
        }

        $printerType = $input['thermal_printer_type'] ?? 'none';
        if (!isset(self::PRINTER_TYPES[$printerType])) {
            $errors[] = 'Tipo de impresora no válido.';
        }

        if ($printerType !== 'none' && trim($input['thermal_printer_name'] ?? '') === '') {
            $errors[] = 'Indique el nombre de la impresora térmica.';
        }

        if ($printerType === 'network' && trim($input['thermal_printer_address'] ?? '') === '') {
            $errors[] = 'Indique la dirección IP de la impresora en red.';
        }

        return $errors;
    }

    public function sanitizeInput(array $input) {
        return [
            'company_name'             => trim($input['company_name'] ?? ''),
            'tax_id'                   => trim($input['tax_id'] ?? ''),
            'address'                  => trim($input['address'] ?? ''),
            'phone'                    => trim($input['phone'] ?? ''),
            'email'                    => trim($input['email'] ?? ''),
            'currency_symbol'          => trim($input['currency_symbol'] ?? '$') ?: '$',
            'tax_percentage'           => round((float) ($input['tax_percentage'] ?? 0), 2),
            'tax_name'                 => trim($input['tax_name'] ?? 'IVA') ?: 'IVA',
            'tax_enabled'              => !empty($input['tax_enabled']) ? 1 : 0,
            'thermal_printer_name'     => trim($input['thermal_printer_name'] ?? '') ?: null,
            'thermal_printer_type'     => $input['thermal_printer_type'] ?? 'none',
            'thermal_printer_address'  => trim($input['thermal_printer_address'] ?? '') ?: null,
            'paper_width_mm'           => (int) ($input['paper_width_mm'] ?? 80),
            'is_primary'               => !empty($input['is_primary']) ? 1 : 0,
            'logo'                     => $input['logo'] ?? null
        ];
    }

    public function uploadLogo(array $file, $currentLogo = null) {
        if (empty($file['name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['success' => true, 'path' => $currentLogo];
        }

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => 'Error al subir el archivo de logo.'];
        }

        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, $allowed, true)) {
            return ['success' => false, 'message' => 'El logo debe ser JPG, PNG, GIF o WebP.'];
        }

        if ($file['size'] > 2 * 1024 * 1024) {
            return ['success' => false, 'message' => 'El logo no puede superar 2 MB.'];
        }

        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'logo_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . strtolower($ext);
        $destination = $this->uploadDir . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            return ['success' => false, 'message' => 'No se pudo guardar el logo.'];
        }

        if ($currentLogo) {
            $this->deleteLogoFile($currentLogo);
        }

        return ['success' => true, 'path' => 'uploads/logos/' . $filename];
    }

    public function getLogoUrl($logoPath) {
        if (empty($logoPath)) {
            return null;
        }
        return URL . $logoPath;
    }

    public function countAll() {
        $stmt = $this->db->query('SELECT COUNT(*) AS total FROM configuration');
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int) ($row['total'] ?? 0);
    }

    private function bindConfigParams($stmt, array $data) {
        $stmt->bindValue(':company_name', $data['company_name'], PDO::PARAM_STR);
        $stmt->bindValue(':tax_id', $data['tax_id'] ?: null, $data['tax_id'] ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindValue(':address', $data['address'] ?: null, $data['address'] ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindValue(':phone', $data['phone'] ?: null, $data['phone'] ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindValue(':email', $data['email'] ?: null, $data['email'] ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindValue(':currency_symbol', $data['currency_symbol'], PDO::PARAM_STR);
        $stmt->bindValue(':tax_percentage', $data['tax_percentage']);
        $stmt->bindValue(':tax_name', $data['tax_name'], PDO::PARAM_STR);
        $stmt->bindValue(':tax_enabled', (int) $data['tax_enabled'], PDO::PARAM_INT);
        $stmt->bindValue(':logo', $data['logo'] ?? null, !empty($data['logo']) ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindValue(':thermal_printer_name', $data['thermal_printer_name'], $data['thermal_printer_name'] ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindValue(':thermal_printer_type', $data['thermal_printer_type'], PDO::PARAM_STR);
        $stmt->bindValue(':thermal_printer_address', $data['thermal_printer_address'], $data['thermal_printer_address'] ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindValue(':paper_width_mm', (int) $data['paper_width_mm'], PDO::PARAM_INT);
        $stmt->bindValue(':is_primary', (int) $data['is_primary'], PDO::PARAM_INT);
    }

    private function clearPrimaryFlag($exceptId = null) {
        $query = 'UPDATE configuration SET is_primary = 0';
        if ($exceptId) {
            $query .= ' WHERE id != :id';
        }
        $stmt = $this->db->prepare($query);
        if ($exceptId) {
            $stmt->bindParam(':id', $exceptId, PDO::PARAM_INT);
        }
        $stmt->execute();
    }

    private function ensureOnePrimary() {
        $query = "SELECT COUNT(*) AS total FROM configuration WHERE is_primary = 1";
        $stmt = $this->db->query($query);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ((int) ($row['total'] ?? 0) === 0) {
            $this->db->exec('UPDATE configuration SET is_primary = 1 ORDER BY id ASC LIMIT 1');
        }
    }

    private function deleteLogoFile($logoPath) {
        $fullPath = dirname(__DIR__) . '/' . ltrim($logoPath, '/');
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    private function getDefaults() {
        return [
            'company_name'            => APP_NAME,
            'tax_id'                  => '',
            'address'                 => '',
            'phone'                   => '',
            'email'                   => '',
            'currency_symbol'         => '$',
            'tax_percentage'          => 0,
            'tax_name'                => 'IVA',
            'tax_enabled'             => 1,
            'logo'                    => null,
            'thermal_printer_name'    => null,
            'thermal_printer_type'    => 'none',
            'thermal_printer_address' => null,
            'paper_width_mm'          => 80,
            'is_primary'              => 1
        ];
    }
}
