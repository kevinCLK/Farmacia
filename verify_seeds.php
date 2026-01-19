<?php
require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;
$pdo = DB::connection()->getPdo();

$tables = ['users', 'clientes', 'categorias', 'presentaciones', 'laboratorios', 'proveedores', 'productos', 'compras'];

echo "=== VERIFICACIÓN DE DATOS POBLADOS ===\n\n";

foreach ($tables as $table) {
    $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    echo "$table: $count registros\n";
}

echo "\n=== MUESTRA DE DATOS ===\n\n";

echo "USUARIOS:\n";
$users = $pdo->query("SELECT email, name FROM users LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
foreach ($users as $user) {
    echo "  - {$user['name']} ({$user['email']})\n";
}

echo "\nPRODUCTOS:\n";
$productos = $pdo->query("SELECT prod_nombre, prod_precio_venta FROM productos LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
foreach ($productos as $producto) {
    echo "  - {$producto['prod_nombre']}: \${$producto['prod_precio_venta']}\n";
}

echo "\nCLIENTES:\n";
$clientes = $pdo->query("SELECT cli_nombre, cli_ci FROM clientes LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
foreach ($clientes as $cliente) {
    echo "  - {$cliente['cli_nombre']} (CI: {$cliente['cli_ci']})\n";
}
?>
