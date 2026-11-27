<?php
// Registro de accesos: quién ingresó, cuándo y desde dónde.
// Si algo falla aquí, NUNCA debe impedir que alguien inicie sesión.
class AccesoDao
{
    private $conexion;

    public function __construct($conexion)
    {
        $this->conexion = $conexion;
        $this->asegurarTabla();
    }

    // Crea la tabla automáticamente si todavía no existe en la base de datos
    private function asegurarTabla()
    {
        try {
            $this->conexion->exec("CREATE TABLE IF NOT EXISTS accesos (
                id_acceso int(11) NOT NULL AUTO_INCREMENT,
                id_usuario int(11) DEFAULT NULL,
                correo varchar(120) NOT NULL,
                nombre varchar(100) DEFAULT NULL,
                rol varchar(20) DEFAULT NULL,
                evento enum('ingreso','fallido','salida') NOT NULL DEFAULT 'ingreso',
                ip varchar(45) DEFAULT NULL,
                navegador varchar(255) DEFAULT NULL,
                fecha timestamp NOT NULL DEFAULT current_timestamp(),
                PRIMARY KEY (id_acceso),
                KEY id_usuario (id_usuario),
                KEY fecha (fecha)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } catch (Throwable $e) {
            // se ignora: el registro es opcional
        }
    }

    // $evento: ingreso | fallido | salida
    public function registrar($evento, $correo, $idUsuario = null, $nombre = null, $rol = null)
    {
        try {
            $sql = "INSERT INTO accesos (id_usuario, correo, nombre, rol, evento, ip, navegador)
                    VALUES (:i, :c, :n, :r, :e, :ip, :nav)";
            $this->conexion->prepare($sql)->execute([
                "i"   => $idUsuario ? (int) $idUsuario : null,
                "c"   => mb_substr((string) $correo, 0, 120),
                "n"   => $nombre !== null ? mb_substr((string) $nombre, 0, 100) : null,
                "r"   => $rol,
                "e"   => $evento,
                "ip"  => mb_substr($_SERVER["REMOTE_ADDR"] ?? "", 0, 45),
                "nav" => mb_substr($_SERVER["HTTP_USER_AGENT"] ?? "", 0, 255)
            ]);
        } catch (Throwable $e) {
            // se ignora
        }
    }

    // Lista con filtros para el panel del administrador
    public function listar($filtros = [], $limite = 200)
    {
        try {
            $where = "WHERE 1=1";
            $p = [];
            if (!empty($filtros["q"])) {
                $where .= " AND (correo LIKE ? OR nombre LIKE ?)";
                $p[] = "%" . $filtros["q"] . "%";
                $p[] = "%" . $filtros["q"] . "%";
            }
            if (!empty($filtros["evento"])) {
                $where .= " AND evento = ?";
                $p[] = $filtros["evento"];
            }
            $sql = "SELECT * FROM accesos $where ORDER BY fecha DESC, id_acceso DESC LIMIT " . (int) $limite;
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute($p);
            return $stmt->fetchAll();
        } catch (Throwable $e) {
            return [];
        }
    }

    public function ultimos($n = 5)
    {
        return $this->listar(["evento" => "ingreso"], $n);
    }

    public function resumen()
    {
        $r = ["hoy" => 0, "fallidos_hoy" => 0];
        try {
            $r["hoy"] = (int) $this->conexion->query("SELECT COUNT(*) FROM accesos WHERE evento='ingreso' AND DATE(fecha)=CURDATE()")->fetchColumn();
            $r["fallidos_hoy"] = (int) $this->conexion->query("SELECT COUNT(*) FROM accesos WHERE evento='fallido' AND DATE(fecha)=CURDATE()")->fetchColumn();
        } catch (Throwable $e) {
        }
        return $r;
    }
}
