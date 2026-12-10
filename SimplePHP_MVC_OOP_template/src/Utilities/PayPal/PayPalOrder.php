<?php

namespace Utilities\PayPal;

class PayPalOrder
{
    private $_body = array(
        "intent" => "CAPTURE",
        "purchase_units" => array(),
        "application_context" => array(
            "brand_name" => "Cabañas El Capitán",
            "shipping_preference" => "NO_SHIPPING",
            "user_action" => "PAY_NOW",
            "cancel_url" => "",
            "return_url" => ""
        )
    );

    private $_purchaseUnitTemplate = array(
        "reference_id" => "",
        "custom_id" => "",
        "amount" => array(
            "value" => "0.00",
            "currency_code" => "USD",
            "breakdown" => array(
                "item_total" => array(
                    "currency_code" => "USD",
                    "value" => "0.00"
                ),
                "shipping" => array(
                    "currency_code" => "USD",
                    "value" => "0.00"
                ),
                "handling" => array(
                    "currency_code" => "USD",
                    "value" => "0.00"
                ),
                "tax_total" => array(
                    "currency_code" => "USD",
                    "value" => "0.00"
                ),
                "shipping_discount" => array(
                    "currency_code" => "USD",
                    "value" => "0.00"
                ),
            )
        ),
        "items" => array()
    );

    private $_itemTemplate = array(
        "name" => "",
        "description" => "",
        "sku" => "",
        "unit_amount" => array(
            "currency_code" => "USD",
            "value" => "0.00",
        ),
        "tax" => array(
            "currency_code" => "USD",
            "value" => "0.00",
        ),
        "quantity" => "0",
        "category" => "DIGITAL_GOODS"
    );

    public function __construct($referenceID, $cancelUrl, $returnUrl, string $currencyCode = "USD")
    {
        $unit = $this->_purchaseUnitTemplate;
        $unit["reference_id"] = (string) $referenceID;
        $unit["amount"]["currency_code"] = $currencyCode;
        foreach ($unit["amount"]["breakdown"] as $key => $value) {
            $unit["amount"]["breakdown"][$key]["currency_code"] = $currencyCode;
        }
        $this->_body["purchase_units"][] = $unit;
        $this->_body["application_context"]["cancel_url"] = $cancelUrl;
        $this->_body["application_context"]["return_url"] = $returnUrl;
    }

    public function setCustomId(string $customId): void
    {
        $this->_body["purchase_units"][0]["custom_id"] = $customId;
    }

    public function getOrder(): array
    {
        return $this->_body;
    }

    public function addItem($name, $description, $sku, $price, $tax, $quantity, $category = "DIGITAL_GOODS"): void
    {
        $currency = $this->_body["purchase_units"][0]["amount"]["currency_code"];
        $newItem = $this->_itemTemplate;
        $newItem["name"] = substr((string) $name, 0, 127);
        $newItem["description"] = substr((string) $description, 0, 127);
        $newItem["sku"] = substr((string) $sku, 0, 127);
        $newItem["unit_amount"]["currency_code"] = $currency;
        $newItem["unit_amount"]["value"] = $this->formatAmount((float) $price);
        $newItem["tax"]["currency_code"] = $currency;
        $newItem["tax"]["value"] = $this->formatAmount((float) $tax);
        $newItem["quantity"] = (string) max(1, (int) $quantity);
        $newItem["category"] = $category;

        $this->addToBody($newItem);
    }

    public function getSummary(): array
    {
        $unit = $this->_body["purchase_units"][0];
        return array(
            "reference_id" => $unit["reference_id"],
            "currency_code" => $unit["amount"]["currency_code"],
            "item_total" => $unit["amount"]["breakdown"]["item_total"]["value"],
            "tax_total" => $unit["amount"]["breakdown"]["tax_total"]["value"],
            "total" => $unit["amount"]["value"],
            "items" => $unit["items"]
        );
    }

    private function addToBody(array $newItem): void
    {
        $itemTotal = (float) $this->_body["purchase_units"][0]["amount"]["breakdown"]["item_total"]["value"];
        $taxTotal = (float) $this->_body["purchase_units"][0]["amount"]["breakdown"]["tax_total"]["value"];

        $this->_body["purchase_units"][0]["items"][] = $newItem;

        $qty = (int) $newItem["quantity"];
        $itemTotal += round(((float) $newItem["unit_amount"]["value"]) * $qty, 2);
        $taxTotal += round(((float) $newItem["tax"]["value"]) * $qty, 2);
        $total = round($itemTotal + $taxTotal, 2);

        $this->_body["purchase_units"][0]["amount"]["breakdown"]["item_total"]["value"] = $this->formatAmount($itemTotal);
        $this->_body["purchase_units"][0]["amount"]["breakdown"]["tax_total"]["value"] = $this->formatAmount($taxTotal);
        $this->_body["purchase_units"][0]["amount"]["value"] = $this->formatAmount($total);
    }

    private function formatAmount(float $amount): string
    {
        return number_format(round($amount, 2), 2, ".", "");
    }
}
