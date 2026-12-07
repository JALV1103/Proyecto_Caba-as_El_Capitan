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

    /**
     * Registra una transacción aprobada junto con sus ítems en una sola transacción SQL.
     * Si el paypalOrderId ya fue registrado previamente, devuelve su ID existente.
     */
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

    /**
     * Consulta para Histórico de Transacciones por usuario.
     */
    public static function getTransactionsByUser(int $usercod): array
    {
        $sql = "SELECT
                    transactionId,
                    usercod,
                    referenceId,
                    paypalOrderId,
                    paypalCaptureId,
                    paymentGateway,
                    status,
                    currency,
                    subtotal,
                    taxTotal,
                    totalAmount,
                    payerName,
                    payerEmail,
                    createdAt
                FROM transactions
                WHERE usercod = :usercod
                ORDER BY createdAt DESC, transactionId DESC;";

        return self::obtenerRegistros($sql, array("usercod" => $usercod));
    }

    /**
     * Consulta el detalle completo de una transacción perteneciente al usuario.
     */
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
}
