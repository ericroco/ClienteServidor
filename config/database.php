<?php
/**
 * Configuración de Base de Datos
 * 
 * Este archivo maneja la conexión al servidor de base de datos PostgreSQL.
 * Demuestra la parte SERVIDOR de la arquitectura Cliente-Servidor.
 * Agregar configuraciones adicionales según sea necesario.
 */

class Database {
    private static $instance = null;
    private $connection;
    
    // Configuración de conexión - SERVIDOR
    // Nota: En macOS con Homebrew, PostgreSQL usa el usuario actual como superusuario
    private const DB_HOST = 'localhost';
    private const DB_NAME = 'gimnasio_db';
    private const DB_USER = 'xavicrip';  // Usuario actual (cambiar si es necesario)
    private const DB_PASS = '';           // Sin contraseña para usuario local
    private const DB_PORT = '5432';

    public static function connectionSettings(): array
    {
        return [
            'host' => self::readEnvironment('DB_HOST', self::DB_HOST),
            'port' => self::readEnvironment('DB_PORT', self::DB_PORT),
            'name' => self::readEnvironment('DB_NAME', self::DB_NAME),
            'user' => self::readEnvironment('DB_USER', self::DB_USER),
            'pass' => self::readEnvironment('DB_PASS', self::DB_PASS),
        ];
    }

    private static function readEnvironment(string $variable, string $default): string
    {
        $value = getenv($variable);

        return ($value === false || $value === '') ? $default : $value;
    }

    /**
     * Constructor privado para implementar patrón Singleton
     * Solo permite una conexión a la base de datos
     */
    private function __construct() {
        try {
            $settings = self::connectionSettings();
            $dsn = "pgsql:host=" . $settings['host'] . ";port=" . $settings['port'] . ";dbname=" . $settings['name'];
            $this->connection = new PDO($dsn, $settings['user'], $settings['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException('No se pudo conectar con la base de datos.', 0, $e);
        }
    }
    
    /**
     * Obtiene la instancia única de la conexión (Singleton)
     * 
     * @return Database Instancia de la conexión
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Obtiene la conexión PDO
     * 
     * @return PDO Conexión a la base de datos
     */
    public function getConnection() {
        return $this->connection;
    }
    
    /**
     * Previene la clonación de la instancia
     */
    private function __clone() {}
    
    /**
     * Previene la deserialización de la instancia
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

