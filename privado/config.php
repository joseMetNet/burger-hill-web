<?php
/* Configuración del AMBIENTE DE DEMOSTRACIÓN en Vercel (datos inventados, base SQLite temporal).
   No usar en BanaHosting: allá va bh-config.php con MySQL. */
return [
    'db' => ['driver' => 'sqlite', 'ruta' => sys_get_temp_dir() . '/bh-demo-v1.sqlite'],
    'demo' => true,
    'demo_usuarios' => [
        // usuario, nombre, rol, sede, contraseña
        ['admin', 'José (demo)', 'super', 'todas', 'Parche-Admin-2026'],
        ['tienda', 'Operario (demo)', 'operario', 'todas', 'Parche-Tienda-2026'],
    ],
    'clave_instalacion' => 'demo-sin-instalacion-' . 'x9Qm2Lp7Vr',
    'ga4' => ['property_id' => '', 'credenciales' => ''],
    'zona_horaria' => 'America/Bogota',
];
