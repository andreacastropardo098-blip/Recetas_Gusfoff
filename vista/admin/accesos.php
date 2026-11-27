<?php
// Registro de accesos (solo administrador). Variables: $lista, $filtros, $resumenAccesos
$titulo = "Accesos";
$pagina = "admin";
$seccion = "accesos";
require __DIR__ . "/../plantilla/encabezado.php";
$etiquetas = [
    "ingreso" => ['<span class="badge text-bg-success">Ingreso</span>'],
    "fallido" => ['<span class="badge text-bg-danger">Intento fallido</span>'],
    "salida"  => ['<span class="badge text-bg-secondary">Salida</span>']
];
?>

<main class="container py-4">
    <h2 class="mb-3">Accesos al sistema</h2>
    <?php require __DIR__ . "/menu.php"; ?>

    <div class="row g-3 mb-3">
        <div class="col-6"><div class="card tarjeta-dato"><div class="numero"><?= (int) $resumenAccesos["hoy"] ?></div><div>Ingresos hoy</div></div></div>
        <div class="col-6"><div class="card tarjeta-dato"><div class="numero"><?= (int) $resumenAccesos["fallidos_hoy"] ?></div><div>Intentos fallidos hoy</div></div></div>
    </div>

    <form action="index.php" method="get" class="caja-oscura mb-3" novalidate>
        <input type="hidden" name="accion" value="admin_accesos">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-6">
                <label class="form-label small" for="acQ">Nombre o correo</label>
                <input type="search" id="acQ" name="q" class="form-control" maxlength="60" value="<?= e($filtros["q"]) ?>">
            </div>
            <div class="col-8 col-md-4">
                <label class="form-label small" for="acEv">Evento</label>
                <select id="acEv" name="evento" class="form-select">
                    <option value="">Todos</option>
                    <option value="ingreso" <?= $filtros["evento"] === "ingreso" ? "selected" : "" ?>>Ingresos</option>
                    <option value="fallido" <?= $filtros["evento"] === "fallido" ? "selected" : "" ?>>Intentos fallidos</option>
                    <option value="salida" <?= $filtros["evento"] === "salida" ? "selected" : "" ?>>Salidas</option>
                </select>
            </div>
            <div class="col-4 col-md-2 d-grid"><button class="btn btn-gustoff" type="submit">Filtrar</button></div>
        </div>
    </form>

    <div class="table-responsive caja-oscura p-2">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Fecha y hora</th><th>Usuario</th><th>Rol</th><th>Evento</th><th>IP</th></tr></thead>
            <tbody>
                <?php if (empty($lista)): ?>
                    <tr><td colspan="5" class="text-center text-secondary py-4">No hay accesos registrados con esos filtros.</td></tr>
                <?php endif; ?>
                <?php foreach ($lista as $a): ?>
                    <tr>
                        <td class="text-nowrap"><?= e($a["fecha"]) ?></td>
                        <td><?= e($a["nombre"] ?? "—") ?><div class="small text-secondary"><?= e($a["correo"]) ?></div></td>
                        <td><?= ($a["rol"] ?? "") === "administrador" ? "Administrador" : (($a["rol"] ?? "") === "usuario" ? "Usuario" : "—") ?></td>
                        <td><?= $etiquetas[$a["evento"]][0] ?? e($a["evento"]) ?></td>
                        <td class="small text-secondary"><?= e($a["ip"] ?? "") ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="small text-secondary mt-2">Se muestran los últimos 200 registros.</p>
</main>

<?php require __DIR__ . "/../plantilla/pie.php";
