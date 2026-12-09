<?php

namespace Controllers\Checkout;

use Controllers\PublicController;
use Utilities\Context;
use Utilities\PayPal\PayPalOrder;
use Utilities\PayPal\PayPalRestApi;
use Utilities\Site;

class Checkout extends PublicController
{
    private const DEFAULT_EXCHANGE_RATE = 27.06;

    public function run(): void
    {
        Site::addLink("public/css/checkout.css");

        $exchangeRate = $this->getExchangeRate();
        $items = $this->getCheckoutItems($exchangeRate);
        $totals = $this->calculateTotals($items);

        $viewData = array(
            "items" => $items,
            "hasItems" => count($items) > 0,
            "exchangeRate" => number_format($exchangeRate, 2, ".", ","),
            "subtotalHnl" => number_format($totals["subtotalHnl"], 2, ".", ","),
            "taxHnl" => number_format($totals["taxHnl"], 2, ".", ","),
            "totalHnl" => number_format($totals["totalHnl"], 2, ".", ","),
            "subtotalUsd" => number_format($totals["subtotalUsd"], 2, ".", ","),
            "taxUsd" => number_format($totals["taxUsd"], 2, ".", ","),
            "totalUsd" => number_format($totals["totalUsd"], 2, ".", ","),
            "currencyHnl" => "L.",
            "currencyUsd" => "USD",
            "hasError" => false,
            "errorMsg" => ""
        );

        if ($this->isPostBack()) {
            try {
                if (count($items) === 0) {
                    throw new \RuntimeException("No hay reservaciones en el carrito para procesar el pago.");
                }

                $clientId = trim(Context::getContextByKey("PAYPAL_CLIENT_ID"));
                $clientSecret = trim(Context::getContextByKey("PAYPAL_CLIENT_SECRET"));
                $environment = Context::getContextByKey("PAYPAL_CLIENT_ENV") ?: "DEV";

                if ($clientId === "" || $clientSecret === "") {
                    throw new \RuntimeException("Configura PAYPAL_CLIENT_ID y PAYPAL_CLIENT_SECRET en parameters.env.");
                }

                $referenceId = "CAB-" . date("YmdHis") . "-" . rand(100, 999);
                $baseUrl = $this->buildBaseUrl();

                $payPalOrder = new PayPalOrder(
                    $referenceId,
                    $baseUrl . "/index.php?page=Checkout_Error",
                    $baseUrl . "/index.php?page=Checkout_Accept",
                    "USD"
                );

                foreach ($items as $item) {
                    $payPalOrder->addItem(
                        $item["name"],
                        $item["description"],
                        $item["sku"],
                        $item["unitPrice"],
                        $item["unitTax"],
                        $item["quantity"],
                        "DIGITAL_GOODS"
                    );
                }

                $payPalRestApi = new PayPalRestApi($clientId, $clientSecret, $environment);
                $payPalRestApi->getAccessToken();
                $response = $payPalRestApi->createOrder($payPalOrder);

                if (empty($response->id) || empty($response->links)) {
                    throw new \RuntimeException("PayPal no generó un enlace de aprobación para la orden.");
                }

                $_SESSION["orderid"] = $response->id;
                $_SESSION["checkout_reference"] = $referenceId;
                $_SESSION["checkout_items"] = $items;
                $_SESSION["checkout_totals"] = array(
                    "subtotal" => $totals["subtotalUsd"],
                    "tax" => $totals["taxUsd"],
                    "total" => $totals["totalUsd"],
                    "subtotalHnl" => $totals["subtotalHnl"],
                    "taxHnl" => $totals["taxHnl"],
                    "totalHnl" => $totals["totalHnl"],
                    "exchangeRate" => $exchangeRate
                );
                $_SESSION["checkout_hnl_summary"] = array(
                    "totalHnl" => number_format($totals["totalHnl"], 2, ".", ","),
                    "exchangeRate" => number_format($exchangeRate, 2, ".", ",")
                );

                foreach ($response->links as $link) {
                    if ($link->rel === "approve") {
                        Site::redirectTo($link->href);
                    }
                }

                throw new \RuntimeException("No se encontró el enlace de aprobación (approve) en la respuesta de PayPal.");
            } catch (\Throwable $ex) {
                Site::logError($ex, 500);
                $viewData["hasError"] = true;
                $viewData["errorMsg"] = $ex->getMessage();
            }
        }

        \Views\Renderer::render("paypal/checkout", $viewData);
    }

