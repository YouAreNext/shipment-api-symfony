<?php

namespace App\Client;

use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class LegacyClient
{
    public function __construct(
        private HttpClientInterface $legacyClient,
    ) {}

    public function notifyShipment(string $destination, float $weight): string
    {
        try {
            $response = $this->legacyClient->request('POST', '/legacy/shipments', [
                'json' => [
                    'destination' => $destination,
                    'weight' => $weight,
                ],
            ]);

            if ($response->getStatusCode() >= 400) {
                throw new \RuntimeException('Legacy System Error: ' . $response->getStatusCode());
            }

            return $response->getContent();
        } catch (TransportExceptionInterface $e) {
            return 'Legacy notification pending (System Unavailable)';
        } catch (\Exception $e) {
            return 'Legacy notification pending (System Unavailable)';
        }
    }
}
