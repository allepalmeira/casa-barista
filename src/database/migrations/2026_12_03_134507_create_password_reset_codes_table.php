
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // CRIAR A TABELA
    public function up(): void
    {
        Schema::create('password_reset_codes', function (Blueprint $table) {

            // Identificador da recuperação
            $table->id();

            // Cliente que solicitou a recuperação
            $table->integer('id_cliente')->unique();

            // Hash do código enviado por e-mail
            $table->string('codigo_hash', 64);

            // Quantidade de tentativas realizadas
            $table->unsignedTinyInteger('tentativas')->default(0);

            // Prazo de validade do código
            $table->timestamp('expira_em');

            // Momento em que o código foi validado
            $table->timestamp('validado_em')->nullable();

            // Hash do token temporário para troca de senha
            $table->string('reset_token_hash', 64)
                ->nullable()
                ->unique();

            // Validade do token temporário
            $table->timestamp('reset_expira_em')->nullable();

            // Indica se a recuperação já foi utilizada
            $table->timestamp('consumido_em')->nullable();

            // Datas de criação e atualização
            $table->timestamps();

            // Relacionamento com tbl_cliente
            $table->foreign('id_cliente')
                ->references('id_cliente')
                ->on('tbl_cliente')
                ->cascadeOnDelete();
        });
    }

    // DESFAZER A MIGRATION
    public function down(): void
    {
        Schema::dropIfExists('password_reset_codes');
    }
};
