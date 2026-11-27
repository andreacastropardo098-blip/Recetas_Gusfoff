<?php
require_once __DIR__ . "/../modelo/Usuario.php";
require_once __DIR__ . "/../modelo/UsuarioDao.php";
require_once __DIR__ . "/../modelo/AccesoDao.php";

class AuthController
{
    private $dao;
    private $accesos;

    public function __construct($conexion)
    {
        $this->dao = new UsuarioDao($conexion);
        $this->accesos = new AccesoDao($conexion);
    }

    // Comprueba la contraseña. Acepta el hash correcto (password_hash) y, por compatibilidad,
    // una clave guardada en texto plano en la base de datos (que era la causa del error de login):
    // si coincide, se convierte automáticamente a hash seguro.
    private function claveCorrecta($usuario, $clave)
    {
        $guardada = (string) $usuario->getClave_hash();
        if ($guardada === "") {
            return false;
        }
        if (password_get_info($guardada)["algo"] !== null) {
            return password_verify($clave, $guardada);
        }
        if (hash_equals($guardada, $clave)) {
            $this->dao->actualizarClaveHash($usuario->getId_usuario(), password_hash($clave, PASSWORD_DEFAULT));
            return true;
        }
        return false;
    }

    // INICIAR SESIÓN
    public function login()
    {
        if (Sesion::estaLogueado()) {
            header("Location: " . (Sesion::esAdmin() ? "index.php?accion=admin_panel" : "index.php"));
            exit;
        }

        $errores = [];
        $correo = "";

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $correo = trim($_POST["correo"] ?? "");
            $clave = $_POST["clave"] ?? "";

            if (!Validador::correo($correo)) {
                $errores[] = "Escribe un correo válido.";
            }
            if (!is_string($clave) || $clave === "") {
                $errores[] = "Escribe tu contraseña.";
            }

            if (empty($errores)) {
                $usuario = $this->dao->buscarPorCorreo($correo);

                if ($usuario === null || !$this->claveCorrecta($usuario, $clave)) {
                    $errores[] = "Correo o contraseña incorrectos.";
                    $this->accesos->registrar("fallido", $correo, $usuario ? $usuario->getId_usuario() : null, $usuario ? $usuario->getNombre() : null, $usuario ? $usuario->getRol() : null);
                } elseif (!$usuario->getActivo()) {
                    $errores[] = "Tu cuenta está desactivada. Comunícate con el administrador.";
                    $this->accesos->registrar("fallido", $correo, $usuario->getId_usuario(), $usuario->getNombre(), $usuario->getRol());
                } else {
                    Sesion::iniciar($usuario);
                    $this->accesos->registrar("ingreso", $usuario->getCorreo(), $usuario->getId_usuario(), $usuario->getNombre(), $usuario->getRol());
                    Sesion::flash("success", "¡Bienvenido, " . $usuario->getNombre() . "!");
                    header("Location: " . ($usuario->getRol() === "administrador" ? "index.php?accion=admin_panel" : "index.php"));
                    exit;
                }
            }
        }
        require __DIR__ . "/../vista/auth/login.php";
    }

    // REGISTRO DE UN NUEVO USUARIO (rol "usuario")
    public function registro()
    {
        if (Sesion::estaLogueado()) {
            header("Location: index.php");
            exit;
        }

        $errores = [];
        $nombre = "";
        $correo = "";

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $nombre = trim($_POST["nombre"] ?? "");
            $correo = trim($_POST["correo"] ?? "");
            $clave = $_POST["clave"] ?? "";
            $confirmar = $_POST["confirmar"] ?? "";

            if (!Validador::texto($nombre, 2, 100)) {
                $errores[] = "El nombre debe tener entre 2 y 100 caracteres.";
            }
            if (!Validador::correo($correo)) {
                $errores[] = "Escribe un correo válido.";
            } elseif ($this->dao->buscarPorCorreo($correo) !== null) {
                $errores[] = "Ya existe una cuenta con ese correo.";
            }
            if (!Validador::clave($clave)) {
                $errores[] = "La contraseña debe tener al menos 6 caracteres, con letras y números.";
            }
            if ($clave !== $confirmar) {
                $errores[] = "Las contraseñas no coinciden.";
            }

            if (empty($errores)) {
                $id = $this->dao->crear($nombre, $correo, $clave);
                $nuevo = $this->dao->buscarPorId($id);
                Sesion::iniciar($nuevo);
                $this->accesos->registrar("ingreso", $nuevo->getCorreo(), $nuevo->getId_usuario(), $nuevo->getNombre(), $nuevo->getRol());
                Sesion::flash("success", "¡Cuenta creada! Ya puedes buscar tus recetas.");
                header("Location: index.php");
                exit;
            }
        }
        require __DIR__ . "/../vista/auth/registro.php";
    }

    // CERRAR SESIÓN
    public function salir()
    {
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $u = Sesion::usuario();
            if ($u) {
                $this->accesos->registrar("salida", $u["correo"], $u["id"], $u["nombre"], $u["rol"]);
            }
            Sesion::cerrar();
            Sesion::flash("info", "Cerraste sesión correctamente.");
        }
        header("Location: index.php");
        exit;
    }
}
