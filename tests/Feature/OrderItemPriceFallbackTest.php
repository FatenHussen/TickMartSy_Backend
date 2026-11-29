<?php

namespace Tests\Feature;

use App\Http\Resources\Order\OrderItemResource;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Legacy order_items rows often have price filled and unit_price left at the
 * column default of 0. The resource must not prefer that zero.
 */
class OrderItemPriceFallbackTest extends TestCase
{
    public function test_zero_unit_price_falls_back_to_legacy_price(): void
    {
        $item = new OrderItem([
            'product_name' => 'Manual Thermometer',
            'quantity' => 1,
            'price' => 5.8,
            'unit_price' => 0,
            'final_price' => 0,
            'subtotal' => 0,
            'extras_total' => 0,
            'total' => 0,
            'variant_attributes' => [],
        ]);
        $item->setRelation('extras', collect());

        $payload = (new OrderItemResource($item))->toArray(Request::create('/'));

        $this->assertSame(5.8, $payload['price']);
        $this->assertEquals(5.8, $payload['unit_price']);
        $this->assertEquals(5.8, $payload['final_price']);
        $this->assertEquals(5.8, $payload['subtotal']);
        $this->assertEquals(5.8, $payload['total']);
    }

    public function test_positive_unit_price_wins(): void
    {
        $item = new OrderItem([
            'product_name' => 'Digital Timer',
            'quantity' => 2,
            'price' => 1,
            'unit_price' => 4.5,
            'final_price' => 4.0,
            'subtotal' => 8.0,
            'extras_total' => 0,
            'total' => 8.0,
            'variant_attributes' => [],
        ]);
        $item->setRelation('extras', collect());

        $payload = (new OrderItemResource($item))->toArray(Request::create('/'));

        $this->assertSame(4.5, $payload['price']);
        $this->assertEquals(4.0, $payload['final_price']);
        $this->assertEquals(8.0, $payload['subtotal']);
        $this->assertEquals(8.0, $payload['total']);
    }
}
