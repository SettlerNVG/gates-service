<?php

namespace App\Http\Controllers;

use App\Services\WithdrawalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class WithdrawalController extends Controller
{
    private WithdrawalService $withdrawalService;

    public function __construct(WithdrawalService $withdrawalService)
    {
        $this->withdrawalService = $withdrawalService;
    }

    /**
     * Создаем и отправляем вывод средств
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'asset_gate' => 'required|string|exists:gates,name',
            'to_address' => 'required|string|regex:/^0x[a-fA-F0-9]{40}$/',
            'amount' => 'required|string|regex:/^\d+(\.\d+)?$/',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation failed',
                'messages' => $validator->errors(),
            ], 422);
        }

        try {
            $withdrawal = $this->withdrawalService->createWithdrawal(
                $request->input('asset_gate'),
                $request->input('to_address'),
                $request->input('amount')
            );

            return response()->json([
                'id' => $withdrawal->id,
                'asset_gate' => $withdrawal->assetGate->name,
                'amount' => $withdrawal->amount,
                'amount_base_units' => $withdrawal->amount_base_units,
                'status' => $withdrawal->status,
                'tx_hash' => $withdrawal->tx_hash,
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
