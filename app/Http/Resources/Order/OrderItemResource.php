<?php

namespace App\Http\Resources\Order;

use App\Traits\HasCurrencyConversion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    use HasCurrencyConversion;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_name' => $this->product_name,
            'product_image' => $this->product_image,
            'is_external' => (bool) $this->is_external,
            'invoice_image' => $this->invoice_image_url,
            'shop_product_variant_id' => $this->shop_product_variant_id,
            // Snapshots taken when the order was placed. Orders created before
            // the snapshot columns existed fall back to the live catalogue so
            // old rows still render something.
            'product_id' => $this->product_id ?? $this->liveVariant()?->product?->id,
            'sku' => $this->sku ?? $this->liveVariant()?->sku,
            'model' => $this->model ?? $this->liveVariant()?->model,
            'available_quantity' => $this->available_quantity,
            'shop' => [
                'id' => $this->shop_id ?? $this->shopProductVariant?->shop_id,
                'name' => $this->shop_name ?? $this->shopProductVariant?->shop?->name,
            ],
            'note' => $this->note,
            'quantity' => $this->quantity,
            // Unit price, NOT the line total: the client multiplies by quantity.
            // `subtotal` / `total` below are line totals if you need them precomputed.
            // Prefer real money over DB defaults: unit_price was added with default 0,
            // so `??` alone would keep showing 0 for legacy rows that only filled `price`.
            'price' => $this->resolvedUnitPrice(),
            ...$this->withCurrency($this->resolvedUnitPrice(), 'unit_price'),
            ...$this->withCurrency($this->resolvedFinalPrice(), 'final_price'),
            ...$this->withCurrency($this->resolvedSubtotal(), 'subtotal'),
            ...$this->withCurrency((float) ($this->extras_total ?: 0), 'extras_total'),
            ...$this->withCurrency($this->resolvedLineTotal(), 'total'),
            'status' => $this->item_status,
            'variant_attributes' => $this->variant_attributes,
            // Same payload under the name the cart and product page use.
            'attributes' => $this->variant_attributes ?? [],
            'delivery_time' => $this->getDeliveryTime(),
            'extras' => $this->extras->map(function ($extra) {
                return [
                    'id' => $extra->extraDetail->id,
                    'detail_key' => $extra->extraDetail->detail_key,
                    'detail_value' => $extra->extraDetail->detail_value,
                    'price' => $extra->price,
                    'quantity' => $extra->quantity,
                    'price_currencies' => $this->dualCurrency($extra->price),
                ] ?? [];
            }),
        ];
    }

    /** Live catalogue row, used only as a fallback for pre-snapshot orders. */
    private function liveVariant()
    {
        return $this->shopProductVariant?->productVariant;
    }

    private function getDeliveryTime(): ?string
    {
        $product = $this->shopProductVariant?->productVariant?->product;

        if (!$product) {
            return null;
        }

        return $product->effective_delivery_time;
    }

    /** Catalogue unit price at purchase; fall back when snapshot columns are still 0. */
    private function resolvedUnitPrice(): float
    {
        foreach ([$this->unit_price, $this->price] as $value) {
            if ($value !== null && (float) $value > 0) {
                return (float) $value;
            }
        }

        return 0.0;
    }

    private function resolvedFinalPrice(): float
    {
        if ($this->final_price !== null && (float) $this->final_price > 0) {
            return (float) $this->final_price;
        }

        return $this->resolvedUnitPrice();
    }

    private function resolvedSubtotal(): float
    {
        if ($this->subtotal !== null && (float) $this->subtotal > 0) {
            return (float) $this->subtotal;
        }

        return $this->resolvedFinalPrice() * (int) $this->quantity;
    }

    private function resolvedLineTotal(): float
    {
        if ($this->total !== null && (float) $this->total > 0) {
            return (float) $this->total;
        }

        return $this->resolvedSubtotal() + (float) ($this->extras_total ?: 0);
    }
}
