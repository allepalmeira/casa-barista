<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class RecuperacaoSenhaController extends Controller
{
    // GERA O HASH DO CÓDIGO DE RECUPERAÇÃO
    private function hashCodigo(int $id, string $codigo): string
    {
        return hash_hmac(
            'sha256',
            $id . '|' . $codigo,
            config('app.key')
        );
    }

    // 1 - SOLICITAR RECUPERAÇÃO DE SENHA
    public function solicitar(Request $request): JsonResponse
    {
        // Validar o e-mail recebido
        $dados = $request->validate([
            'email' => 'required|email',
        ]);

        // Buscar o cliente e registrar o código no banco
        $envio = DB::transaction(function () use ($dados) {

            // Buscar somente clientes ativos
            $cliente = Cliente::where(
                'email_cliente',
                $dados['email']
            )
                ->where('status_cliente', 'ATIVO')
                ->lockForUpdate()
                ->first();

            // Não revelar se o e-mail está cadastrado
            if (!$cliente) {
                return null;
            }

            // Gerar código aleatório de 4 dígitos
            $codigo = sprintf('%04d', random_int(0, 9999));

            // Criar ou atualizar a recuperação do cliente
            DB::table('password_reset_codes')->updateOrInsert(
                ['id_cliente' => $cliente->id_cliente],
                [
                    'codigo_hash' => $this->hashCodigo(
                        $cliente->id_cliente,
                        $codigo
                    ),
                    'tentativas' => 0,
                    'expira_em' => now()->addMinutes(5),
                    'validado_em' => null,
                    'reset_token_hash' => null,
                    'reset_expira_em' => null,
                    'consumido_em' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            return [$cliente->email_cliente, $codigo];
        });

        // Enviar o código por e-mail
        if ($envio) {
            try {
                Mail::raw(
                    "Seu código é {$envio[1]}. Válido por 5 minutos.",
                    function ($mensagem) use ($envio) {
                        $mensagem
                            ->to($envio[0])
                            ->subject(
                                'Casa do Barista - Recuperação de senha'
                            );
                    }
                );
            } catch (\Throwable $e) {
                // Registrar falhas sem expor detalhes na API
                report($e);
            }
        }

        // Resposta genérica por segurança
        return response()->json([
            'success' => true,
            'message' =>
            'Se cadastrado, enviaremos um código de verificação.'
        ], 200);
    }


    // 2 - VALIDAR O CÓDIGO DE RECUPERAÇÃO
    public function validar(Request $request): JsonResponse
    {
        // Validar os dados recebidos
        $dados = $request->validate([
            'email' => 'required|email',
            'codigo' => 'required|digits:4',
        ]);

        // Consultar e validar a recuperação
        $token = DB::transaction(function () use ($dados) {

            // Buscar cliente ativo
            $cliente = Cliente::where(
                'email_cliente',
                $dados['email']
            )
                ->where('status_cliente', 'ATIVO')
                ->lockForUpdate()
                ->first();

            if (!$cliente) {
                return null;
            }

            // Buscar o registro de recuperação
            $consulta = DB::table('password_reset_codes')
                ->where('id_cliente', $cliente->id_cliente);

            $recuperacao = $consulta->lockForUpdate()->first();

            // Verificar se o código ainda pode ser utilizado
            if (
                !$recuperacao ||
                $recuperacao->consumido_em ||
                $recuperacao->validado_em ||
                $recuperacao->tentativas >= 5 ||
                Carbon::parse($recuperacao->expira_em)->isPast()
            ) {
                return null;
            }

            // Comparar o código recebido com o hash armazenado
            $codigoHash = $this->hashCodigo(
                $cliente->id_cliente,
                (string) $dados['codigo']
            );

            if (!hash_equals(
                $recuperacao->codigo_hash,
                $codigoHash
            )) {
                // Registrar uma tentativa incorreta
                $consulta->increment('tentativas', 1, [
                    'updated_at' => now()
                ]);

                return null;
            }

            // Código correto: gerar token temporário
            $token = bin2hex(random_bytes(32));

            // Armazenar somente o hash do token
            $consulta->update([
                'validado_em' => now(),
                'reset_token_hash' => hash('sha256', $token),
                'reset_expira_em' => now()->addMinutes(10),
                'updated_at' => now()
            ]);

            return $token;
        });

        // Código inválido, expirado ou bloqueado
        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Código inválido ou expirado.'
            ], 422);
        }

        // Código validado com sucesso
        return response()->json([
            'success' => true,
            'message' => 'Código validado com sucesso.',
            'data' => [
                'reset_token' => $token
            ]
        ], 200);
    }


    // 3 - REDEFINIR A SENHA DO CLIENTE
    public function redefinir(Request $request): JsonResponse
    {
        // 1 - Validar os dados recebidos
        $dados = $request->validate([
            'reset_token' => 'required|string|size:64',
            'nova_senha' => 'required|string|min:8|confirmed',
        ]);

        // 2 - Gerar hash do token recebido
        $hash = hash('sha256', $dados['reset_token']);

        // 3 - Localizar a recuperação
        $id = DB::table('password_reset_codes')
            ->where('reset_token_hash', $hash)
            ->value('id_cliente');

        // 4 - Validar a autorização e atualizar a senha
        $ok = $id && DB::transaction(function () use ($id, $hash, $dados) {

            // Buscar o cliente ativo e bloquear o registro
            $cliente = Cliente::whereKey($id)
                ->where('status_cliente', 'ATIVO')
                ->lockForUpdate()
                ->first();

            if (!$cliente) {
                return false;
            }

            // Buscar a solicitação de recuperação
            $consulta = DB::table('password_reset_codes')
                ->where('id_cliente', $id);

            $recuperacao = $consulta->lockForUpdate()->first();

            // Verificar se o token ainda é válido
            if (
                !$recuperacao ||
                !$recuperacao->reset_token_hash ||
                !hash_equals($recuperacao->reset_token_hash, $hash) ||
                !$recuperacao->validado_em ||
                $recuperacao->consumido_em ||
                !$recuperacao->reset_expira_em ||
                Carbon::parse($recuperacao->reset_expira_em)->isPast()
            ) {
                return false;
            }

            // 5 - Atualizar a senha com hash
            $cliente->senha_cliente = Hash::make($dados['nova_senha']);
            $cliente->save();

            // 6 - Impedir reutilização do token
            $consulta->update([
                'consumido_em' => now(),
                'reset_token_hash' => null,
                'updated_at' => now(),
            ]);

            // 7 - Revogar todos os tokens Sanctum do cliente
            $cliente->tokens()->delete();

            return true;
        });

        // Token inválido ou expirado
        if (!$ok) {
            return response()->json([
                'success' => false,
                'message' => 'Autorização inválida ou expirada.'
            ], 422);
        }

        // Senha redefinida
        return response()->json([
            'success' => true,
            'message' => 'Senha redefinida com sucesso.'
        ], 200);
    }

    
}
