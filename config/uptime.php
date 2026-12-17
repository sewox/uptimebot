<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Kontrol kayıtlarının saklama süresi
    |--------------------------------------------------------------------------
    */
    'check_retention_days' => (int) env('UPTIME_CHECK_RETENTION_DAYS', 90),

    /*
    |--------------------------------------------------------------------------
    | İzin verilen kontrol aralıkları (saniye)
    |--------------------------------------------------------------------------
    */
    'allowed_intervals' => [60, 120, 300, 600, 900, 1800, 3600],

    /*
    |--------------------------------------------------------------------------
    | Uygulama güncelleme kontrolü
    |--------------------------------------------------------------------------
    */
    'updates' => [
        'repository' => env('UPTIMEBOT_UPDATE_REPOSITORY', 'sewox/uptimebot'),
        'check_interval' => env('UPTIMEBOT_UPDATE_CHECK_CRON', '0 23 * * 0'),

        /*
        | Güncelleme sonrası sunucuda çalıştırılması gereken komut.
        | Boş bırakılırsa çalışma ortamına göre varsayılan önerilir
        | (Kubernetes: rollout, Docker: compose, diğer: git pull).
        */
        'deploy_command' => env('UPTIMEBOT_UPDATE_DEPLOY_COMMAND'),
    ],

    /*
    | Onaylanmamış (veya ertelemesi dolmuş) açık kesintiler için hatırlatma aralığı (dakika).
    | 0 veya negatif değer hatırlatmaları devre dışı bırakır.
    */
    'incident_reminder_minutes' => (int) env('UPTIMEBOT_INCIDENT_REMINDER_MINUTES', 60),

    /*
    | Otomatik yedeklerin saklanma süresi (gün)
    */
    'backup_retention_days' => (int) env('UPTIMEBOT_BACKUP_RETENTION_DAYS', 30),

    /*
    | Varsayılan Docker API ucu (Containerlar sayfası ve Docker monitörleri için)
    */
    'docker_endpoint' => env('UPTIMEBOT_DOCKER_ENDPOINT', 'unix:///var/run/docker.sock'),
];
