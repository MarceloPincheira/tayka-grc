<?php

namespace App\Mcp\Console\Commands;

use App\Mcp\Services\Connector;
use Illuminate\Console\Command;
use Laravel\Passport\ClientRepository;

final class RegisterClient extends Command
{
    protected $signature = 'tayka:mcp-client {provider : ChatGPT o Claude} {redirect : URI de retorno exacta}';

    protected $description = 'Registra un cliente OAuth confidencial para consultar Tayka GRC';

    public function handle(ClientRepository $clients): int
    {
        $name = (string) $this->argument('provider');
        $url = (string) $this->argument('redirect');
        if (! Connector::acceptsRedirect($name, $url)) {
            $this->error('El proveedor o la dirección de retorno no son válidos.');

            return self::FAILURE;
        }

        $client = $clients->createAuthorizationCodeGrantClient($name, [$url]);
        $this->line('Cliente OAuth '.$client->id);
        $this->warn('Guarda el secreto en el gestor de credenciales. Solo se muestra una vez.');
        $this->line($client->plainSecret);

        return self::SUCCESS;
    }
}
