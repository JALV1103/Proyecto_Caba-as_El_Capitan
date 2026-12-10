<?php

namespace Controllers\Checkout;

use Controllers\PrivateController;
use Dao\Checkout\Transactions as TransactionsDao;
use Utilities\Security;
use Views\Renderer;

const TRANSACTION_LIST_VIEW = "paypal/transactionList";

class TransactionList extends PrivateController
{
    public function run(): void
    {
        $filters = [
            "q" => trim((string) ($_GET["q"] ?? "")),
            "desde" => trim((string) ($_GET["desde"] ?? "")),
            "hasta" => trim((string) ($_GET["hasta"] ?? "")),
        ];

        $transactions = [];
        foreach (TransactionsDao::getTransactionsByUser(intval(Security::getUserId()), $filters) as $transaction) {
            $transactions[] = [
                "transactionId" => intval($transaction["transactionId"]),
                "referenceId" => htmlspecialchars($transaction["referenceId"] ?? "", ENT_QUOTES, "UTF-8"),
                "paypalOrderId" => htmlspecialchars($transaction["paypalOrderId"] ?? "", ENT_QUOTES, "UTF-8"),
                "paypalCaptureId" => htmlspecialchars($transaction["paypalCaptureId"] ?? "", ENT_QUOTES, "UTF-8"),
                "paymentGateway" => htmlspecialchars($transaction["paymentGateway"] ?? "", ENT_QUOTES, "UTF-8"),
                "status" => htmlspecialchars($transaction["status"] ?? "", ENT_QUOTES, "UTF-8"),
                "currency" => htmlspecialchars($transaction["currency"] ?? "", ENT_QUOTES, "UTF-8"),
                "subtotal" => number_format(floatval($transaction["subtotal"] ?? 0), 2, ".", ","),
                "taxTotal" => number_format(floatval($transaction["taxTotal"] ?? 0), 2, ".", ","),
                "totalAmount" => number_format(floatval($transaction["totalAmount"] ?? 0), 2, ".", ","),
                "payerName" => htmlspecialchars($transaction["payerName"] ?? "", ENT_QUOTES, "UTF-8"),
                "payerEmail" => htmlspecialchars($transaction["payerEmail"] ?? "", ENT_QUOTES, "UTF-8"),
                "createdDate" => date("d/m/Y", strtotime($transaction["createdAt"] ?? "")),
                "createdTime" => date("H:i", strtotime($transaction["createdAt"] ?? ""))
            ];
        }

        $viewData = [
            "transactions" => $transactions,
            "hasTransactions" => count($transactions) > 0,
            "noTransactions" => count($transactions) === 0,
            "q" => htmlspecialchars($filters["q"], ENT_QUOTES, "UTF-8"),
            "desde" => htmlspecialchars($filters["desde"], ENT_QUOTES, "UTF-8"),
            "hasta" => htmlspecialchars($filters["hasta"], ENT_QUOTES, "UTF-8"),
        ];
        Renderer::render(
            TRANSACTION_LIST_VIEW,
            $viewData
        );
    }
}
