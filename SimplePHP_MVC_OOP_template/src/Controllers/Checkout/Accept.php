<?php

namespace Controllers\Checkout;

use Controllers\PrivateController;
use Dao\Cart\CarritoCabanas;
use Dao\Checkout\Transactions;
use Utilities\Context;
use Utilities\PayPal\PayPalRestApi;
use Utilities\Security;
use Utilities\Site;

class Accept extends PrivateController
{
    public function run(): void
    {
        Site::addLink("public/css/checkout.css");

        $hnlSummary = $_SESSION["checkout_hnl_summary"] ?? array();
        $dataview = array(
            "isCompleted" => false,
            "hasError" => false,
            "errorMsg" => "",
            "orderId" => "",
            "transactionId" => "",
            "referenceId" => htmlspecialchars((string) ($_SESSION["checkout_reference"] ?? ""), ENT_QUOTES, "UTF-8"),
            "status" => "",
            "payerName" => "",
            "payerEmail" => "",
            "amountValue" => "0.00",
            "currencyCode" => "USD",
            "hasHnlSummary" => !empty($hnlSummary["totalHnl"]),
            "totalHnl" => htmlspecialchars((string) ($hnlSummary["totalHnl"] ?? ""), ENT_QUOTES, "UTF-8"),
            "exchangeRate" => htmlspecialchars((string) ($hnlSummary["exchangeRate"] ?? ""), ENT_QUOTES, "UTF-8"),
            "captureTime" => "",
            "orderjson" => ""
        );

        $token = $_GET["token"] ?? "";
        $sessionToken = $_SESSION["orderid"] ?? "";

        if ($token !== "" && $sessionToken !== "" && hash_equals((string) $sessionToken, (string) $token)) {
            try {
                $this->validateCartBeforeCapture();

                $payPalRestApi = new PayPalRestApi(
                    Context::getContextByKey("PAYPAL_CLIENT_ID"),
                    Context::getContextByKey("PAYPAL_CLIENT_SECRET"),
                    Context::getContextByKey("PAYPAL_CLIENT_ENV") ?: "DEV"
                );

                $result = $payPalRestApi->captureOrder($sessionToken);
                $rawJson = json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                $dataview["orderjson"] = htmlspecialchars((string) $rawJson, ENT_QUOTES, "UTF-8");
                $dataview["orderId"] = htmlspecialchars((string) ($result->id ?? $sessionToken), ENT_QUOTES, "UTF-8");
                $dataview["status"] = htmlspecialchars((string) ($result->status ?? "UNKNOWN"), ENT_QUOTES, "UTF-8");

                if (($result->status ?? "") === "COMPLETED") {
                    $capture = $result->purchase_units[0]->payments->captures[0] ?? null;
                    $capturedValue = (float) ($capture->amount->value ?? 0);
                    $expectedTotal = (float) ($_SESSION["checkout_totals"]["total"] ?? 0);

                    if ($expectedTotal > 0 && abs($capturedValue - $expectedTotal) > 0.02) {
                        throw new \RuntimeException("El monto capturado en PayPal no coincide con el total de tu orden.");
                    }

                    $dataview["isCompleted"] = true;
                    $givenName = $result->payer->name->given_name ?? "";
                    $surname = $result->payer->name->surname ?? "";
                    $payerName = trim($givenName . " " . $surname);
                    $payerEmail = (string) ($result->payer->email_address ?? "");

                    $dataview["payerName"] = htmlspecialchars($payerName, ENT_QUOTES, "UTF-8");
                    $dataview["payerEmail"] = htmlspecialchars($payerEmail, ENT_QUOTES, "UTF-8");

                    $transactionId = (string) ($capture->id ?? "");
                    $amountStr = (string) ($capture->amount->value ?? "0.00");
                    $currencyCode = (string) ($capture->amount->currency_code ?? "USD");
                    $captureTime = (string) ($capture->create_time ?? "");

                    $dataview["transactionId"] = htmlspecialchars($transactionId, ENT_QUOTES, "UTF-8");
                    $dataview["amountValue"] = htmlspecialchars($amountStr, ENT_QUOTES, "UTF-8");
                    $dataview["currencyCode"] = htmlspecialchars($currencyCode, ENT_QUOTES, "UTF-8");
                    $dataview["captureTime"] = htmlspecialchars($captureTime, ENT_QUOTES, "UTF-8");

                    $this->confirmCartAndSaveTransaction(
                        (string) ($_SESSION["checkout_reference"] ?? ""),
                        (string) ($result->id ?? $sessionToken),
                        $transactionId,
                        (string) ($result->status ?? "COMPLETED"),
                        $currencyCode,
                        $amountStr,
                        $payerName,
                        $payerEmail,
                        (string) $rawJson
                    );

                    $this->clearCheckoutSession();
                } else {
                    $dataview["hasError"] = true;
                    $dataview["errorMsg"] = htmlspecialchars("La orden fue procesada con estado: " . ($result->status ?? "UNKNOWN"), ENT_QUOTES, "UTF-8");
                }
            } catch (\Throwable $ex) {
                Site::logError($ex, 500);
                $dataview["hasError"] = true;
                $dataview["errorMsg"] = htmlspecialchars($ex->getMessage(), ENT_QUOTES, "UTF-8");
            }
        } else {
            $dataview["hasError"] = true;
            $dataview["errorMsg"] = "No hay una orden válida pendiente de confirmación.";
            $dataview["orderjson"] = "No Order Available!!!";
        }

        \Views\Renderer::render("paypal/accept", $dataview);
    }

