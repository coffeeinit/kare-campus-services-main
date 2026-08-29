<?php

declare(strict_types=1);

namespace App\Services\Hostel;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class HostelLegacyIntegrationService
{
    public function addDue(string $registerNumber, string $year, string $institution, string $fee): array
    {
        return $this->postFeeGateway(['regno' => $registerNumber, 'year' => $year, 'inst' => $institution, 'fee' => $fee, 'menu' => 'add_due']);
    }

    public function addBill(string $registerNumber, string $year, string $institution, string $fee, string $bankReference): array
    {
        return $this->postFeeGateway(['regno' => $registerNumber, 'year' => $year, 'inst' => $institution, 'fee' => $fee, 'menu' => 'add_bill', 'billdesk_id' => $bankReference]);
    }

    public function coeLogin(string $username, string $password, ?string $privilege = null): array
    {
        $response = $this->request('coe')->post('/login', compact('username', 'password', 'privilege'));
        return $this->decode($response);
    }

    public function billDeskQuery(string $customerId): array
    {
        $config = config('services.university.billdesk');
        $requestType = (string) ($config['request_type'] ?? '0122');
        $merchantId = (string) ($config['merchant_id'] ?? '');
        $checksumKey = (string) ($config['checksum_key'] ?? '');
        if ($merchantId === '' || $checksumKey === '') {
            throw new RuntimeException('BillDesk merchant_id and checksum_key are not configured.');
        }
        $timestamp = now()->format('YmdHis');
        $message = implode('|', [$requestType, $merchantId, $customerId, $timestamp]);
        $checksum = strtoupper(hash_hmac('sha256', $message, $checksumKey));
        $response = $this->request('billdesk')->asForm()->post('/pgidsk/PGIQueryController', ['msg' => $message.'|'.$checksum]);
        $response->throw();
        return $this->parseBillDeskResponse((string) $response->body(), $checksumKey);
    }

    public function sendMail(string $to, ?string $cc, ?string $bcc, ?string $subject, ?string $body, ?string $attachmentUrl = null): array
    {
        $response = $this->request('mailer')->post('/send', ['to' => $to, 'cc' => $cc, 'bcc' => $bcc, 'subject' => $subject, 'body' => $body, 'name' => 'Kalasalingam Hostels', 'replyTo' => 'noreply@klu.ac.in', 'files' => $attachmentUrl ? [$attachmentUrl] : []]);
        return $this->decode($response);
    }

    private function postFeeGateway(array $payload): array
    {
        $config = config('services.university.fees');
        $apiKey = (string) ($config['api_key'] ?? '');
        $checksumKey = (string) ($config['checksum_key'] ?? '');
        if ($apiKey === '' || $checksumKey === '') {
            throw new RuntimeException('Fee API api_key and checksum_key are not configured.');
        }
        $message = implode('|', [$payload['regno'], $payload['year'], $payload['inst'], $apiKey, $payload['fee']]);
        $payload['chk'] = strtoupper(hash_hmac('sha256', $message, $checksumKey));
        return $this->decode($this->request('fees')->post('/hostel.php', $payload));
    }

    private function request(string $service): PendingRequest
    {
        $url = config("services.university.$service.url");
        if (! is_string($url) || trim($url) === '') {
            throw new RuntimeException("The {$service} integration URL is not configured.");
        }
        $apiKey = config("services.university.$service.api_key");
        return Http::baseUrl(rtrim($url, '/'))->acceptJson()->asJson()->when(is_string($apiKey) && $apiKey !== '', fn (PendingRequest $request): PendingRequest => $request->withHeaders(['X-API-Key' => $apiKey]))->timeout(10)->retry(2, 200);
    }

    private function parseBillDeskResponse(string $raw, string $checksumKey): array
    {
        $fields = explode('|', $raw);
        if (count($fields) < 33) {
            throw new RuntimeException('BillDesk returned an incomplete query response.');
        }
        $received = strtoupper((string) $fields[32]);
        $payload = implode('|', array_slice($fields, 0, 32));
        if (! hash_equals($received, strtoupper(hash_hmac('sha256', $payload, $checksumKey)))) {
            throw new RuntimeException('BillDesk response checksum validation failed.');
        }
        $status = match (true) {
            $fields[15] === '0300' && in_array($fields[27], ['0699', '0799'], true) => 'FAILED',
            $fields[15] === '0300' && $fields[27] === 'NA' => 'SUCCESS',
            $fields[15] === '0002' => 'PENDING',
            default => 'FAILED',
        };
        return ['status' => $status, 'transaction_reference' => $fields[3], 'fields' => $fields, 'raw' => $raw];
    }

    private function decode($response): array
    {
        $response->throw();
        $data = $response->json();
        if (! is_array($data)) {
            throw new RuntimeException('The external integration returned a non-JSON response.');
        }
        return $data;
    }
}
