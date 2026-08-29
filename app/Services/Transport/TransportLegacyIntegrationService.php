<?php

declare(strict_types=1);

namespace App\Services\Transport;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TransportLegacyIntegrationService
{
    public function addDue(string $registerNumber, string $year, string $institution, string $fee): array
    {
        return $this->postFeeGateway(['regno' => $registerNumber, 'year' => $year, 'inst' => $institution, 'fee' => $fee, 'menu' => 'add_due']);
    }

    public function addBill(string $registerNumber, string $year, string $institution, string $fee, string $bankReference): array
    {
        return $this->postFeeGateway(['regno' => $registerNumber, 'year' => $year, 'inst' => $institution, 'fee' => $fee, 'menu' => 'add_bill', 'billdesk_id' => $bankReference]);
    }

    public function billDeskQuery(string $customerId): array
    {
        $config = config('services.university.billdesk');
        $requestType = (string) ($config['request_type'] ?? '0122');
        $merchantId = (string) ($config['merchant_id'] ?? '');
        $checksumKey = (string) ($config['checksum_key'] ?? '');
        if ($merchantId === '' || $checksumKey === '') throw new RuntimeException('BillDesk merchant_id and checksum_key are not configured.');
        $timestamp = now()->format('YmdHis');
        $message = implode('|', [$requestType, $merchantId, $customerId, $timestamp]);
        $checksum = strtoupper(hash_hmac('sha256', $message, $checksumKey));
        $response = $this->request('billdesk')->asForm()->post('/pgidsk/PGIQueryController', ['msg' => $message.'|'.$checksum]);
        $response->throw();
        return ['status' => 'PENDING', 'raw' => (string) $response->body(), 'customer_id' => $customerId];
    }

    private function postFeeGateway(array $payload): array
    {
        $config = config('services.university.transport_fees');
        $apiKey = (string) ($config['api_key'] ?? '');
        $checksumKey = (string) ($config['checksum_key'] ?? '');
        if ($apiKey === '' || $checksumKey === '') throw new RuntimeException('Transport fee API credentials are not configured.');
        $message = implode('|', [$payload['regno'], $payload['year'], $payload['inst'], $apiKey, $payload['fee']]);
        $payload['chk'] = strtoupper(hash_hmac('sha256', $message, $checksumKey));
        return $this->request('transport_fees')->post('/transport.php', $payload)->throw()->json();
    }

    private function request(string $service): PendingRequest
    {
        $url = config("services.university.$service.url");
        if (! is_string($url) || trim($url) === '') throw new RuntimeException("The {$service} integration URL is not configured.");
        $apiKey = config("services.university.$service.api_key");
        return Http::baseUrl(rtrim($url, '/'))->acceptJson()->asJson()->when(is_string($apiKey) && $apiKey !== '', fn (PendingRequest $request): PendingRequest => $request->withHeaders(['X-API-Key' => $apiKey]))->timeout(10)->retry(2, 200);
    }
}
