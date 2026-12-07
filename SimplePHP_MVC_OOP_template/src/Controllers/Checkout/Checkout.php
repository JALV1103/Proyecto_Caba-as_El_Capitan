<?php

namespace Controllers\Checkout;

use Controllers\PublicController;
use Utilities\Context;
use Utilities\PayPal\PayPalOrder;
use Utilities\PayPal\PayPalRestApi;
use Utilities\Site;

class Checkout extends PublicController
{
    public function run(): void
    {
        Site::addLink("public/css/checkout.css");

        $items = $this->getCheckoutItems();
        $totals = $this->calculateTotals($items);

        $viewData = array(
            "items" => $items,
            "hasItems" => count($items) > 0,
            "subtotal" => number_format($totals["subtotal"], 2, ".", ","),
            "tax" => number_format($totals["tax"], 2, ".", ","),
            "total" => number_format($totals["total"], 2, ".", ","),
            "currency" => "USD",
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
                    $baseUrl . "/index.php?page=Checkout_Accept"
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
                $_SESSION["checkout_totals"] = $totals;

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

    /**
     * Obtiene los ítems a cobrar.
     *
     * TODO: Cuando el módulo de Carrito de Compras esté listo, reemplazar
     * estos datos de prueba por la consulta al DAO del carrito del usuario.
     */
    private function getCheckoutItems(): array
    {
        $mockItems = array(
            array(
                "sku" => "CAB-001",
                "name" => "Cabaña El Capitán - Vista al Bosque",
                "description" => "Reserva por noche (2 personas)",
                "unitPrice" => 120.00,
                "unitTax" => 18.00,
                "quantity" => 2
            ),
            array(
                "sku" => "SRV-002",
                "name" => "Desayuno Campestre",
                "description" => "Paquete de desayuno tradicional por día",
                "unitPrice" => 15.00,
                "unitTax" => 2.25,
                "quantity" => 2
            )
        );

        $formatted = array();
        foreach ($mockItems as $item) {
            $lineSubtotal = $item["unitPrice"] * $item["quantity"];
            $lineTax = $item["unitTax"] * $item["quantity"];
            $item["unitPriceFormatted"] = number_format($item["unitPrice"], 2, ".", ",");
            $item["unitTaxFormatted"] = number_format($item["unitTax"], 2, ".", ",");
            $item["lineTotalFormatted"] = number_format($lineSubtotal + $lineTax, 2, ".", ",");
            $formatted[] = $item;
        }

        return $formatted;
    }

    private function calculateTotals(array $items): array
    {
        $subtotal = 0.0;
        $tax = 0.0;

        foreach ($items as $item) {
            $subtotal += ((float) $item["unitPrice"]) * ((int) $item["quantity"]);
            $tax += ((float) $item["unitTax"]) * ((int) $item["quantity"]);
        }

        return array(
            "subtotal" => round($subtotal, 2),
            "tax" => round($tax, 2),
            "total" => round($subtotal + $tax, 2)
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
