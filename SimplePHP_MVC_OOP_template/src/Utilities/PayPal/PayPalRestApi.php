<?php

namespace Utilities\PayPal;

class PayPalRestApi
{
    private $_baseUrl;
    private $_clientId;
    private $_clientSecret;
    private $_token;
    private $_tokenExpiration;
    private $_tokenType;
    private $_tokenScope;
    private $_tokenAppId;
    private $_tokenNonce;

    public function __construct(string $clientId, string $clientSecret, string $environment = "sandbox")
    {
        $this->_clientId = trim($clientId);
        $this->_clientSecret = trim($clientSecret);
        $envUpper = strtoupper(trim($environment));
        if ($envUpper === "PRD" || $envUpper === "LIVE" || $envUpper === "PRODUCTION") {
            $this->_baseUrl = "https://api-m.paypal.com";
        } else {
            $this->_baseUrl = "https://api-m.sandbox.paypal.com";
        }
    }

    public function getAccessToken(): string
    {
        if ($this->_token == null || $this->_tokenExpiration <= time()) {
            $this->requestAccessToken();
        }
        return $this->_token;
    }

    public function createOrder(PayPalOrder $order)
    {
        return $this->sendRequest(
            "POST",
            "/v2/checkout/orders",
            json_encode($order->getOrder()),
            array(
                "Content-Type: application/json",
                "Authorization: Bearer " . $this->getAccessToken()
            )
        );
    }

    public function getOrderDetails(string $orderId)
    {
        return $this->sendRequest(
            "GET",
            "/v2/checkout/orders/" . urlencode($orderId),
            null,
            array(
                "Content-Type: application/json",
                "Authorization: Bearer " . $this->getAccessToken()
            )
        );
    }

    public function captureOrder(string $orderId)
    {
        return $this->sendRequest(
            "POST",
            "/v2/checkout/orders/" . urlencode($orderId) . "/capture",
            "{}",
            array(
                "Content-Type: application/json",
                "Authorization: Bearer " . $this->getAccessToken()
            )
        );
    }

    private function requestAccessToken(): void
    {
        if ($this->_clientId === "" || $this->_clientSecret === "") {
            throw new \RuntimeException("Faltan PAYPAL_CLIENT_ID o PAYPAL_CLIENT_SECRET en parameters.env.");
        }

        $response = $this->sendRequest(
            "POST",
            "/v1/oauth2/token",
            "grant_type=client_credentials",
            array("Content-Type: application/x-www-form-urlencoded"),
            $this->_clientId . ":" . $this->_clientSecret
        );

        if (empty($response->access_token)) {
            throw new \RuntimeException("PayPal no devolvió un access_token válido.");
        }

        $this->_token = $response->access_token;
        $this->_tokenExpiration = time() + (int) ($response->expires_in ?? 300) - 30;
        $this->_tokenType = $response->token_type ?? "";
        $this->_tokenScope = $response->scope ?? "";
        $this->_tokenAppId = $response->app_id ?? "";
        $this->_tokenNonce = $response->nonce ?? "";
    }

    private function sendRequest(
        string $method,
        string $endpoint,
        ?string $body,
        array $headers,
        ?string $userPwd = null
    ) {
        $curl = curl_init();
        $options = array(
            CURLOPT_URL => $this->_baseUrl . $endpoint,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
        );

        if ($body !== null) {
            $options[CURLOPT_POSTFIELDS] = $body;
        }
        if ($userPwd !== null) {
            $options[CURLOPT_USERPWD] = $userPwd;
        }

        curl_setopt_array($curl, $options);
        $rawResponse = curl_exec($curl);
        $curlErrno = curl_errno($curl);
        $curlError = curl_error($curl);
        $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($curlErrno !== 0) {
            throw new \RuntimeException("Error de conexión con PayPal: " . $curlError);
        }

        $decoded = json_decode($rawResponse);
        if ($httpCode >= 400) {
            $msg = $decoded->error_description
                ?? $decoded->message
                ?? ("Error HTTP " . $httpCode . " de PayPal");
            if (!empty($decoded->details) && is_array($decoded->details)) {
                $firstDetail = $decoded->details[0];
                if (!empty($firstDetail->description)) {
                    $msg .= " - " . $firstDetail->description;
                }
            }
            throw new \RuntimeException($msg);
        }

        if ($decoded === null && json_last_error() !== JSON_ERROR_NONE) {
            throw new \RuntimeException("Respuesta inválida de PayPal: " . json_last_error_msg());
        }

        return $decoded;
    }
}
