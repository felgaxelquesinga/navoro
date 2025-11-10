<?php
require_once __DIR__ . '/Database.php';

class UsuarioController {
    private mysqli $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function obtenerUsuarios(): array {
        $result = $this->db->query("SELECT id_usuario, nombre, apellido, email FROM usuario");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function eliminarUsuario(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM usuario WHERE id_usuario = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }
}
