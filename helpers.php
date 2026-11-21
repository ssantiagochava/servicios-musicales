<?php
// Utilidades compartidas por las vistas.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e(?string $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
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
