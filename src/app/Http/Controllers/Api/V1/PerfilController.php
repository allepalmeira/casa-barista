<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PerfilController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $cliente = $request->user();
        abort_unless($cliente instanceof Cliente, 403);
        return response()->json([
            'success' => true,
            'data' => $cliente->only([
                'id_cliente',
                'nome_cliente',
                'email_cliente',
                'foto_cliente'
            ])
        ]);
    }
    
    public function update(Request $request): JsonResponse
    {
        $cliente = $request->user();
        abort_unless($cliente instanceof Cliente, 403);
        $dados = $request->validate([
            'nome_cliente' => 'sometimes|required|string|max:50',
        ]);
        $cliente->update($dados);
        return response()->json([
            'success' => true,
            'message' => 'Perfil atualizado.',
            'data' => $cliente->only([
                'id_cliente',
                'nome_cliente',
                'email_cliente'
            ])
        ]);
    }
}
