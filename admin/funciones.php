<?php
/** Funciones compartidas del panel de empleados. */

function e($valor)
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

function money($valor)
{
    return 'S/ ' . number_format((float)$valor, 2);
}

/** Muestra una pantalla simple cuando el empleado no tiene permiso. */
function negar_acceso($titulo = 'Sin acceso')
{
    global $EMPLEADO;
    $GLOBALS['tituloPagina'] = $titulo;
    $tituloPagina = $titulo;
    require __DIR__ . '/_header.php';
    echo '<main class="section">';
    echo '<section class="panel-card">';
    echo '<h1 class="page-title">NO TIENES ACCESO A ESTA VENTANA</h1>';
    echo '<p class="panel-note">Solicita al administrador que te habilite el permiso para esta opción.</p>';
    echo '<div class="panel-actions"><a class="btn btn-ghost" href="index.php">Volver al panel</a></div>';
    echo '</section>';
    echo '</main>';
    require __DIR__ . '/_footer.php';
    exit;
}
