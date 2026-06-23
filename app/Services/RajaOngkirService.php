<?php

namespace App\Services;

// 1. PERBAIKAN: Impor Config\Services (pake akhiran 's' kapital), bukan Config\Service
use Config\Services;

class RajaOngkirService
{
    protected $client;
    protected $apiKey;
    protected $baseUrl;

    public function __construct()
    {
        // 2. PERBAIKAN: Memanggil class Services (pake akhiran 's'), bukan variabel $this->client = Services::...
        $this->client = Services::curlrequest([
            'timeout' => 10,
            'http_errors' => false,
        ]);

        $this->apiKey  = env('RAJAONGKIR_API_KEY');
        $this->baseUrl = rtrim(env('RAJAONGKIR_BASE_URL'), '/') . '/';
    }

    public function getDestination(string $keyword): array
    {
        $response = $this->client->get(
            $this->baseUrl . 'destination/domestic-destination',
            [
                'headers' => [
                    'Accept' => 'application/json',
                    'key'    => $this->apiKey,
                ],
                'query' => [
                    'search' => $keyword,
                    'limit'  => 50,
                ]
            ]
        );

        return $this->safeJson($response);
    }

    public function getCost(string $origin, string $destination, int $weight, string $courier): array
    {
        $response = $this->client->post(
            $this->baseUrl . 'calculate/domestic-cost',
            [
                'headers' => [
                    'Accept' => 'application/json',
                    'key'    => $this->apiKey,
                ],
                'form_params' => [
                    'origin'      => $origin,
                    'destination' => $destination,
                    'weight'      => $weight,
                    'courier'     => $courier,
                ]
            ]
        );

        return $this->safeJson($response);
    }

    // Helper biar tidak error kalau response kosong / invalid JSON
  // Helper biar tidak error kalau response kosong / invalid JSON
    private function safeJson($response): array
    {
        // 1. Amankan pengambilan data body dari response
        $body = '';

        if (is_object($response)) {
            // Cek apakah object memiliki method getBody
            if (method_exists($response, 'getBody')) {
                $bodyObj = $response->getBody();
                
                // Cek apakah body berupa object stream yang punya method getContents
                if (is_object($bodyObj) && method_exists($bodyObj, 'getContents')) {
                    $body = $bodyObj->getContents();
                } else {
                    $body = (string) $bodyObj;
                }
            }
        } elseif (is_string($response)) {
            // Jika ternyata response dari awal sudah berupa string biasa
            $body = $response;
        }

        // 2. Lakukan decode JSON dari string body yang sudah aman
        $decoded = json_decode($body, true);

        return $decoded ?? [
            'status' => 'error',
            'message' => 'Invalid API response / Request failed',
            'raw' => $body
        ];
    }
    }
