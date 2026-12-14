<?php

namespace App\Controllers;

use App\Libraries\DataTable;


class Sisparma extends BaseController
{
    // Fix PHP 8.2 deprecation: dynamic property $this->db pada store_payment()
    protected $db;

    public function va_notify(){

        // ====================================================================
        // P0-Lapis A: Webhook audit logging
        // Catat SETIAP request masuk (header + body + IP) ke writable/logs/
        // Tujuannya: mendapat sample request asli Bank Jatim untuk benchmark
        //            signature verification (Lapis B). Zero side-effect.
        // ====================================================================
        $rawBody = (string) $this->request->getBody();
                $reqHeaders = function_exists('getallheaders') ? getallheaders() : [];
                // Header dari objek request (tersedia juga di CLI/test).
                foreach (['X-SIGNATURE', 'X-TIMESTAMP', 'Authorization', 'Url-Path'] as $headerName) {
                    $value = $this->request->getHeaderLine($headerName);
                    if ($value !== '') {
                        $reqHeaders[$headerName] = $value;
                    }
                }
                $clientIp  = $this->request->getIPAddress();

                // Pastikan writable/logs/ ada (CI4 biasanya auto-create, tapi jaga-jaga)
                $logDir = WRITEPATH . 'logs';
                if (!is_dir($logDir)) {
                    @mkdir($logDir, 0755, true);
                }

                $logPayload = [
            'ts'      => date('c'),
            'ip'      => $clientIp,
            'method'  => $this->request->getMethod(),
            'uri'     => $this->request->getUri()->getPath(),
            'headers' => [
                'X-TIMESTAMP' => $this->request->getHeaderLine('X-TIMESTAMP'),
                'X-PARTNER-ID'=> $this->request->getHeaderLine('X-PARTNER-ID'),
                'X-CLIENT-KEY'=> $this->request->getHeaderLine('X-CLIENT-KEY'),
                'CHANNEL-ID'  => $this->request->getHeaderLine('CHANNEL-ID'),
                'X-EXTERNAL-ID'=>$this->request->getHeaderLine('X-EXTERNAL-ID'),
                'Content-Type'=> $this->request->getHeaderLine('Content-Type'),
            ],
            // Signature dan body transaksi tidak dicatat mentah. Simpan penanda
            // dan sidik jari agar masih bisa dikorelasikan tanpa membocorkan data.
            'signature_present' => $this->request->getHeaderLine('X-SIGNATURE') !== '',
            'body_bytes'        => strlen($rawBody),
            'body_sha256'       => hash('sha256', $rawBody),
        ];
        log_message('info', '[VA-NOTIFY] ' . json_encode($logPayload));

        $config = config('BankJatim');

        if (!$config->enabled) {
            log_message('warning', '[VA-NOTIFY] REJECTED integrasi bank belum aktif ip=' . $clientIp);
            return $this->vaNotifyResponse(503, "5030000", "Bank integration is not enabled");
        }

        // Read and decode JSON input
        $input = $rawBody;
        $data = json_decode($input, true);

        if (!is_array($data)) {
            log_message('warning', '[VA-NOTIFY] Invalid JSON payload from IP=' . $clientIp);
            return $this->vaNotifyResponse(400, "4000002", "Invalid JSON structure");
        }

        // Validate JSON body structure
        if (!isset($data['latestTransactionStatus'], $data['transactionStatusDesc'], $data['virtualAccountNo'], $data['amount'], $data['coreReferenceNo'], $data['transactionDate'])) {
            log_message('warning', '[VA-NOTIFY] Invalid payload structure from IP=' . $clientIp);
            return $this->vaNotifyResponse(400, "4000002", "Invalid JSON structure");
        }

        $validationError = $this->validateNotifyPayload($data);
        if ($validationError !== null) {
            log_message('warning', '[VA-NOTIFY] Invalid payload value: ' . $validationError . ' ip=' . $clientIp . ' coreRef=' . ($data['coreReferenceNo'] ?? '-'));
            return $this->vaNotifyResponse(400, "4000002", "Invalid JSON structure");
        }

        // Verifikasi signature SNAP setelah payload lolos validasi.
        $signatureResponse = $this->verifyBankSignature($rawBody, $reqHeaders, $clientIp);
        if ($signatureResponse !== null) {
            return $signatureResponse;
        }

    // Process the request (add your logic here)

    //$data['transactionDate'] = (new \DateTime())->format(\DateTime::ATOM);

    $this->store_payment($data['latestTransactionStatus'], $data['transactionStatusDesc'], $data['virtualAccountNo'], $data['amount'], $data['coreReferenceNo'], $data['transactionDate']);

    return $this->vaNotifyResponse(200, "2000000", "Request has been processed successfully");
    }

