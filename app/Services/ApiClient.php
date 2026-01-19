<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\Response;
use Exception;

class ApiClient
{
    protected string $baseUrl;
    protected int $timeout;
    protected int $retryAttempts;
    protected array $defaultHeaders;

    public function __construct()
    {
        $this->baseUrl = config('services.api.base_url', 'http://localhost:3000/api');
        $this->timeout = config('services.api.timeout', 30);
        $this->retryAttempts = config('services.api.retry_attempts', 3);
        $this->defaultHeaders = [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];
    }

    /**
     * Realizar un GET request
     */
    public function get(string $endpoint, array $params = []): Response
    {
        return $this->request('GET', $endpoint, [], $params);
    }

    /**
     * Realizar un POST request
     */
    public function post(string $endpoint, array $data = []): Response
    {
        return $this->request('POST', $endpoint, $data);
    }

    /**
     * Realizar un PUT request
     */
    public function put(string $endpoint, array $data = []): Response
    {
        return $this->request('PUT', $endpoint, $data);
    }

    /**
     * Realizar un DELETE request
     */
    public function delete(string $endpoint): Response
    {
        return $this->request('DELETE', $endpoint);
    }

    /**
     * Realizar un PATCH request
     */
    public function patch(string $endpoint, array $data = []): Response
    {
        return $this->request('PATCH', $endpoint, $data);
    }

    /**
     * Método principal para realizar requests
     */
    protected function request(
        string $method,
        string $endpoint,
        array $data = [],
        array $params = []
    ): Response {
        $url = $this->buildUrl($endpoint);
        $attempt = 0;

        while ($attempt < $this->retryAttempts) {
            try {
                $request = Http::timeout($this->timeout)
                    ->headers($this->defaultHeaders);

                if (!empty($params)) {
                    $request = $request->withQueryParameters($params);
                }

                $response = match ($method) {
                    'GET' => $request->get($url),
                    'POST' => $request->post($url, $data),
                    'PUT' => $request->put($url, $data),
                    'DELETE' => $request->delete($url),
                    'PATCH' => $request->patch($url, $data),
                    default => throw new Exception("Unsupported HTTP method: $method"),
                };

                if ($response->successful()) {
                    return $response;
                }

                // Si es error de servidor, reintentar
                if ($response->serverError() && $attempt < $this->retryAttempts - 1) {
                    $attempt++;
                    sleep(1); // Esperar antes de reintentar
                    continue;
                }

                return $response;
            } catch (Exception $e) {
                if ($attempt < $this->retryAttempts - 1) {
                    $attempt++;
                    sleep(1);
                    continue;
                }

                throw $e;
            }
        }

        throw new Exception("API request failed after {$this->retryAttempts} attempts");
    }

    /**
     * Construir URL completa
     */
    protected function buildUrl(string $endpoint): string
    {
        $endpoint = ltrim($endpoint, '/');
        return rtrim($this->baseUrl, '/') . '/' . $endpoint;
    }

    /**
     * Obtener datos de respuesta exitosa
     */
    public function getData(Response $response): array
    {
        if (!$response->successful()) {
            throw new Exception("API Error: " . $response->body());
        }

        return $response->json();
    }
}
