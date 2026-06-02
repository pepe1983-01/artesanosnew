<?php
class Database {
    private $host = "localhost";
    private $db_name = "artesanos_db";
    private $username = "root";
    private $password = "";
    
    // Almacenamos la conexión de forma estática para que todas las instancias de Database compartan el mismo recurso
    private static $sharedConn = null;

    public function getConnection() {
        // Si ya existe una conexión, validamos que siga activa (Ping)
        if (self::$sharedConn !== null) {
            try {
                // Ejecutamos una consulta mínima para verificar la salud de la conexión
                self::$sharedConn->query("SELECT 1");
                return self::$sharedConn;
            } catch (PDOException $e) {
                // Si falla el ping (ej. "server has gone away"), descartamos la conexión corrupta
                self::$sharedConn = null;
                error_log("Reconnect triggered: " . $e->getMessage());
            }
        }

        try {
            // Empleamos utf8mb4 según fue definido en la BDD para evitar problemas con emojis u otros caracteres
            self::$sharedConn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4", 
                $this->username, 
                $this->password,
                [
                    // Forzar que PDO lance excepciones en caso de error (buena práctica para manejo de errores)
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    // Devolvemos prepared statements por defecto (estabilidad)
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    // Habilitamos la emulación de prepares temporalmente si hay cortes, 
                    // aunque false es más seguro, en local con XAMPP suele ser más estable en true ante cortes de socket
                    PDO::ATTR_EMULATE_PREPARES => true 
                ]
            );
            
        } catch(PDOException $exception) {
            // En entorno de producción, sería mejor registrar este error en un log y no mostrarlo directamente
            error_log("Connection error: " . $exception->getMessage());
            die("Error de conexión a la base de datos.");
        }
        return self::$sharedConn;
    }
}
?>
