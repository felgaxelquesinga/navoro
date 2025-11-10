<?php
// src/UserRepository.php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';

final class UserRepository {
    public function __construct(private Database $db) {}

public function create(
    string $nombre,
    string $apellido,
    string $email,
    string $contrasena,
    string $telefono,
    string $rol // "cliente" o "proveedor"
): int {
    // insertar usuario
    $sql = "INSERT INTO usuario (nombre, apellido, email, contrasena, fecha_registro, telefono)
            VALUES (?, ?, ?, ?, CURDATE(), ?)";
    $stmt = $this->db->prepare($sql);
    $stmt->bind_param('sssss', $nombre, $apellido, $email, $contrasena, $telefono);
    $stmt->execute();
    $id_usuario = $this->db->getInsertId();
    $stmt->close();

    if (!$id_usuario) {
        throw new \Exception("No se pudo obtener el ID del usuario insertado.");
    }

    // insertar en cliente/proveedor según rol
    if ($rol === 'cliente') {
        $sql = "INSERT INTO cliente (id_usuario) VALUES (?)";
    } else {
        $sql = "INSERT INTO proveedor (id_usuario) VALUES (?)";
    }

    $stmt = $this->db->prepare($sql);
    $stmt->bind_param('i', $id_usuario);
    if (!$stmt->execute()) {
        throw new \Exception("Error al insertar en tabla $rol: " . $stmt->error);
    }
    $stmt->close();

    return $id_usuario;
}



    public function findByEmail(string $email): ?array {
        $sql = "SELECT * FROM usuario WHERE email = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }
}
