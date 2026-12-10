<?php

namespace Dao\Checkout;

use Dao\Table;

class Transactions extends Table
{
    private function __construct()
    {
        throw new \Exception('Not implemented');
    }

    private function __clone()
    {
        throw new \Exception('Not implemented');
    }

    public static function createTransaction(array $txData, array $items = []): int
    {
        $existing = self::getByPayPalOrderId((string) ($txData["paypalOrderId"] ?? ""));
        if ($existing && isset($existing["transactionId"])) {
            return (int) $existing["transactionId"];
        }

        $conn = self::getConn();
        $startedTransaction = !$conn->inTransaction();
        if ($startedTransaction) {
            $conn->beginTransaction();
        }

        try {
            $sqlInsertTx = "INSERT INTO transactions (
                    usercod, referenceId, paypalOrderId, paypalCaptureId,
                    paymentGateway, status, currency, subtotal, taxTotal,
                    totalAmount, payerName, payerEmail, rawResponse
                ) VALUES (
                    :usercod, :referenceId, :paypalOrderId, :paypalCaptureId,
                    :paymentGateway, :status, :currency, :subtotal, :taxTotal,
                    :totalAmount, :payerName, :payerEmail, :rawResponse
                );";

            self::executeNonQuery(
                $sqlInsertTx,
                array(
                    "usercod" => (int) $txData["usercod"],
                    "referenceId" => (string) $txData["referenceId"],
                    "paypalOrderId" => (string) $txData["paypalOrderId"],
                    "paypalCaptureId" => (string) ($txData["paypalCaptureId"] ?? ""),
                    "paymentGateway" => (string) ($txData["paymentGateway"] ?? "PAYPAL"),
                    "status" => (string) $txData["status"],
                    "currency" => (string) ($txData["currency"] ?? "USD"),
                    "subtotal" => (float) ($txData["subtotal"] ?? 0),
                    "taxTotal" => (float) ($txData["taxTotal"] ?? 0),
                    "totalAmount" => (float) ($txData["totalAmount"] ?? 0),
                    "payerName" => (string) ($txData["payerName"] ?? ""),
                    "payerEmail" => (string) ($txData["payerEmail"] ?? ""),
                    "rawResponse" => (string) ($txData["rawResponse"] ?? "")
                ),
                $conn
            );

            $transactionId = (int) $conn->lastInsertId();

            if (!empty($items)) {
                $sqlInsertItem = "INSERT INTO transaction_items (
                        transactionId, productId, itemSku, itemName,
                        itemDescription, unitPrice, unitTax, quantity, lineTotal
                    ) VALUES (
                        :transactionId, :productId, :itemSku, :itemName,
                        :itemDescription, :unitPrice, :unitTax, :quantity, :lineTotal
                    );";

                foreach ($items as $item) {
                    $qty = (int) ($item["quantity"] ?? 1);
                    $unitPrice = (float) ($item["unitPrice"] ?? 0);
                    $unitTax = (float) ($item["unitTax"] ?? 0);
                    $lineTotal = round(($unitPrice + $unitTax) * $qty, 2);

                    self::executeNonQuery(
                        $sqlInsertItem,
                        array(
                            "transactionId" => $transactionId,
                            "productId" => isset($item["productId"]) ? (int) $item["productId"] : null,
                            "itemSku" => (string) ($item["sku"] ?? ""),
                            "itemName" => (string) ($item["name"] ?? ""),
                            "itemDescription" => (string) ($item["description"] ?? ""),
                            "unitPrice" => $unitPrice,
                            "unitTax" => $unitTax,
                            "quantity" => $qty,
                            "lineTotal" => $lineTotal
                        ),
                        $conn
                    );
                }
            }

            if ($startedTransaction) {
                $conn->commit();
            }

