<?php

namespace Controllers\Checkout;

use Controllers\PrivateController;
use Dao\Checkout\Transactions as TransactionsDao;
use Utilities\Security;
use Utilities\Site;
use Views\Renderer;

class TransactionDetail extends PrivateController
{
    public function run(): void
    {
        Site::addLink("public/css/checkout.css");

        $transactionId = intval($_GET["id"] ?? 0);
        $usercod = intval(Security::getUserId());
        $isAdmin = Security::isInRol($usercod, "ADMIN");

        $tx = $isAdmin
            ? TransactionsDao::getTransactionWithItemsAdmin($transactionId)
            : TransactionsDao::getTransactionWithItems($transactionId, $usercod);

        if (!$tx) {
            Renderer::render("paypal/transactionDetail", [
                "found" => false,
                "notFound" => true,
                "backUrl" => $isAdmin ? "index.php?page=Checkout-AllTransactions" : "index.php?page=Checkout_TransactionList"
            ]);
            return;
        }

        $items = [];
        foreach (($tx["items"] ?? []) as $item) {
            $items[] = [
                "itemSku" => htmlspecialchars((string) ($item["itemSku"] ?? ""), ENT_QUOTES, "UTF-8"),
                "itemName" => htmlspecialchars((string) ($item["itemName"] ?? ""), ENT_QUOTES, "UTF-8"),
                "itemDescription" => htmlspecialchars((string) ($item["itemDescription"] ?? ""), ENT_QUOTES, "UTF-8"),
                "unitPrice" => number_format((float) ($item["unitPrice"] ?? 0), 2, ".", ","),
                "unitTax" => number_format((float) ($item["unitTax"] ?? 0), 2, ".", ","),
                "quantity" => intval($item["quantity"] ?? 1),
                "lineTotal" => number_format((float) ($item["lineTotal"] ?? 0), 2, ".", ",")
            ];
        }

        $createdAt = strtotime((string) ($tx["createdAt"] ?? ""));
        Renderer::render("paypal/transactionDetail", [
            "found" => true,
            "notFound" => false,
            "hasItems" => count($items) > 0,
            "items" => $items,
            "transactionId" => intval($tx["transactionId"]),
            "referenceId" => htmlspecialchars((string) ($tx["referenceId"] ?? ""), ENT_QUOTES, "UTF-8"),
            "paypalOrderId" => htmlspecialchars((string) ($tx["paypalOrderId"] ?? ""), ENT_QUOTES, "UTF-8"),
            "paypalCaptureId" => htmlspecialchars((string) ($tx["paypalCaptureId"] ?? ""), ENT_QUOTES, "UTF-8"),
            "status" => htmlspecialchars((string) ($tx["status"] ?? ""), ENT_QUOTES, "UTF-8"),
            "currency" => htmlspecialchars((string) ($tx["currency"] ?? "USD"), ENT_QUOTES, "UTF-8"),
            "subtotal" => number_format((float) ($tx["subtotal"] ?? 0), 2, ".", ","),
            "taxTotal" => number_format((float) ($tx["taxTotal"] ?? 0), 2, ".", ","),
            "totalAmount" => number_format((float) ($tx["totalAmount"] ?? 0), 2, ".", ","),
            "payerName" => htmlspecialchars((string) ($tx["payerName"] ?? ""), ENT_QUOTES, "UTF-8"),
            "payerEmail" => htmlspecialchars((string) ($tx["payerEmail"] ?? ""), ENT_QUOTES, "UTF-8"),
            "createdAtFormatted" => $createdAt ? date("d/m/Y H:i", $createdAt) : "",
            "backUrl" => $isAdmin ? "index.php?page=Checkout-AllTransactions" : "index.php?page=Checkout_TransactionList"
        ]);
    }
}