    private function getExchangeRate(): float
    {
        $rawRate = (float) Context::getContextByKey("USD_EXCHANGE_RATE");
        return ($rawRate > 0) ? $rawRate : self::DEFAULT_EXCHANGE_RATE;
    }

    private function getCheckoutItems(float $exchangeRate): array
    {
        $mockItems = array(
            array(
                "sku" => "CAB-001",
                "name" => "Cabaña Catalejo",
                "description" => "Reserva por noche (2 personas)",
                "unitPriceHnl" => 2550.00,
                "unitTaxHnl" => 382.50,
                "quantity" => 2
            ),
            array(
                "sku" => "SRV-002",
                "name" => "Desayuno Campestre",
                "description" => "Paquete de desayuno tradicional por día",
                "unitPriceHnl" => 382.50,
                "unitTaxHnl" => 57.38,
                "quantity" => 2
            )
        );

        $formatted = array();
        foreach ($mockItems as $item) {
            $qty = max(1, (int) $item["quantity"]);
            $unitPriceHnl = (float) $item["unitPriceHnl"];
            $unitTaxHnl = (float) $item["unitTaxHnl"];

            $unitPriceUsd = round($unitPriceHnl / $exchangeRate, 2);
            $unitTaxUsd = round($unitTaxHnl / $exchangeRate, 2);

            $lineTotalHnl = round(($unitPriceHnl + $unitTaxHnl) * $qty, 2);
            $lineTotalUsd = round(($unitPriceUsd + $unitTaxUsd) * $qty, 2);

            $formatted[] = array(
                "sku" => $item["sku"],
                "name" => $item["name"],
                "description" => $item["description"],
                "quantity" => $qty,
                "unitPriceHnl" => $unitPriceHnl,
                "unitTaxHnl" => $unitTaxHnl,
                "unitPrice" => $unitPriceUsd,
                "unitTax" => $unitTaxUsd,
                "unitPriceHnlFormatted" => number_format($unitPriceHnl, 2, ".", ","),
                "unitTaxHnlFormatted" => number_format($unitTaxHnl, 2, ".", ","),
                "lineTotalHnlFormatted" => number_format($lineTotalHnl, 2, ".", ","),
                "lineTotalUsdFormatted" => number_format($lineTotalUsd, 2, ".", ",")
            );
        }

        return $formatted;
    }

    private function calculateTotals(array $items): array
    {
        $subtotalHnl = 0.0;
        $taxHnl = 0.0;
        $subtotalUsd = 0.0;
        $taxUsd = 0.0;

        foreach ($items as $item) {
            $qty = (int) $item["quantity"];
            $subtotalHnl += ((float) $item["unitPriceHnl"]) * $qty;
            $taxHnl += ((float) $item["unitTaxHnl"]) * $qty;
            $subtotalUsd += ((float) $item["unitPrice"]) * $qty;
            $taxUsd += ((float) $item["unitTax"]) * $qty;
        }

        return array(
            "subtotalHnl" => round($subtotalHnl, 2),
            "taxHnl" => round($taxHnl, 2),
            "totalHnl" => round($subtotalHnl + $taxHnl, 2),
            "subtotalUsd" => round($subtotalUsd, 2),
            "taxUsd" => round($taxUsd, 2),
            "totalUsd" => round($subtotalUsd + $taxUsd, 2)
        );
    }

    private function buildBaseUrl(): string
    {
        $isHttps = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off")
            || (isset($_SERVER["SERVER_PORT"]) && (int) $_SERVER["SERVER_PORT"] === 443);
        $scheme = $isHttps ? "https" : "http";
        $host = $_SERVER["HTTP_HOST"] ?? "localhost";
        $baseDir = trim(Context::getContextByKey("BASE_DIR"));

        if ($baseDir === "/" || $baseDir === "") {
            $basePath = "";
        } else {
            $basePath = "/" . trim($baseDir, "/");
        }

        return $scheme . "://" . $host . $basePath;
    }
}
