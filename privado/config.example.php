<?php
/*
 * CONFIGURACIÓN DEL PANEL BURGER HILL
 * 1. Copie este archivo FUERA de public_html, en la carpeta de inicio de cPanel,
 *    con el nombre:  bh-config.php   (ej. /home/USUARIO/bh-config.php)
 *    Así las claves nunca quedan expuestas en la web.
 * 2. Complete los datos de abajo.
 */
return [
    // Base de datos (cPanel > Bases de datos MySQL)
    'db' => [
        'host'    => 'localhost',
        'nombre'  => 'USUARIO_burgerhill',
        'usuario' => 'USUARIO_burgerhill',
        'clave'   => 'CLAVE_DE_LA_BASE_DE_DATOS',
    ],

    // Clave de un solo uso para crear el super administrador en /admin/instalar.php
    // (una frase larga cualquiera; después de crear el usuario ya no se usa)
    'clave_instalacion' => 'CAMBIE-ESTA-FRASE-LARGA',

    // Correo de aviso cuando llega una reserva o una opinión (cPanel > Cuentas de correo electrónico)
    'correo' => [
        'activo'     => false,        // cambie a true cuando complete los datos
        'host'       => 'mail.burger-hill.com',
        'puerto'     => 465,          // 465 = SSL, 587 = STARTTLS
        'seguridad'  => 'ssl',        // 'ssl' o 'tls'
        'usuario'    => 'notificaciones@burger-hill.com',   // buzón que envía
        'clave'      => 'CLAVE_DEL_BUZON',
        'de_nombre'  => 'Página web Burger Hill',
        'para'       => [],           // reciben TODO, ej. ['gerencia@correo.com']
        'para_sede'  => [             // reciben solo lo de su sede (opcional)
            'palo' => [],             // Palogrande
            'flo'  => [],             // La Florida
        ],
    ],

    // Google Analytics 4 (opcional: deje 'property_id' vacío y el panel mostrará cómo conectarlo)
    'ga4' => [
        'property_id'  => '570196855',   // ID de la propiedad de Burger Hill en GA4 (no el G-...)
        'credenciales' => '/home/USUARIO/bh-ga4.json',   // llave JSON de la cuenta de servicio
    ],

    // Zona horaria del negocio
    'zona_horaria' => 'America/Bogota',
];
