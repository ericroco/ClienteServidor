<?php

declare(strict_types=1);

namespace Gimnasio\Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class Adr0006DosNodosTest extends TestCase
{
    private const COMPOSE_FILE = 'docker-compose.dos-nodos.yml';
    private const CLIENT_PROXY = 'docker/cliente/default.conf.template';
    private const CLIENT_IP = '172.28.0.10';
    private const SERVER_IP = '172.28.0.20';

    public function testLaBaseSoloEstaEnLaRedDeDatosQueEsInternaYNoPublicaPuertos(): void
    {
        $database = $this->serviceBlock('db');

        $this->assertStringContainsString('red-datos:', $database);
        $this->assertStringNotContainsString('red-nodos:', $database);
        $this->assertStringNotContainsString('ports:', $database);
        $this->assertMatchesRegularExpression('/red-datos:\s*\n\s+name: [^\n]+\n\s+internal: true/', $this->topLevelBlock('networks'));
    }

    public function testElServidorUneLasDosRedesYSoloSeAlcanzaPorElCliente(): void
    {
        $server = $this->serviceBlock('servidor');

        $this->assertStringContainsString('red-nodos:', $server);
        $this->assertStringContainsString('red-datos:', $server);
        $this->assertStringContainsString('ipv4_address: ' . self::SERVER_IP, $server);
        $this->assertStringNotContainsString('ports:', $server);
    }

    public function testElClienteEsNginxConSuPropiaIpYSinCredencialesDeLaBase(): void
    {
        $client = $this->serviceBlock('cliente');

        $this->assertMatchesRegularExpression('/image: nginx/', $client);
        $this->assertStringContainsString('ipv4_address: ' . self::CLIENT_IP, $client);
        $this->assertStringContainsString('red-nodos:', $client);
        $this->assertStringNotContainsString('red-datos:', $client);
        $this->assertStringNotContainsString('DB_', $client);
        $this->assertStringContainsString('ports:', $client);
    }

    public function testElClienteReenviaAlServidorSinEjecutarPhp(): void
    {
        $proxy = ProjectSources::read(self::CLIENT_PROXY);

        $this->assertStringContainsString('proxy_pass ${SERVIDOR_URL};', $proxy);
        $this->assertStringContainsString('X-Forwarded-For', $proxy);
        $this->assertStringNotContainsString('fastcgi_pass', $proxy);
    }

    public function testLaConexionALaBaseSaleDeVariablesDeEntornoQueNoSeVersionan(): void
    {
        $this->assertStringContainsString('getenv(', ProjectSources::read('config/database.php'));
        $this->assertMatchesRegularExpression('/^\.env\r?$/m', ProjectSources::read('.gitignore'));
        $this->assertStringContainsString('DB_PASS=', ProjectSources::read('.env.example'));
    }

    private function serviceBlock(string $service): string
    {
        $services = $this->topLevelBlock('services');
        $pattern = '/^  ' . preg_quote($service, '/') . ':\n(.*?)(?=^  \S|\z)/ms';
        $this->assertSame(1, preg_match($pattern, $services, $match), 'No existe el servicio ' . $service);

        return $match[1];
    }

    private function topLevelBlock(string $key): string
    {
        $compose = str_replace("\r\n", "\n", ProjectSources::read(self::COMPOSE_FILE));
        $pattern = '/^' . preg_quote($key, '/') . ':\n(.*?)(?=^\S|\z)/ms';
        $this->assertSame(1, preg_match($pattern, $compose, $match), 'No existe la sección ' . $key);

        return $match[1];
    }
}
