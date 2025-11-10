<?php
require_once __DIR__ . '/Database.php';

class AdminController {
    private mysqli $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function esAdmin(int $idUsuario): bool {
        $stmt = $this->db->prepare("SELECT id_admin FROM admin WHERE id_usuario = ?");
        $stmt->bind_param("i", $idUsuario);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->num_rows > 0;
    }
}