            return $transactionId;
        } catch (\Throwable $ex) {
            if ($startedTransaction && $conn->inTransaction()) {
                $conn->rollBack();
            }
            throw $ex;
        }
    }

    public static function getByPayPalOrderId(string $paypalOrderId)
    {
        if ($paypalOrderId === "") {
            return false;
        }
        $sql = "SELECT * FROM transactions WHERE paypalOrderId = :paypalOrderId LIMIT 1;";
        return self::obtenerUnRegistro($sql, array("paypalOrderId" => $paypalOrderId));
    }

    public static function getTransactionsByUser(int $usercod, array $filters = []): array
    {
        return self::searchTransactions($filters, $usercod);
    }

    public static function getTransactionWithItems(int $transactionId, int $usercod): ?array
    {
        $sqlTx = "SELECT * FROM transactions
                  WHERE transactionId = :transactionId AND usercod = :usercod
                  LIMIT 1;";
        $transaction = self::obtenerUnRegistro(
            $sqlTx,
            array(
                "transactionId" => $transactionId,
                "usercod" => $usercod
            )
        );

        if (!$transaction) {
            return null;
        }

        $sqlItems = "SELECT * FROM transaction_items
                     WHERE transactionId = :transactionId
                     ORDER BY itemId ASC;";
        $transaction["items"] = self::obtenerRegistros(
            $sqlItems,
            array("transactionId" => $transactionId)
        );

        return $transaction;
    }

    public static function getTransactionWithItemsAdmin(int $transactionId): ?array
    {
        $sqlTx = "SELECT t.*, u.username, u.useremail
                  FROM transactions t
                  INNER JOIN usuario u ON u.usercod = t.usercod
                  WHERE t.transactionId = :transactionId
                  LIMIT 1;";
        $transaction = self::obtenerUnRegistro(
            $sqlTx,
            array("transactionId" => $transactionId)
        );

        if (!$transaction) {
            return null;
        }

        $sqlItems = "SELECT * FROM transaction_items
                     WHERE transactionId = :transactionId
                     ORDER BY itemId ASC;";
        $transaction["items"] = self::obtenerRegistros(
            $sqlItems,
            array("transactionId" => $transactionId)
        );

        return $transaction;
    }

    public static function getAllTransactions(array $filters = []): array
    {
        return self::searchTransactions($filters, null);
    }

    public static function searchTransactions(array $filters = [], ?int $onlyUserCod = null): array
    {
        $sql = "SELECT
                    t.transactionId,
                    t.usercod,
                    u.username,
                    u.useremail,
                    t.referenceId,
                    t.paypalOrderId,
                    t.paypalCaptureId,
                    t.paymentGateway,
                    t.status,
                    t.currency,
                    t.subtotal,
                    t.taxTotal,
                    t.totalAmount,
                    t.payerName,
                    t.payerEmail,
                    t.createdAt
                FROM transactions t
                INNER JOIN usuario u ON u.usercod = t.usercod
                WHERE 1 = 1";

        $params = array();

        if ($onlyUserCod !== null && $onlyUserCod > 0) {
            $sql .= " AND t.usercod = :usercod";
            $params["usercod"] = $onlyUserCod;
        }

        $q = trim((string) ($filters["q"] ?? ""));
        if ($q !== "") {
            $like = "%" . $q . "%";
            $sql .= " AND (
                t.referenceId LIKE :qRef
                OR t.paypalOrderId LIKE :qOrder
                OR t.paypalCaptureId LIKE :qCapture
                OR t.payerName LIKE :qPayer
                OR t.payerEmail LIKE :qPayerEmail
                OR u.username LIKE :qUsername
                OR u.useremail LIKE :qUseremail
                OR EXISTS (
                    SELECT 1 FROM transaction_items ti
                    WHERE ti.transactionId = t.transactionId
                      AND (ti.itemName LIKE :qItemName OR ti.itemSku LIKE :qItemSku)
                )
            )";
            $params["qRef"] = $like;
            $params["qOrder"] = $like;
            $params["qCapture"] = $like;
            $params["qPayer"] = $like;
            $params["qPayerEmail"] = $like;
            $params["qUsername"] = $like;
            $params["qUseremail"] = $like;
            $params["qItemName"] = $like;
            $params["qItemSku"] = $like;
        }

        $status = strtoupper(trim((string) ($filters["status"] ?? "")));
        if ($status !== "") {
            $sql .= " AND t.status = :status";
            $params["status"] = $status;
        }

        $desde = trim((string) ($filters["desde"] ?? ""));
        if ($desde !== "" && preg_match("/^\d{4}-\d{2}-\d{2}$/", $desde)) {
            $sql .= " AND DATE(t.createdAt) >= :desde";
            $params["desde"] = $desde;
        }

        $hasta = trim((string) ($filters["hasta"] ?? ""));
        if ($hasta !== "" && preg_match("/^\d{4}-\d{2}-\d{2}$/", $hasta)) {
            $sql .= " AND DATE(t.createdAt) <= :hasta";
            $params["hasta"] = $hasta;
        }

        $sql .= " ORDER BY t.createdAt DESC, t.transactionId DESC;";

        return self::obtenerRegistros($sql, $params);
    }
}
