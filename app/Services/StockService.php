<?php

namespace App\Services;

use App\Models\Deposit;
use App\Models\DepositProduct;
use App\Models\Products;
use App\Validators\QuantityValidator;
use Illuminate\Support\Facades\DB;

/**
 * Fuente de verdad del stock por deposito.
 *
 * products.product_quantity queda como campo legacy: se sigue actualizando para
 * no romper las pantallas que lo leen, pero el stock operativo (validaciones,
 * ventas, transferencias) sale de deposit_products.
 */
class StockService
{
    /**
     * Deposito por defecto: el general (local) si existe.
     */
    public static function mainDeposit(): ?Deposit
    {
        return Deposit::where('deposit_is_main', true)->first();
    }

    /**
     * Stock de un producto en un deposito.
     */
    public static function quantity(int $depositId, int $productId): float
    {
        return (float) DepositProduct::where('deposit_id', $depositId)
            ->where('product_id', $productId)
            ->value('dp_quantity');
    }

    /**
     * Suma cantidad al stock de un producto en un deposito.
     */
    public static function add(int $depositId, int $productId, float $quantity, bool $syncLegacy = true): void
    {
        if ($quantity == 0) {
            return;
        }

        $stock = DepositProduct::firstOrNew([
            'deposit_id' => $depositId,
            'product_id' => $productId,
        ]);

        $stock->dp_quantity = (float) $stock->dp_quantity + $quantity;
        $stock->save();

        if ($syncLegacy) {
            self::syncLegacyQuantity($productId);
        }
    }

    /**
     * Resta cantidad del stock de un producto en un deposito.
     * Lanza una excepcion si no alcanza el stock.
     */
    public static function subtract(int $depositId, int $productId, float $quantity, bool $syncLegacy = true): void
    {
        if ($quantity == 0) {
            return;
        }

        $stock = DepositProduct::where('deposit_id', $depositId)
            ->where('product_id', $productId)
            ->first();

        $available = $stock ? (float) $stock->dp_quantity : 0.0;

        if ($available < $quantity) {
            $product = Products::find($productId);
            $name = $product ? $product->product_name : "producto #{$productId}";
            throw new \App\Utils\QuantityValidationException(
                "Stock insuficiente para {$name}. Disponible: {$available}, requerido: {$quantity}"
            );
        }

        $stock->dp_quantity = $available - $quantity;
        $stock->save();

        if ($syncLegacy) {
            self::syncLegacyQuantity($productId);
        }
    }

    /**
     * Valida que la cantidad sea compatible con la unidad de medida del producto.
     */
    public static function validateQuantity(Products $product, float $quantity): void
    {
        if ($product->measurementUnit) {
            QuantityValidator::validate($quantity, $product->measurementUnit);
        }
    }

    /**
     * Mantiene products.product_quantity como suma de todos los depositos.
     */
    public static function syncLegacyQuantity(int $productId): void
    {
        $total = DepositProduct::where('product_id', $productId)->sum('dp_quantity');

        Products::where('id', $productId)->update([
            'product_quantity' => $total,
            'updated_at' => now(),
        ]);
    }

    /**
     * Sincroniza el stock de un deposito con una cantidad absoluta.
     * Se usa para los ajustes manuales desde la vista de depositos.
     */
    public static function setQuantity(int $depositId, int $productId, float $quantity): void
    {
        DepositProduct::updateOrCreate(
            ['deposit_id' => $depositId, 'product_id' => $productId],
            ['dp_quantity' => $quantity]
        );

        self::syncLegacyQuantity($productId);
    }

    /**
     * Verifica que el deposito tenga stock suficiente para todos los detalles.
     * Lanza una excepcion con el primer producto que no alcanza.
     *
     * @param array $details lista de ['product_id' => int, 'quantity' => float]
     */
    public static function assertEnoughStock(int $depositId, array $details): void
    {
        foreach ($details as $detail) {
            $product = Products::with('measurementUnit')->find($detail['product_id']);

            if (!$product) {
                throw new \Exception("Producto con ID {$detail['product_id']} no encontrado");
            }

            $quantity = (float) $detail['quantity'];

            self::validateQuantity($product, $quantity);

            $available = self::quantity($depositId, $product->id);

            if ($available < $quantity) {
                $unitName = $product->measurementUnit ? $product->measurementUnit->unit_name : 'Unidad';
                throw new \App\Utils\QuantityValidationException(
                    "Stock insuficiente para {$product->product_name}. Disponible: {$available} {$unitName}"
                );
            }
        }
    }

    /**
     * Bloquea las filas de stock de un deposito para evitar doble despacho concurrente.
     */
    public static function lockStock(int $depositId, array $productIds): void
    {
        if (empty($productIds)) {
            return;
        }

        DepositProduct::where('deposit_id', $depositId)
            ->whereIn('product_id', $productIds)
            ->lockForUpdate()
            ->get();
    }
}