    private function validateCartBeforeCapture(): void
    {
        $usercod = intval(Security::getUserId());
        $currentRows = CarritoCabanas::getItemsByUser($usercod);
        if (count($currentRows) === 0) {
            throw new \RuntimeException("Tu carrito fue vaciado antes de confirmar el pago.");
        }

        $expectedSignature = (string) ($_SESSION["checkout_cart_signature"] ?? "");
        if ($expectedSignature !== "" && !hash_equals($expectedSignature, Checkout::computeCartSignature($currentRows))) {
            throw new \RuntimeException("Tu carrito cambió mientras estabas en PayPal. Vuelve al Checkout para generar una orden actualizada.");
        }

        foreach ($currentRows as $row) {
            if (($row["estado_cabana"] ?? "") !== "DISPONIBLE") {
                throw new \RuntimeException("La cabaña " . $row["nombre"] . " dejó de estar disponible antes de capturar el pago.");
            }
            if (CarritoCabanas::hayConflictoReserva(intval($row["id_cabana"]), $row["fecha_entrada"], $row["fecha_salida"])) {
                throw new \RuntimeException("La cabaña " . $row["nombre"] . " acaba de ser reservada en esas fechas. No se realizó el cobro.");
            }
        }
    }

    private function confirmCartAndSaveTransaction(
        string $referenceId,
        string $orderId,
        string $captureId,
        string $status,
        string $currencyCode,
        string $amountValue,
        string $payerName,
        string $payerEmail,
        string $rawJson
    ): void {
        $usercod = intval(Security::getUserId());

        $totals = $_SESSION["checkout_totals"] ?? array();
        $items = $_SESSION["checkout_items"] ?? array();

        if (CarritoCabanas::contarItems($usercod) > 0) {
            CarritoCabanas::confirmar($usercod, "CONFIRMADA");
        }

        Transactions::createTransaction(
            array(
                "usercod" => $usercod,
                "referenceId" => $referenceId !== "" ? $referenceId : $orderId,
                "paypalOrderId" => $orderId,
                "paypalCaptureId" => $captureId,
                "paymentGateway" => "PAYPAL",
                "status" => $status,
                "currency" => $currencyCode,
                "subtotal" => (float) ($totals["subtotal"] ?? 0),
                "taxTotal" => (float) ($totals["tax"] ?? 0),
                "totalAmount" => (float) ($amountValue ?: ($totals["total"] ?? 0)),
                "payerName" => $payerName,
                "payerEmail" => $payerEmail,
                "rawResponse" => $rawJson
            ),
            is_array($items) ? $items : array()
        );
    }

    private function clearCheckoutSession(): void
    {
        unset(
            $_SESSION["orderid"],
            $_SESSION["checkout_reference"],
            $_SESSION["checkout_items"],
            $_SESSION["checkout_totals"],
            $_SESSION["checkout_hnl_summary"],
            $_SESSION["checkout_cart_signature"]
        );
    }
}