    private function vaNotifyResponse(int $httpCode, string $responseCode, string $responseMessage)
    {
        return $this->response
            ->setStatusCode($httpCode)
            ->setJSON([
                "responseCode" => $responseCode,
                "responseMessage" => $responseMessage,
            ]);
    }

    private function validateNotifyPayload(array $data): ?string
    {
        foreach (['latestTransactionStatus', 'transactionStatusDesc', 'virtualAccountNo', 'coreReferenceNo', 'transactionDate'] as $field) {
            if (!is_string($data[$field]) && !is_numeric($data[$field])) {
                return $field . ' must be scalar';
            }
            if (trim((string) $data[$field]) === '') {
                return $field . ' is empty';
            }
        }

        $virtualAccountNo = trim((string) $data['virtualAccountNo']);
        if (!preg_match('/^[0-9]{8,32}$/', $virtualAccountNo)) {
            return 'virtualAccountNo format invalid';
        }

        $coreReferenceNo = trim((string) $data['coreReferenceNo']);
        if (strlen($coreReferenceNo) > 250) {
            return 'coreReferenceNo too long';
        }

        $transactionTimestamp = strtotime((string) $data['transactionDate']);
        if ($transactionTimestamp === false) {
            return 'transactionDate invalid';
        }

        $amount = $data['amount'];
        $amountValue = is_array($amount) ? ($amount['value'] ?? null) : $amount;
        if (!is_numeric((string) $amountValue) || (float) $amountValue < 0) {
            return 'amount invalid';
        }

        $currency = is_array($amount) ? ($amount['currency'] ?? 'IDR') : 'IDR';
        if (!is_string($currency) || !preg_match('/^[A-Z]{3}$/', strtoupper(trim($currency)))) {
            return 'currency invalid';
        }

        return null;
    }

    private function normalizeNotifyAmount($amount): string
    {
        $amountValue = is_array($amount) ? ($amount['value'] ?? 0) : $amount;
        $numeric = (float) $amountValue;
        if (abs($numeric - round($numeric)) < 0.00001) {
            return (string) ((int) round($numeric));
        }
        return number_format($numeric, 2, '.', '');
    }

    private function normalizeNotifyDate(string $transactionDate): string
    {
        return date('Y-m-d H:i:s', strtotime($transactionDate));
    }

    public function store_payment(
    $latestTransactionStatus,
    $transactionStatusDesc,
    $virtualAccountNo,
    $amount,
    $coreReferenceNo,
    $transactionDate
) {
            $this->db = db_connect();
            $builder  = $this->db->table('transaksi');
            $transactionDateNormalized = $this->normalizeNotifyDate((string) $transactionDate);
            $amountNormalized = $this->normalizeNotifyAmount($amount);
            $coreReferenceNo = trim((string) $coreReferenceNo);
            $virtualAccountNo = trim((string) $virtualAccountNo);

           $exists = $builder
            ->where('coreReferenceNo', $coreReferenceNo)
            ->where('DATE(transaksi_tanggal)', date('Y-m-d', strtotime($transactionDateNormalized)))
            ->get()
            ->getRow();

        if ($exists) {

                    log_message('warning', '[VA-NOTIFY] Duplicate detected coreRef=' . $coreReferenceNo . ' date=' . date('Y-m-d', strtotime($transactionDateNormalized)) . ' va=' . $virtualAccountNo);

                    $builder  = $this->db->table('dump_transaksi');
                    $data = [
                        'latestTransactionStatus' => $latestTransactionStatus,
                        'transactionStatusDesc'   => $transactionStatusDesc,
                        'transaksi_va'            => $virtualAccountNo,
                        'transaksi_nominal'       => $amountNormalized,
                        'coreReferenceNo'         => $coreReferenceNo,
                        'transaksi_tanggal'       => $transactionDateNormalized
                    ];

                    $builder->insert($data);

                    return true;
                }

                $data = [
                    'latestTransactionStatus' => $latestTransactionStatus,
                    'transactionStatusDesc'   => $transactionStatusDesc,
                    'transaksi_va'            => $virtualAccountNo,
                    'transaksi_nominal'       => $amountNormalized,
                    'coreReferenceNo'         => $coreReferenceNo,
                    'transaksi_tanggal'       => $transactionDateNormalized
                ];

                $builder->insert($data);
                $id = $this->db->insertID();

                log_message('info', '[VA-NOTIFY] Stored transaksi id=' . $id . ' coreRef=' . $coreReferenceNo . ' va=' . $virtualAccountNo . ' nominal=' . $amountNormalized);

                return true;
        }



