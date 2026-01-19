<?php

namespace App\Repositories;

use App\Services\ApiClient;
use Illuminate\Support\Collection;

abstract class BaseApiRepository
{
    protected ApiClient $client;
    protected string $endpoint;

    public function __construct(ApiClient $client)
    {
        $this->client = $client;
    }

    /**
     * Obtener todos los registros
     */
    public function getAll(array $filters = []): Collection
    {
        $response = $this->client->get($this->endpoint, $filters);
        $data = $this->client->getData($response);
        
        return collect($data['data'] ?? $data ?? []);
    }

    /**
     * Obtener un registro por ID
     */
    public function getById(int $id): array
    {
        $response = $this->client->get("{$this->endpoint}/{$id}");
        return $this->client->getData($response);
    }

    /**
     * Crear un nuevo registro
     */
    public function create(array $data): array
    {
        $response = $this->client->post($this->endpoint, $data);
        return $this->client->getData($response);
    }

    /**
     * Actualizar un registro
     */
    public function update(int $id, array $data): array
    {
        $response = $this->client->put("{$this->endpoint}/{$id}", $data);
        return $this->client->getData($response);
    }

    /**
     * Eliminar un registro
     */
    public function delete(int $id): array
    {
        $response = $this->client->delete("{$this->endpoint}/{$id}");
        return $this->client->getData($response);
    }

    /**
     * Buscar con criterios
     */
    public function search(array $criteria): Collection
    {
        $response = $this->client->get("{$this->endpoint}/search", $criteria);
        $data = $this->client->getData($response);
        
        return collect($data['data'] ?? $data ?? []);
    }

    /**
     * Cambiar estado
     */
    public function updateStatus(int $id, string $status): array
    {
        return $this->update($id, ['status' => $status]);
    }
}
