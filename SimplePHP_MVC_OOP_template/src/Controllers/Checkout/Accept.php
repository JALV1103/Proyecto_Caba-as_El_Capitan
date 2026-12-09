<?php

namespace Controllers\Checkout;

use Controllers\PublicController;
use Dao\Checkout\Transactions;
use Utilities\Context;
use Utilities\PayPal\PayPalRestApi;
use Utilities\Security;
use Utilities\Site;

class Accept extends PublicController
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
            "referenceId" => $_SESSION["checkout_reference"] ?? "",
            "status" => "",
            "payerName" => "",
            "payerEmail" => "",
            "amountValue" => "0.00",
            "currencyCode" => "USD",
            "hasHnlSummary" => !empty($hnlSummary["totalHnl"]),
            "totalHnl" => $hnlSummary["totalHnl"] ?? "",
            "exchangeRate" => $hnlSummary["exchangeRate"] ?? "",
            "captureTime" => "",
            "orderjson" => ""
        );

        $token = $_GET["token"] ?? "";
        $sessionToken = $_SESSION["orderid"] ?? "";

        if ($token !== "" && $sessionToken !== "" && $token === $sessionToken) {
            try {
                $payPalRestApi = new PayPalRestApi(
                    Context::getContextByKey("PAYPAL_CLIENT_ID"),
                    Context::getContextByKey("PAYPAL_CLIENT_SECRET"),
                    Context::getContextByKey("PAYPAL_CLIENT_ENV") ?: "DEV"
                );

                $result = $payPalRestApi->captureOrder($sessionToken);
                $dataview["orderjson"] = json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                $dataview["orderId"] = $result->id ?? $sessionToken;
                $dataview["status"] = $result->status ?? "UNKNOWN";

                if (($result->status ?? "") === "COMPLETED") {
                    $dataview["isCompleted"] = true;

                    $givenName = $result->payer->name->given_name ?? "";
                    $surname = $result->payer->name->surname ?? "";
                    $dataview["payerName"] = trim($givenName . " " . $surname);
                    $dataview["payerEmail"] = $result->payer->email_address ?? "";

                    $capture = $result->purchase_units[0]->payments->captures[0] ?? null;
                    if ($capture !== null) {
                        $dataview["transactionId"] = $capture->id ?? "";
                        $dataview["amountValue"] = $capture->amount->value ?? "0.00";
                        $dataview["currencyCode"] = $capture->amount->currency_code ?? "USD";
                        $dataview["captureTime"] = $capture->create_time ?? "";
                    }

                    $this->persistTransactionIfReady($dataview);

                    unset($_SESSION["orderid"]);
                    unset($_SESSION["checkout_reference"]);
                    unset($_SESSION["checkout_items"]);
                    unset($_SESSION["checkout_totals"]);
                    unset($_SESSION["checkout_hnl_summary"]);
                } else {
                    $dataview["hasError"] = true;
                    $dataview["errorMsg"] = "La orden fue procesada con estado: " . $dataview["status"];
                }
            } catch (\Throwable $ex) {
                Site::logError($ex, 500);
                $dataview["hasError"] = true;
                $dataview["errorMsg"] = $ex->getMessage();
            }
        } else {
            $dataview["hasError"] = true;
            $dataview["errorMsg"] = "No hay una orden válida pendiente de confirmación.";
            $dataview["orderjson"] = "No Order Available!!!";
        }

        \Views\Renderer::render("paypal/accept", $dataview);
    }

    private function persistTransactionIfReady(array $dataview): void
    {
        $dbName = trim((string) Context::getContextByKey("DB_DATABASE"));
        if ($dbName === "" || !Security::isLogged()) {
            return;
        }

        try {
            $totals = $_SESSION["checkout_totals"] ?? array();
            $items = $_SESSION["checkout_items"] ?? array();

            Transactions::createTransaction(
                array(
                    "usercod" => (int) Security::getUserId(),
                    "referenceId" => $dataview["referenceId"] !== "" ? $dataview["referenceId"] : $dataview["orderId"],
                    "paypalOrderId" => $dataview["orderId"],
                    "paypalCaptureId" => $dataview["transactionId"],
                    "paymentGateway" => "PAYPAL",
                    "status" => $dataview["status"],
                    "currency" => $dataview["currencyCode"],
                    "subtotal" => (float) ($totals["subtotal"] ?? 0),
                    "taxTotal" => (float) ($totals["tax"] ?? 0),
                    "totalAmount" => (float) ($dataview["amountValue"] ?: ($totals["total"] ?? 0)),
                    "payerName" => $dataview["payerName"],
                    "payerEmail" => $dataview["payerEmail"],
                    "rawResponse" => $dataview["orderjson"]
                ),
                is_array($items) ? $items : array()
            );
        } catch (\Throwable $ex) {
            Site::logError($ex, 500);
        }
    }
}
