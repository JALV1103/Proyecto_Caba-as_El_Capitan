<?php

namespace Controllers\Checkout;

use Controllers\PrivateController;
use Dao\Cart\CarritoCabanas;
use Utilities\Cart\CartHelper;
use Utilities\Context;
use Utilities\PayPal\PayPalOrder;
use Utilities\PayPal\PayPalRestApi;
use Utilities\Security;
use Utilities\Site;

class Checkout extends PrivateController
{
    private const DEFAULT_EXCHANGE_RATE = 27.06;

    public function run(): void
    {
        Site::addLink("public/css/checkout.css");

        $usercod = intval(Security::getUserId());
        $exchangeRate = $this->getExchangeRate();
        $rawCartRows = CarritoCabanas::getItemsByUser($usercod);
        $items = $this->formatCheckoutItems($rawCartRows, $exchangeRate);
        $totals = $this->calculateTotals($items);

        $displayItems = array_map(function (array $item): array {
            $item["skuHtml"] = htmlspecialchars($item["sku"], ENT_QUOTES, "UTF-8");
            $item["nameHtml"] = htmlspecialchars($item["name"], ENT_QUOTES, "UTF-8");
            $item["descriptionHtml"] = htmlspecialchars($item["description"], ENT_QUOTES, "UTF-8");
            return $item;
        }, $items);

        $viewData = array(
            "items" => $displayItems,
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
            "errorMsg" => "",
            "token" => ""
        );

        if ($this->isPostBack()) {
            try {
                $sessionToken = $_SESSION["CHECKOUT_CSRF_TOKEN"] ?? "";
                $postToken = $_POST["token"] ?? "";
                if ($sessionToken === "" || !is_string($postToken) || !hash_equals($sessionToken, $postToken)) {
                    throw new \RuntimeException("La sesión del formulario expiró, recarga la página e intenta de nuevo.");
                }

                if (count($items) === 0) {
                    throw new \RuntimeException("No hay reservaciones en tu carrito para procesar el pago.");
                }

                foreach ($items as $item) {
                    if (!$item["disponible"]) {
                        throw new \RuntimeException("La cabaña " . $item["name"] . " no está disponible. Regresa al carrito para quitarla.");
                    }
                    if (CarritoCabanas::hayConflictoReserva($item["productId"], $item["fechaEntrada"], $item["fechaSalida"])) {
                        throw new \RuntimeException("La cabaña " . $item["name"] . " ya fue reservada en esas fechas. Regresa al carrito para cambiarlas.");
                    }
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
                $_SESSION["checkout_cart_signature"] = self::computeCartSignature($rawCartRows);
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
                $viewData["errorMsg"] = htmlspecialchars($ex->getMessage(), ENT_QUOTES, "UTF-8");
            }
        }

        $_SESSION["CHECKOUT_CSRF_TOKEN"] = bin2hex(random_bytes(32));
        $viewData["token"] = $_SESSION["CHECKOUT_CSRF_TOKEN"];

        \Views\Renderer::render("paypal/checkout", $viewData);
    }

    public static function computeCartSignature(array $cartRows): string
    {
        $normalized = array();
        foreach ($cartRows as $row) {
            $normalized[] = array(
                "id_item" => intval($row["id_item"] ?? 0),
                "id_cabana" => intval($row["id_cabana"] ?? 0),
                "fecha_entrada" => (string) ($row["fecha_entrada"] ?? ""),
                "fecha_salida" => (string) ($row["fecha_salida"] ?? ""),
                "adultos" => intval($row["adultos"] ?? 0),
                "ninos" => intval($row["ninos"] ?? 0),
                "subtotal" => number_format((float) ($row["subtotal"] ?? 0), 2, ".", "")
            );
        }
        return hash("sha256", json_encode($normalized));
    }

    private function getExchangeRate(): float
    {
        $rawRate = (float) Context::getContextByKey("USD_EXCHANGE_RATE");
        return ($rawRate > 0) ? $rawRate : self::DEFAULT_EXCHANGE_RATE;
    }

    private function formatCheckoutItems(array $cartRows, float $exchangeRate): array
    {
        $formatted = array();

        foreach ($cartRows as $row) {
            $noches = max(1, intval($row["noches"]));
            $adultos = intval($row["adultos"]);
            $ninos = intval($row["ninos"]);
            $totalConIsvHnl = (float) $row["subtotal"];

            $unitTotalHnl = round($totalConIsvHnl / $noches, 2);
            $desgloseHnl = CartHelper::desgloseIsv($unitTotalHnl);
            $unitPriceHnl = $desgloseHnl["subtotal"];
            $unitTaxHnl = $desgloseHnl["impuesto"];

            $unitTotalUsd = round($unitTotalHnl / $exchangeRate, 2);
            $desgloseUsd = CartHelper::desgloseIsv($unitTotalUsd);
            $unitPriceUsd = $desgloseUsd["subtotal"];
            $unitTaxUsd = $desgloseUsd["impuesto"];

            $lineTotalHnl = round($unitTotalHnl * $noches, 2);
            $lineTotalUsd = round($unitTotalUsd * $noches, 2);

            $numero = $row["numero_cabana"] ?: $row["id_cabana"];
            $huespedes = CartHelper::plural($adultos, "adulto", "adultos");
            if ($ninos > 0) {
                $huespedes .= ", " . CartHelper::plural($ninos, "niño", "niños");
            }
            $desc = CartHelper::fechaCorta($row["fecha_entrada"])
                . " al "
                . CartHelper::fechaCorta($row["fecha_salida"])
                . " · " . $huespedes;

            $formatted[] = array(
                "productId" => intval($row["id_cabana"]),
                "sku" => "CAB-" . $numero,
                "name" => (string) $row["nombre"],
                "description" => $desc,
                "fechaEntrada" => $row["fecha_entrada"],
                "fechaSalida" => $row["fecha_salida"],
                "disponible" => ($row["estado_cabana"] ?? "") === "DISPONIBLE",
                "quantity" => $noches,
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