    function signature_service($method, $url, $requestBody, $accessToken){

    $requestBodyEncode = json_encode($requestBody);

        //Step 1: Minify request body by removing whitespaces
    $minifiedRequestBody = json_encode(json_decode(json)($requestBodyEncode));

        // Step 2: Generate SHA-256 hash of minified request body
    $hashedRequestBody = hash("sha256", $minifiedRequestBody);

        // Step 3: Convert hash to lowercase hexadecimal
    $lowercaseHexHash = strtolower($hashedRequestBody);

        // Step 4: Concatenate all components
    $signature = $method . ":" . $url . ":" . $accessToken . ":".$lowercaseHexHash.":". $this->timestamp;

    $xsignature = $this->encryptWithHmacSHA512($signature,$this->clientSecret);
    return $xsignature;

}   

    function encryptWithHmacSHA512($plainText, $secretKey) {
    // Generate the HMAC SHA-512 hash
        $hash = hash_hmac('sha512', $plainText, $secretKey, true);

        // Encode the hash in Base64
        $base64Hash = base64_encode($hash);

        return $base64Hash;
    }

    /**
     * P0-Lapis B: Verifikasi X-SIGNATURE webhook Bank Jatim (SNAP symmetric).
     * Formula: base64(HMAC-SHA512("POST:<path>:<bearerToken>:<sha256(bodyMinified)>:<X-TIMESTAMP>", secret))
     * - Secret dari .env: bankJatim.webhookSecret
     * - Kosong -> SKIPPED (mode transisi)
     * - Secret terisi + signature tidak cocok -> 401 (stop eksekusi)
     */
    private function verifyBankSignature(string $rawBody, array $headerBag, string $clientIp)
    {
        $config = config('BankJatim');
        $secret = trim((string) $config->webhookSecret);

        if ($secret === '') {
            log_message('error', '[VA-NOTIFY] SIGNATURE_CHECK=MISCONFIGURED webhookSecret kosong padahal integrasi aktif');
            return $this->vaNotifyResponse(503, "5030001", "Bank webhook secret is not configured");
        }

        $sigReceived = $headerBag['X-SIGNATURE'] ?? ($headerBag['x-signature'] ?? '');
        $timestamp   = $headerBag['X-TIMESTAMP'] ?? ($headerBag['x-timestamp'] ?? '');
        $authHeader  = $headerBag['Authorization'] ?? ($headerBag['authorization'] ?? '');
        $urlPathHdr  = $headerBag['Url-Path'] ?? ($headerBag['url-path'] ?? '');

        if ($sigReceived === '' || $timestamp === '') {
            log_message('warning', '[VA-NOTIFY] SIGNATURE_CHECK=FAILED missing-headers ip=' . $clientIp);
            return $this->vaNotifyResponse(401, "4010000", "Unauthorized. Missing signature headers.");
        }

        // Bearer token: header bank "Authorization: Bearer <jwt>"
        $bearerToken = preg_replace('/^Bearer\s+/i', '', trim($authHeader));

        // Kandidat path: prioritas header Url-Path dari bank, lalu fallback standar
        $pathCandidates = [];
        if ($urlPathHdr !== '') {
            $pathCandidates[] = $urlPathHdr;
        }
        foreach (['/v1.0/transfer-va/va-notify', '/api/v1.0/transfer-va/va-notify'] as $fallback) {
            if (!in_array($fallback, $pathCandidates, true)) {
                $pathCandidates[] = $fallback;
            }
        }

        // SHA-256 body minified (lowercase hex) — standar SNAP
        $bodyDecoded = json_decode($rawBody);
        $bodyMinified = ($bodyDecoded !== null) ? json_encode($bodyDecoded) : $rawBody;
        $bodyHash = strtolower(hash('sha256', $bodyMinified));

        $verified = false;
        $triedSts = [];
        foreach ($pathCandidates as $path) {
            $stringToSign = "POST:" . $path . ":" . $bearerToken . ":" . $bodyHash . ":" . $timestamp;
            $triedSts[] = $path;
            $calculated = base64_encode(hash_hmac('sha512', $stringToSign, $secret, true));
            if (hash_equals($calculated, $sigReceived)) {
                $verified = true;
                break;
            }
        }

        if (!$verified) {
            log_message('warning', '[VA-NOTIFY] SIGNATURE_CHECK=REJECTED ip=' . $clientIp
                . ' paths_tried=' . implode('|', $triedSts)
                . ' ts=' . $timestamp
                . ' body_sha256=' . $bodyHash);
            return $this->vaNotifyResponse(401, "4010000", "Unauthorized. Signature verification failed.");
        }

        log_message('info', '[VA-NOTIFY] SIGNATURE_CHECK=PASSED path=' . $triedSts[0] . ' ip=' . $clientIp);

        return null;
    }

}
