<?php

return [
    'principal' => [
        'Inicio' => [
            'icono' => 'home',
            'grupos' => [
                'Resumen' => ['Inicio' => ['dashboard']],
            ],
        ],
        'Operación' => [
            'icono' => 'car',
            'grupos' => [
                'Ventas' => ['Registro de ventas' => ['catalogo', 'ventas']],
                'Inventario' => ['Inventario' => ['catalogo', 'productos']],
                'Personal y pagos' => ['Personal y pagos' => ['catalogo', 'pagos_personal']],
                'Cobros y pagos' => ['Cobros y pagos' => ['catalogo', 'pendientes']],
                'Equipos' => [
                    'Activos' => ['catalogo', 'activos'],
                    'Mantenimiento' => ['catalogo', 'mantenimientos'],
                    'Depreciación' => ['activos.depreciacion'],
                ],
            ],
        ],
        'Contabilidad' => [
            'icono' => 'book',
            'grupos' => [
                'Movimientos' => [
                    'Libro diario' => ['diario'],
                    'Libro mayor' => ['mayor'],
                    'Caja' => ['caja'],
                ],
                'Cierre contable' => [
                    'Balanza de comprobación' => ['balanza'],
                    'Hoja de trabajo' => ['hoja'],
                    'Estados financieros' => ['estados'],
                ],
            ],
        ],
        'Costos y servicios' => [
            'icono' => 'wash',
            'grupos' => [
                'Servicios' => [
                    'Costos por servicio' => ['costos'],
                    'Catálogo de servicios' => ['catalogo', 'servicios'],
                ],
            ],
        ],
        'Inversiones' => [
            'icono' => 'trend',
            'grupos' => [
                'Decisiones' => ['Decisiones' => ['decisiones.index']],
                'Alternativas' => [
                    'Registro de alternativas' => ['catalogo', 'alternativas'],
                    'Evaluación económica' => ['evaluacion'],
                    'Comparación' => ['comparar'],
                ],
                'Análisis complementario' => [
                    'Sensibilidad' => ['sensibilidad'],
                    'Reemplazo de equipos' => ['reemplazo'],
                    'Verificación cruzada' => ['verificacion'],
                    'Valor del dinero' => ['valor.tiempo'],
                ],
            ],
        ],
        'Reportes y evidencias' => [
            'icono' => 'evidence',
            'grupos' => [
                'Consultas' => [
                    'Informe y exportaciones' => ['reportes'],
                    'Fuentes y evidencias' => ['fuentes'],
                    'Diagnóstico y conciliación' => ['diagnostico'],
                ],
            ],
        ],
    ],
    'secundaria' => [
        'Configuración' => ['cost', 'empresa'],
        'Historial' => ['ledger', 'historial'],
        'Ayuda' => ['book', 'manual'],
        'Usuarios' => ['users', 'usuarios.index'],
    ],
];
