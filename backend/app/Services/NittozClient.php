<?php

namespace App\Services;

use App\Models\NittozSetting;
use DomainException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class NittozClient
{
    private function request(string $host)
    {
        if (!NittozSetting::validHost($host)) {
            throw new DomainException('Invalid Nittoz store host.');
        }
        return Http::baseUrl('https://' . $host . '/api/v1/dropshippers')
            ->acceptJson()->withOptions(['connect_timeout' => 4])->timeout(12)->withoutRedirecting();
    }

    public function catalog(string $host, string $path, array $query = []): array
    {
        $response = $this->request($host)->get($path, $query);
        $data = $response->json('data');
        if (!$response->successful() || $response->json('success') !== true || !is_array($data)) {
            throw new DomainException('Nittoz catalogue is unavailable or the product was not found.');
        }
        return $data;
    }

    public function place(NittozSetting $settings, array $payload): Response
    {
        return $this->request($settings->host)->withHeaders($settings->credentials)->post('place-order', $payload);
    }
}
