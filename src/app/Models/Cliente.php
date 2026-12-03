<?php

namespace App\Models;

// Classe do Laravel que permite autenticar um usuário
use Illuminate\Foundation\Auth\User as Authenticatable;

// Trait do Sanctum que permite gerar e gerenciar tokens de API
use Laravel\Sanctum\HasApiTokens;


class Cliente extends Authenticatable
{
    /*
    |--------------------------------------------------------------------------
    | 1 - AUTENTICAÇÃO COM LARAVEL SANCTUM
    |--------------------------------------------------------------------------
    |
    | O HasApiTokens permite que o cliente gere tokens de acesso.
    | Esses tokens serão utilizados pelo aplicativo para acessar
    | as rotas protegidas da API.
    |
    | Exemplo: $cliente->createToken('app-casa-barista')
    |
    */

    use HasApiTokens;
    protected $table = 'tbl_cliente';
    protected $primaryKey = 'id_cliente';
    public $timestamps = true;

    const CREATED_AT = 'data_criacao_cliente';

    const UPDATED_AT = 'data_atualizacao_cliente';

    protected $fillable = [
        'nome_cliente',
        'email_cliente',
        'senha_cliente',
        'foto_cliente',
        'status_cliente',
    ];


    /*
    | O hidden impede que determinados campos sejam exibidos
    | quando o Model for convertido em JSON ou array.
    | A senha não deve ser enviada ao aplicativo.
    */

    protected $hidden = [
        'senha_cliente',
    ];


    /*
    | O casts permite definir como determinados atributos serão tratados pelo Laravel.
    | A opção 'hashed' aplica automaticamente um hash à senha quando um novo valor é atribuído pelo Eloquent.
    | Isso protege a senha armazenada no banco de dados.
    */

    protected function casts(): array
    {
        return [
            'senha_cliente' => 'hashed',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'senha_cliente';
    }

    public function getAuthPassword(): string
    {
        return $this->senha_cliente;
    }

    public function ClienteDepoimento()
    {
        return $this->hasMany(
            Depoimento::class,
            'id_cliente',
            'id_cliente'
        );
    }
}
