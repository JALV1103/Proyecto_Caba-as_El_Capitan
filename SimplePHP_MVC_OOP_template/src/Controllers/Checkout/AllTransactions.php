<?php

namespace Controllers\Checkout;

use Controllers\PrivateController;
use Dao\Checkout\Transactions as TransactionsDao;
use Views\Renderer;

class AllTransactions extends PrivateController
{
    public function run(): void
    {
        $filters = [
            "q" => trim((string) ($_GET["q"] ?? "")),
            "desde" => trim((string) ($_GET["desde"] ?? "")),
            "hasta" => trim((string) ($_GET["hasta"] ?? "")),
        ];

        $transactions = [];
        $totalRecaudado = 0.0;

        foreach (TransactionsDao::getAllTransactions($filters) as $transaction) {
            $monto = (float) ($transaction["totalAmount"] ?? 0);
            if (($transaction["status"] ?? "") === "COMPLETED") {
                $totalRecaudado += $monto;
            }

            $transactions[] = [
                "transactionId" => intval($transaction["transactionId"]),
                "username" => htmlspecialchars($transaction["username"] ?? "", ENT_QUOTES, "UTF-8"),
                "useremail" => htmlspecialchars($transaction["useremail"] ?? "", ENT_QUOTES, "UTF-8"),
                "referenceId" => htmlspecialchars($transaction["referenceId"] ?? "", ENT_QUOTES, "UTF-8"),
                "paypalOrderId" => htmlspecialchars($transaction["paypalOrderId"] ?? "", ENT_QUOTES, "UTF-8"),
                "paypalCaptureId" => htmlspecialchars($transaction["paypalCaptureId"] ?? "", ENT_QUOTES, "UTF-8"),
                "paymentGateway" => htmlspecialchars($transaction["paymentGateway"] ?? "", ENT_QUOTES, "UTF-8"),
                "status" => htmlspecialchars($transaction["status"] ?? "", ENT_QUOTES, "UTF-8"),
                "currency" => htmlspecialchars($transaction["currency"] ?? "", ENT_QUOTES, "UTF-8"),
                "totalAmount" => number_format($monto, 2, ".", ","),
                "payerName" => htmlspecialchars($transaction["payerName"] ?? "", ENT_QUOTES, "UTF-8"),
                "payerEmail" => htmlspecialchars($transaction["payerEmail"] ?? "", ENT_QUOTES, "UTF-8"),
                "createdDate" => date("d/m/Y", strtotime($transaction["createdAt"] ?? "")),
                "createdTime" => date("H:i", strtotime($transaction["createdAt"] ?? ""))
            ];
        }

        Renderer::render("paypal/allTransactions", [
            "transactions" => $transactions,
            "hasTransactions" => count($transactions) > 0,
            "noTransactions" => count($transactions) === 0,
            "totalCount" => count($transactions),
            "totalRecaudado" => number_format($totalRecaudado, 2, ".", ","),
            "q" => htmlspecialchars($filters["q"], ENT_QUOTES, "UTF-8"),
            "desde" => htmlspecialchars($filters["desde"], ENT_QUOTES, "UTF-8"),
            "hasta" => htmlspecialchars($filters["hasta"], ENT_QUOTES, "UTF-8"),
        ]);
    }
}
