<?php
// Único lugar donde se inicia la sesión PHP (RNF-05).

// Segundos de inactividad tras los cuales la sesión expira.
const SESION_INACTIVIDAD_MAX = 1800; // 30 minutos

function iniciarSesionSegura(): void
{
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 0,                       // la cookie muere al cerrar el navegador
        'path' => '/',
        'httponly' => true,                    // el JavaScript de la página no puede leerla
        'samesite' => 'Lax',                   // no se envía en peticiones POST de otros sitios
        'secure' => !empty($_SERVER['HTTPS']), // solo por HTTPS cuando el sitio usa HTTPS
    ]);
    session_start();
}

iniciarSesionSegura();
