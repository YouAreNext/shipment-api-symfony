<?php

namespace App\Client;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class LegacyClient
{
    public function __construct(
        private HttpClientInterface $legacyClient,
    ) {}

    public function getShipmentInfo(string $trackingId): ?array
    {
        try {
            $response = $this->legacyClient->request('GET', '/api/legacy/shipments/' . $trackingId);

            return $response->toArray();
        } catch (TransportExceptionInterface $e) {
            return null;
        } catch (\Exception $e) {
            return null;
        }
    }
}
