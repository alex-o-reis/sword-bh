<?php

require_once __DIR__ . '/../../kore/Env.php';
require_once __DIR__ . '/../../kore/Model.php';
require_once __DIR__ . '/../../kore/TenantContext.php';

// Carrega o arquivo .env na raiz da API
Env::load(__DIR__ . '/../../.env');
TenantContext::reset();

// Define o fuso horario padrao do projeto (America/Sao_Paulo - UTC-3)
$appTimezone = (string) Env::get('APP_TIMEZONE', 'America/Sao_Paulo');
date_default_timezone_set($appTimezone ?: 'America/Sao_Paulo');

// Autoloader adicional para helpers e services em app/
spl_autoload_register(function ($className)
{
    $directories = [
        __DIR__ . '/../helpers/',
        __DIR__ . '/../services/',
    ];

    foreach ($directories as $directory)
    {
        $file = $directory . $className . '.php';
        if (file_exists($file))
        {
            require_once $file;
            return;
        }
    }
});

$driver = strtolower((string) Env::get('DB_DRIVER', 'sqlite'));
$driver = $driver === 'sqlite' ? 'sqlite' : 'mysql';
$tenantMode = TenantContext::mode();

$resolveDefaultSqlitePath = static function (): string
{
    $configuredPath = (string) Env::get('DB_DATABASE', 'database/database.sqlite');
    if (
        str_starts_with($configuredPath, '/') ||
        str_starts_with($configuredPath, '\\') ||
        (strlen($configuredPath) > 2 && $configuredPath[1] === ':') ||
        $configuredPath === ':memory:'
    )
    {
        return $configuredPath;
    }

    $cleanPath = ltrim(preg_replace('#^app/#', '', $configuredPath), '/\\');
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $cleanPath);
};

$resolveDefaultMysqlDb = static function (): string
{
    return (string) (Env::get('DB_NAME') ?: Env::get('DB_DATABASE_MYSQL', 'swordbh'));
};

$slug = ($tenantMode === 'subdomain') ? TenantContext::resolveRequestedSlug() : null;

if ($tenantMode === 'subdomain' && $slug !== null)
{
    $dbTarget = TenantContext::buildDbName($slug, $driver);
    TenantContext::setTenant($slug, $dbTarget, $driver);
}
else
{
    $dbTarget = ($driver === 'sqlite') ? $resolveDefaultSqlitePath() : $resolveDefaultMysqlDb();
    if ($tenantMode === 'subdomain')
    {
        TenantContext::setTenant('default', $dbTarget, $driver);
    }
    else
    {
        TenantContext::setStandalone($dbTarget, $driver);
    }
}

$GLOBALS['active_tenant'] = TenantContext::id();
$GLOBALS['active_tenant_db'] = TenantContext::dbName();

if ($driver === 'sqlite')
{
    $dbDir = dirname($dbTarget);
    if (!is_dir($dbDir))
    {
        mkdir($dbDir, 0775, true);
    }
    if (!file_exists($dbTarget) && !str_starts_with($dbTarget, ':memory:'))
    {
        touch($dbTarget);
    }

    try
    {
        Model::init_db($dbTarget, '', '', '', 'utf8mb4', 'sqlite');
    }
    catch (Exception $e)
    {
        if (php_sapi_name() !== 'cli')
        {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => "Falha na conexao com SQLite ($dbTarget): " . $e->getMessage()], JSON_UNESCAPED_UNICODE);
            exit;
        }
        throw $e;
    }
}
else
{
    $host = (string) Env::get('DB_HOST', 'localhost');
    $port = (int) Env::get('DB_PORT', 3306);
    $user = (string) Env::get('DB_USER', 'root');
    $pass = (string) Env::get('DB_PASS', '');

    try
    {
        $hostWithPort = ($port && $port !== 3306) ? "$host;port=$port" : $host;
        Model::init_db($hostWithPort, $dbTarget, $user, $pass, 'utf8mb4', 'mysql');

        // Alinha o fuso horario da sessao MySQL com America/Sao_Paulo (UTC-3)
        Model::query("SET time_zone = '-03:00'");
    }
    catch (Exception $e)
    {
        if (php_sapi_name() !== 'cli')
        {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => "Falha na conexao com banco de dados MySQL ($dbTarget): " . $e->getMessage()], JSON_UNESCAPED_UNICODE);
            exit;
        }
        fwrite(STDERR, "Erro na conexao MySQL ($dbTarget): " . $e->getMessage() . PHP_EOL);
        throw $e;
    }
}
