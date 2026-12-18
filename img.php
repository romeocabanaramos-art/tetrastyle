<?php
/**
 * Generador de imágenes de ejemplo (placeholder) en SVG.
 * Uso:  img.php?n=Camiseta%20básica&bg=%23f2f2f2
 *
 * Cuando tengas fotos reales, solo cambia la URL en el arreglo $productos de index.php.
 */
$n  = isset($_GET['n'])  ? (string)$_GET['n']  : 'Prenda';
$bg = isset($_GET['bg']) ? (string)$_GET['bg'] : '#f2f2f2';

// Seguridad: el color solo puede ser un hex válido
if (!preg_match('/^#[0-9a-fA-F]{6}$/', $bg)) {
    $bg = '#f2f2f2';
}
$n = mb_substr($n, 0, 42, 'UTF-8');

function xesc(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

header('Content-Type: image/svg+xml; charset=utf-8');
header('Cache-Control: public, max-age=86400');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<svg xmlns="http://www.w3.org/2000/svg" width="600" height="800" viewBox="0 0 600 800">
  <rect width="600" height="800" fill="<?= xesc($bg) ?>"/>
  <g fill="none" stroke="#cccccc" stroke-width="7" stroke-linejoin="round">
    <path d="M212 252 L178 304 L138 292 L168 362 L210 352 L210 566 L390 566 L390 352 L432 362 L462 292 L422 304 L388 252 L338 252 Q300 288 262 252 Z"/>
  </g>
  <text x="300" y="648" text-anchor="middle" font-family="Helvetica,Arial,sans-serif" font-size="30" fill="#8a8a8a"><?= xesc($n) ?></text>
  <text x="300" y="686" text-anchor="middle" font-family="Helvetica,Arial,sans-serif" font-size="19" fill="#b8b8b8">imagen de ejemplo</text>
</svg>
