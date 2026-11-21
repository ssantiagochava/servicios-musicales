<?php
// Utilidades compartidas por las vistas.

require_once __DIR__ . '/sesion.php';

function e(?string $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

/** Fecha en el formato de Costa Rica, dd/mm/aaaa (RNF-20). Acepta fechas y fechas con hora. */
function fechaCR(?string $valor): string
{
    $t = ($valor !== null && $valor !== '') ? strtotime($valor) : false;
    return $t === false ? e($valor) : date('d/m/Y', $t);
}

/** Fecha y hora, dd/mm/aaaa HH:mm (RNF-20). */
function fechaHoraCR(?string $valor): string
{
    $t = ($valor !== null && $valor !== '') ? strtotime($valor) : false;
    return $t === false ? e($valor) : date('d/m/Y H:i', $t);
}

// Protección CSRF (RNF-04): un token por sesión que cada formulario POST debe enviar.
function csrfToken(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfCampo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">';
}

function exigirCsrf(): void
{
    $enviado = $_POST['csrf'] ?? '';
    if (!is_string($enviado) || !hash_equals(csrfToken(), $enviado)) {
        http_response_code(400);
        echo 'Solicitud no válida. Vuelve atrás y recarga la página.';
        exit;
    }
}

function redirigir(string $ruta): never
{
    header('Location: /servicios-musicales/' . $ruta);
    exit;
}

// Mensaje de una sola vez entre páginas.
function flash(?string $mensaje = null, string $tipo = 'ok'): ?array
{
    if ($mensaje !== null) {
        $_SESSION['flash'] = ['mensaje' => $mensaje, 'tipo' => $tipo];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function mostrarFlash(): void
{
    $f = flash();
    if ($f) {
        $color = $f['tipo'] === 'ok' ? 'green' : 'red';
        echo '<p style="color: ' . $color . ';">' . e($f['mensaje']) . '</p>';
    }
}
