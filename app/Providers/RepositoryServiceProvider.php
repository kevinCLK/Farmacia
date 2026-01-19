<?php

namespace App\Providers;

use App\Services\ApiClient;
use App\Repositories\ClienteRepository;
use App\Repositories\ProductoRepository;
use App\Repositories\CategoriaRepository;
use App\Repositories\PresentacionRepository;
use App\Repositories\LaboratorioRepository;
use App\Repositories\ProveedorRepository;
use App\Repositories\CompraRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Registrar ApiClient como singleton
        $this->app->singleton(ApiClient::class, function ($app) {
            return new ApiClient();
        });

        // Registrar Repositories
        $this->app->bind(ClienteRepository::class, function ($app) {
            return new ClienteRepository($app->make(ApiClient::class));
        });

        $this->app->bind(ProductoRepository::class, function ($app) {
            return new ProductoRepository($app->make(ApiClient::class));
        });

        $this->app->bind(CategoriaRepository::class, function ($app) {
            return new CategoriaRepository($app->make(ApiClient::class));
        });

        $this->app->bind(PresentacionRepository::class, function ($app) {
            return new PresentacionRepository($app->make(ApiClient::class));
        });

        $this->app->bind(LaboratorioRepository::class, function ($app) {
            return new LaboratorioRepository($app->make(ApiClient::class));
        });

        $this->app->bind(ProveedorRepository::class, function ($app) {
            return new ProveedorRepository($app->make(ApiClient::class));
        });

        $this->app->bind(CompraRepository::class, function ($app) {
            return new CompraRepository($app->make(ApiClient::class));
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
