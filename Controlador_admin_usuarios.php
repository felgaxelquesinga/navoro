<?php
// src/Controlador_admin_usuarios.php
require_once __DIR__ . '/Database.php';

class Controlador_admin_usuarios {
    private mysqli $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function obtenerUsuarios(): array {
        $result = $this->db->query("SELECT id_usuario, nombre, apellido, email FROM usuario");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function eliminarUsuario($id) {
        $this->db->begin_transaction();
        try {
            // ✅ Si el ID recibido es un id_proveedor, obtener su id_usuario real
            $stmtCheckProv = $this->db->prepare("SELECT id_usuario FROM proveedor WHERE id_proveedor = ? LIMIT 1");
            if ($stmtCheckProv) {
                $stmtCheckProv->bind_param('i', $id);
                $stmtCheckProv->execute();
                $resCheck = $stmtCheckProv->get_result();
                if ($resCheck && $rowCheck = $resCheck->fetch_assoc()) {
                    $id = (int)$rowCheck['id_usuario']; // convertir a id_usuario
                }
                $stmtCheckProv->close();
            }

            // Helper para borrar archivos de uploads
            $deleteUploadFile = function(string $archivo) {
                $archivo = trim((string)$archivo);
                if ($archivo === '' || $archivo === '0' || strtolower($archivo) === 'null') {
                    return;
                }
                $candidates = [
                    __DIR__ . '/../public/' . ltrim($archivo, '/'),
                    __DIR__ . '/../public/uploads/' . basename($archivo),
                    __DIR__ . '/uploads/' . basename($archivo),
                    __DIR__ . '/../uploads/' . basename($archivo),
                ];
                foreach ($candidates as $f) {
                    if (file_exists($f) && is_file($f)) {
                        @unlink($f);
                    }
                }
            };

            // 1) Si es proveedor: obtener id_proveedor
            $stmt = $this->db->prepare("SELECT id_proveedor FROM proveedor WHERE id_usuario = ? LIMIT 1");
            if (!$stmt) throw new RuntimeException("Prepare failed (select proveedor): " . $this->db->error);
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $res = $stmt->get_result();
            $provRow = $res ? $res->fetch_assoc() : null;
            $stmt->close();

            if ($provRow && isset($provRow['id_proveedor'])) {
                $id_proveedor = (int)$provRow['id_proveedor'];

                // eliminar mensajes de conversaciones donde el proveedor participa
                $stmtM = $this->db->prepare("
                    DELETE m FROM mensaje m
                    JOIN conversacion c ON m.id_conversacion = c.id_conversacion
                    WHERE c.id_proveedor = ?
                ");
                if ($stmtM) {
                    $stmtM->bind_param('i', $id_proveedor);
                    $stmtM->execute();
                    $stmtM->close();
                }

                // eliminar conversaciones del proveedor
                $stmtC = $this->db->prepare("DELETE FROM conversacion WHERE id_proveedor = ?");
                if ($stmtC) {
                    $stmtC->bind_param('i', $id_proveedor);
                    $stmtC->execute();
                    $stmtC->close();
                }

                // eliminar reservas del proveedor
                $stmtR = $this->db->prepare("DELETE FROM reserva WHERE id_proveedor = ?");
                if ($stmtR) {
                    $stmtR->bind_param('i', $id_proveedor);
                    $stmtR->execute();
                    $stmtR->close();
                }

                // eliminar servicios del proveedor
                $stmtGetServ = $this->db->prepare("SELECT id_servicio, imagen FROM servicio WHERE id_proveedor = ?");
                if ($stmtGetServ) {
                    $stmtGetServ->bind_param('i', $id_proveedor);
                    $stmtGetServ->execute();
                    $resServ = $stmtGetServ->get_result();
                    $servIds = [];
                    while ($r = $resServ->fetch_assoc()) {
                        $servIds[] = (int)$r['id_servicio'];
                        if (!empty($r['imagen'])) $deleteUploadFile($r['imagen']);
                    }
                    $stmtGetServ->close();

                    foreach ($servIds as $sid) {
                        $stmt1 = $this->db->prepare("
                            DELETE m FROM mensaje m
                            JOIN conversacion c ON m.id_conversacion = c.id_conversacion
                            WHERE c.id_servicio = ?
                        ");
                        if ($stmt1) {
                            $stmt1->bind_param('i', $sid);
                            $stmt1->execute();
                            $stmt1->close();
                        }

                        $stmt2 = $this->db->prepare("DELETE FROM conversacion WHERE id_servicio = ?");
                        if ($stmt2) {
                            $stmt2->bind_param('i', $sid);
                            $stmt2->execute();
                            $stmt2->close();
                        }

                        $stmt3 = $this->db->prepare("UPDATE reserva SET id_servicio = NULL WHERE id_servicio = ?");
                        if ($stmt3) {
                            $stmt3->bind_param('i', $sid);
                            $stmt3->execute();
                            $stmt3->close();
                        }

                        $stmt4 = $this->db->prepare("DELETE FROM servicio WHERE id_servicio = ?");
                        if ($stmt4) {
                            $stmt4->bind_param('i', $sid);
                            $stmt4->execute();
                            $stmt4->close();
                        }
                    }
                }

                // eliminar proveedor (primero antes de usuario)
                $stmtDelProv = $this->db->prepare("DELETE FROM proveedor WHERE id_proveedor = ?");
                if ($stmtDelProv) {
                    $stmtDelProv->bind_param('i', $id_proveedor);
                    $stmtDelProv->execute();
                    $stmtDelProv->close();
                }

                // eliminar posibles fotos de proveedor
                $uploadsDir = __DIR__ . '/../public/uploads/';
                foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                    $f = $uploadsDir . 'provider_' . $id_proveedor . '.' . $ext;
                    if (file_exists($f)) @unlink($f);
                }
            }

            // 2) Si es cliente: eliminar sus datos
            $stmt = $this->db->prepare("SELECT id_cliente FROM cliente WHERE id_usuario = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $res = $stmt->get_result();
                $cliRow = $res ? $res->fetch_assoc() : null;
                $stmt->close();

                if ($cliRow && isset($cliRow['id_cliente'])) {
                    $id_cliente = (int)$cliRow['id_cliente'];

                    // eliminar reservas y reseñas del cliente
                    $stmtRes = $this->db->prepare("DELETE FROM reserva WHERE id_cliente = ?");
                    if ($stmtRes) {
                        $stmtRes->bind_param('i', $id_cliente);
                        $stmtRes->execute();
                        $stmtRes->close();
                    }

                    $stmtDelResenas = $this->db->prepare("DELETE FROM resena WHERE id_cliente = ?");
                    if ($stmtDelResenas) {
                        $stmtDelResenas->bind_param('i', $id_cliente);
                        $stmtDelResenas->execute();
                        $stmtDelResenas->close();
                    }

                    // eliminar cliente
                    $stmtDelCli = $this->db->prepare("DELETE FROM cliente WHERE id_cliente = ?");
                    if ($stmtDelCli) {
                        $stmtDelCli->bind_param('i', $id_cliente);
                        $stmtDelCli->execute();
                        $stmtDelCli->close();
                    }
                }
            }

            // 3) Eliminar mensajes restantes
            $stmt = $this->db->prepare("DELETE FROM mensaje WHERE id_usuario = ?");
            if ($stmt) {
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $stmt->close();
            }

            // 4) Eliminar avatar de usuario
            $uploadsDir = __DIR__ . '/../public/uploads/';
            foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                $f = $uploadsDir . 'user_' . $id . '.' . $ext;
                if (file_exists($f)) @unlink($f);
            }

            // 5) 🔹 Borrar usuario (ya sin FK activas)
            $stmt = $this->db->prepare("DELETE FROM usuario WHERE id_usuario = ?");
            if (!$stmt) {
                $this->db->rollback();
                throw new RuntimeException("Prepare failed (delete usuario): " . $this->db->error);
            }
            $stmt->bind_param("i", $id);
            $ok = $stmt->execute();
            $stmt->close();

            if (!$ok) {
                $this->db->rollback();
                return false;
            }

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollback();
            error_log("Controlador_admin_usuarios::eliminarUsuario error: " . $e->getMessage());
            return false;
        }
    }
}
