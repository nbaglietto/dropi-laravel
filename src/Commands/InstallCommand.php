<?php

namespace Dropi\Laravel\Commands;

use Illuminate\Console\Command;

class InstallCommand extends Command
{
    protected $signature = 'dropi:install';
    protected $description = 'Instalar y configurar Dropi Laravel';

    public function handle(): int
    {
        $this->info('🏁 Instalando Dropi Laravel...');
        
        // Publicar configuración
        $this->call('vendor:publish', [
            '--tag' => 'dropi-config',
            '--force' => true,
        ]);
        
        // Publicar migraciones
        $this->call('vendor:publish', [
            '--tag' => 'dropi-migrations',
        ]);
        
        // Ejecutar migraciones
        $this->call('migrate');
        
        $this->newLine();
        $this->info('✅ Instalación completada!');
        $this->newLine();
        $this->warn('Próximos pasos:');
        $this->line('1. Agrega DROPI_ACCESS_TOKEN a tu archivo .env');
        $this->line('2. Obtén tu token desde: https://app.dropi.ar/settings/api');
        $this->line('3. Ejecuta: php artisan dropi:sync-products');
        
        return self::SUCCESS;
    }
}