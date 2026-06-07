<?php

class DatabaseModel {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->connect();
    }

    /**
     * Reinicializa la base de datos usando el archivo database.sql
     */
    public function resetDatabase() {
        try {
            $sqlFile = 'database.sql';
            if (!file_exists($sqlFile)) {
                return ['success' => false, 'message' => 'Archivo database.sql no encontrado.'];
            }

            $sql = file_get_contents($sqlFile);
            
            // Desactivar temporalmente las llaves foráneas para poder limpiar
            $this->db->exec("SET FOREIGN_KEY_CHECKS = 0");

            // Obtener todas las tablas existentes y borrarlas
            $result = $this->db->query("SHOW TABLES");
            $tables = $result->fetchAll(PDO::FETCH_COLUMN);
            
            foreach ($tables as $table) {
                $this->db->exec("DROP TABLE IF EXISTS `$table` ");
            }
            
            // Habilitar temporalmente la emulación de preparados para ejecutar múltiples sentencias
            $this->db->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
            
            // Ejecutar el script (ahora sí creará todo de cero)
            $this->db->exec($sql);
            
            // Restaurar configuración original
            $this->db->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
            $this->db->exec("SET FOREIGN_KEY_CHECKS = 1");

            return ['success' => true, 'message' => 'Base de datos reinicializada correctamente.'];
        } catch (PDOException $e) {
            // Asegurarse de restaurar las llaves foráneas incluso si falla
            $this->db->exec("SET FOREIGN_KEY_CHECKS = 1");
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    /**
     * Genera un backup de la base de datos (Estructura y Datos)
     */
    public function createBackup() {
        try {
            $tables = [];
            $result = $this->db->query("SHOW TABLES");
            while ($row = $result->fetch(PDO::FETCH_NUM)) {
                $tables[] = $row[0];
            }

            $return = "-- MOKANA POS BACKUP\n";
            $return .= "-- Fecha: " . date('Y-m-d H:i:s') . "\n\n";
            $return .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";

            foreach ($tables as $table) {
                // Estructura
                $result = $this->db->query("SHOW CREATE TABLE $table");
                if ($result) {
                    $row = $result->fetch(PDO::FETCH_NUM);
                    if ($row && isset($row[1])) {
                        $return .= "\n\n" . $row[1] . ";\n\n";
                    }
                }

                // Datos
                $result = $this->db->query("SELECT * FROM $table");
                $num_fields = $result->columnCount();

                while ($row = $result->fetch(PDO::FETCH_NUM)) {
                    $return .= "INSERT INTO $table VALUES(";
                    for ($j = 0; $j < $num_fields; $j++) {
                        if ($row[$j] !== null) {
                            $val = addslashes((string)$row[$j]);
                            $val = str_replace("\n", "\\n", $val);
                            $return .= '"' . $val . '"';
                        } else {
                            $return .= 'NULL';
                        }
                        if ($j < ($num_fields - 1)) {
                            $return .= ',';
                        }
                    }
                    $return .= ");\n";
                }
            }

            $return .= "\nSET FOREIGN_KEY_CHECKS = 1;";

            $backupDir = 'backups/';
            if (!is_dir($backupDir)) {
                mkdir($backupDir, 0777, true);
            }

            $fileName = 'backup_' . date('Ymd_His') . '.sql';
            file_put_contents($backupDir . $fileName, $return);

            return ['success' => true, 'fileName' => $fileName];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Carga un respaldo desde un archivo SQL
     */
    public function restoreBackup($filePath) {
        try {
            if (!file_exists($filePath)) {
                return ['success' => false, 'message' => 'Archivo no encontrado.'];
            }

            $sql = file_get_contents($filePath);
            
            $this->db->exec("SET FOREIGN_KEY_CHECKS = 0");

            // Habilitar temporalmente la emulación de preparados para ejecutar múltiples sentencias
            $this->db->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
            
            $this->db->exec($sql);

            // Restaurar configuración original
            $this->db->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
            $this->db->exec("SET FOREIGN_KEY_CHECKS = 1");

            return ['success' => true, 'message' => 'Respaldo cargado correctamente.'];
        } catch (PDOException $e) {
            $this->db->exec("SET FOREIGN_KEY_CHECKS = 1");
            return ['success' => false, 'message' => 'Error al restaurar: ' . $e->getMessage()];
        }
    }

    public function getBackupsList() {
        $backupDir = 'backups/';
        if (!is_dir($backupDir)) return [];

        $files = array_diff(scandir($backupDir, SCANDIR_SORT_DESCENDING), array('..', '.'));
        $list = [];
        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) === 'sql') {
                $list[] = [
                    'name' => $file,
                    'date' => date('Y-m-d H:i:s', filemtime($backupDir . $file)),
                    'size' => round(filesize($backupDir . $file) / 1024, 2) . ' KB'
                ];
            }
        }
        return $list;
    }
}
