<?php

return [
    'alerts' => [
        'enabled' => filter_var(env('SECURITY_ALERTS_ENABLED', true), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? true,
        'window_minutes' => (int) env('SECURITY_ALERTS_WINDOW_MINUTES', 15),
        'denials' => [
            'threshold' => (int) env('SECURITY_DENIAL_THRESHOLD', 5),
            'events' => [
                'login.failed', 'login.disabled', 'mfa.failed', 'session.revoked',
                'privilege.denied', 'version.download.denied', 'version.preview.denied', 'entrega.descarga.denied',
            ],
        ],
        'privileges' => [
            'threshold' => (int) env('SECURITY_PRIVILEGE_THRESHOLD', 1),
            'events' => [
                'privilege.granted', 'privilege.revoked', 'document.grant', 'document.revoke',
                'auditoria.autorizada', 'auditoria.revocada', 'suplencia.activada', 'suplencia.revocada',
                'bootstrap.recovered', 'mfa.reset',
            ],
        ],
    ],
];
