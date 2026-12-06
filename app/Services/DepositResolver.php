<?php

namespace App\Services;

use App\Models\Deposit;
use App\Models\User;

/**
 * Resuelve el deposito desde el que opera un usuario.
 *
 * Precedente: WebController::getUserTills() hace lo mismo con las cajas.
 */
class DepositResolver
{
    /**
     * Deposito que debe usar el usuario para sus operaciones de stock.
     *
     * 1. Si el usuario tiene persona con depositos asignados -> el primero.
     * 2. Si tiene el permiso deposits.manage_all -> el deposito solicitado
     *    (si viene en el request) o el deposito general.
     * 3. Si no -> el deposito general (local).
     */
    public static function forUser(?User $user, ?int $requestedDepositId = null): ?Deposit
    {
        // 1. Depositos del funcionario
        if ($user && !is_null($user->person_id)) {
            $assigned = Deposit::assignedToPerson($user->person_id)->first();

            if ($assigned) {
                return $assigned;
            }
        }

        // 2. Supervisor: puede operar en cualquier deposito
        if ($user && $user->can('deposits.manage_all') && $requestedDepositId) {
            $deposit = Deposit::where('id', $requestedDepositId)
                ->where('deposit_is_active', true)
                ->first();

            if ($deposit) {
                return $deposit;
            }
        }

        // 3. Deposito general (local)
        return StockService::mainDeposit();
    }

    /**
     * Todos los depositos que el usuario puede consultar.
     * Con person_id null, todos pueden ver todos los depositos.
     */
    public static function queryable(?User $user)
    {
        return Deposit::query();
    }

    /**
     * Depositos asignados al usuario actual (para el formulario de ventas).
     */
    public static function forUserContext(?User $user): array
    {
        if ($user && !is_null($user->person_id)) {
            $assigned = Deposit::assignedToPerson($user->person_id)->get()->toArray();

            if (!empty($assigned)) {
                return $assigned;
            }
        }

        if ($user && $user->can('deposits.manage_all')) {
            return Deposit::where('deposit_is_active', true)->get()->toArray();
        }

        return [];
    }
}
