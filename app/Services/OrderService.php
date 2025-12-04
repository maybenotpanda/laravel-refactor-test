<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

use App\Models\OrderItem;
use App\Models\Product;

class OrderService
{
    // Your code ...
    public function create(Request $request)
    {
        $rules = [
            'user_id' => 'required|integer',
            'items' => 'required|array',
            'items.*' => 'required|array:product_id,quantity',
            'items.*.product_id' => 'required',
            'items.*.quantity' => 'required'
        ];

        $data = $request->all();

        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            return response()->json([
                'error' => $validator->errors()
            ], 400);
        }

        foreach ($data['items'] as $item) {
            $product = Product::find($item['product_id']);

            if (!$product) {
                return response()->json(['error' => 'Product not found'], 404);
            }

            if ($product->stock <= 0) {
                // DB::rollBack();
                return response()->json(['error' => 'Out of stock'], 400);
            }

            OrderItem::create([
                'order_id' => null,
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'price' => $product->price,
            ]);

            $product->fill([
                'stock' => ($product->stock - $item['quantity'])
            ]);
            $product->save();

            $total += $product->price * $item['quantity'];
        }

        // $order = Order::create(

        // );
        return response()->json([
            'message' => 'success',
            'data' => $data
        ]);
    }
}
