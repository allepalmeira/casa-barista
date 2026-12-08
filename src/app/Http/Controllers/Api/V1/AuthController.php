<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'email' => 'required|email',
            'senha' => 'required|string',
            'device_name' => 'nullable|string|max:80',
        ]);
        
        $cliente = Cliente::where('email_cliente', $dados['email'])
            ->first();
        $hash = (string) ($cliente?->senha_cliente ?? '');
        if (
            !$cliente || $cliente->status_cliente !== 'ATIVO'
            || password_get_info($hash)['algoName'] === 'unknown'
            || !Hash::check($dados['senha'], $hash)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Credenciais inválidas.'
            ], 401);
        }

        $token = $cliente->createToken(
            $dados['device_name'] ?? 'app-casa-barista'
        )->plainTextToken;
        return response()->json([
            'success' => true,
            'message' => 'Login realizado com sucesso.',
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'cliente' => [
                    'id_cliente' => $cliente->id_cliente,
                    'nome_cliente' => $cliente->nome_cliente,
                    'email_cliente' => $cliente->email_cliente,
                ],
            ],
        ], 200);
    }
    public function me(Request $request): JsonResponse
    {
        $cliente = $request->user();
        if (!$cliente instanceof Cliente) {
            return response()->json([
                'success' => false,
                'message' => 'Acesso negado.'
            ], 403);
        }
        
        return response()->json([
            'success' => true,
            'data' => $cliente->only([
                'id_cliente',
                'nome_cliente',
                'email_cliente',
                'foto_cliente',
                'status_cliente'
            ])
        ]);
    }
    public function logout(Request $request): JsonResponse
    {
        $cliente = $request->user();
        $token = $cliente instanceof Cliente
            ? $cliente->currentAccessToken() : null;
        if (!$token instanceof PersonalAccessToken) {
            return response()->json([
                'success' => false,
                'message' => 'Token inválido.'
            ], 401);
        }
        $token->delete();
        return response()->json([
            'success' => true,
            'message' => 'Logout realizado com sucesso.'
        ]);
    }
}
