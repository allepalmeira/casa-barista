<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API Casa do Barista</title>

    {{-- Mesmos estilos do dashboard (AdminLTE + identidade da Casa do Barista) --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
        crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('admin/css/adminlte.css') }}">
    <link rel="stylesheet" href="{{ asset('admin/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('admin/css/estilo-admin.css') }}">

    <style>
        body {
            background: var(--cor-fundo-1);
        }

        .api-topo {
            background: #0b0b0b;
            padding: 20px 0;
        }

        .api-topo img {
            width: 150px;
        }

        /* Títulos e textos sobre o card marrom */
        .card .card-title,
        .card .card-footer {
            color: var(--cor-fundo-1);
        }

        th {
            color: var(--cor-fundo-1) !important;
        }

        td code {
            color: var(--cor-primaria);
            word-break: break-word;
        }

        .metodo {
            min-width: 62px;
            font-family: var(--fonte-texto);
            letter-spacing: .5px;
        }

        .badge-implementado {
            background: var(--cor-destaque);
            color: var(--cor-fundo-1);
        }

        .badge-previsto {
            background: #cdbba8;
            color: var(--cor-texto);
        }

        pre.exemplo {
            background: var(--cor-fundo-2);
            color: var(--cor-fundo-1);
            border-radius: 6px;
            padding: 16px;
            margin: 0;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .aviso-api {
            border-left: 4px solid var(--cor-secundaria-2);
            background: #fff8;
            padding: 12px 16px;
            border-radius: 4px;
        }
    </style>
</head>

<body>

    {{-- TOPO --}}
    <header class="api-topo">
        <div class="container text-center">
            <img src="{{ asset('barista/img/logo-casa-do-barista.svg') }}" alt="Casa do Barista">
        </div>
    </header>

    <main class="py-4">
        <div class="container">

            {{-- TITULO --}}
            <div class="row mb-3">
                <div class="col-sm-8">
                    <h1 class="mb-0 fs-3">Documentação da API</h1>
                    <p class="mb-0">Casa do Barista - API REST v1</p>
                </div>
                <div class="col-sm-4">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item"><a href="{{ route('home') }}">Site</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Documentação da API</li>
                        </ol>
                    </nav>
                </div>
            </div>

            {{-- INFORMAÇÕES --}}
            <div class="aviso-api mb-4">
                <p class="mb-2">
                    Documentação dos endpoints para integração com o aplicativo do cliente. O aplicativo atende
                    clientes sentados em uma mesa, identificada exclusivamente por um QR Code. Diferentes clientes
                    autenticados podem participar do mesmo atendimento; cada item registra quem o solicitou. O
                    pagamento é presencial e o encerramento é confirmado pela equipe.
                </p>
                <p class="mb-2">
                    <strong>URL base:</strong> <code>{{ url('/api/v1') }}</code>
                </p>
                <p class="mb-2">
                    <strong>Autenticação:</strong> rotas protegidas exigem o cabeçalho
                    <code>Authorization: Bearer SEU_TOKEN_SANCTUM</code>.
                    Para enviar dados nos testes, utilize <code>Content-Type: application/json</code> no Postman.
                </p>
                <p class="mb-0">
                    <span class="badge badge-implementado">Implementado</span> rota disponível no projeto.
                    <span class="badge badge-previsto">Previsto</span> rota planejada.
                    A execução direta na página é oferecida somente para consultas GET públicas e sem efeitos colaterais.
                </p>
            </div>

            <div class="aviso-api mb-4" role="note">
                <p class="mb-2"><strong>Como testar no Postman</strong></p>
                <p class="mb-2">Utilize <code>Accept: application/json</code> em todas as requisicoes. Para enviar um Body, escolha <code>raw</code>, selecione <code>JSON</code> e informe <code>Content-Type: application/json</code>.</p>
                <p class="mb-2">Nas rotas protegidas, use <code>Authorization: Bearer TOKEN_SANCTUM</code>. O codigo de quatro digitos e o <code>reset_token</code> de recuperacao <strong>nao</strong> substituem esse token.</p>
                <p class="mb-0">O envio de recuperacao foi testado localmente com <code>MAIL_MAILER=log</code>. A entrega por SMTP no ambiente publicado exige configuracao e testes proprios. Exemplos de tokens e senhas nesta pagina sao ficticios.</p>
            </div>

            @php
                // Formato padrão: success (bool), message (string) e data (objeto/lista).
                // Último item = true quando o endpoint já existe em routes/api.php
                $secoes = [
                    '1. Sistema e leitura da mesa' => [
                        ['GET', '/status', 'Monitorar saúde da API', '200: { success, data: { aplicacao, api, status } }', true],
                        ['POST', '/mesas/validar-qr', 'Validar token da mesa, disponibilidade e contexto', '200: { success, data: { id_mesa, numero, disponivel } } | 404 mesa inválida', false],
                    ],
                    '2. Conta e autenticação do cliente' => [
                        ['POST', '/auth/cadastro', 'Criar conta; e-mail único; senha hash', '201: { success, data: { cliente, token } } | 422 validação', false],
                        ['POST', '/auth/login', 'Autenticar cliente e gerar token Sanctum', '200: { success, message, data: { token, token_type, cliente } } | 401 credenciais inválidas', true],
                        ['POST', '/auth/logout', 'Revogar o token Sanctum atual (Bearer obrigatório)', '200: { success, message } | 401 não autenticado', true],
                        ['GET', '/auth/me', 'Consultar a identidade do cliente (Bearer obrigatório)', '200: { success, data: { id_cliente, nome_cliente, email_cliente, foto_cliente, status_cliente } } | 401', true],
                        ['POST', '/auth/esqueci-senha', 'Solicitar código de recuperação por e-mail', '200: { success, message } (resposta genérica; não comprova entrega do e-mail) | 429 limite de requisições', true],
                        ['POST', '/auth/validar-codigo', 'Verificar código de quatro dígitos e emitir reset_token temporário', '200: { success, message, data: { reset_token } } | 422 código inválido/expirado | 429', true],
                        ['POST', '/auth/redefinir-senha', 'Redefinir senha usando reset_token e confirmação; revogar tokens anteriores', '200: { success, message } | 422 autorização inválida/expirada | 429', true],
                    ],
                    '3. Home e cardápio' => [
                        ['GET', '/categorias', 'Listar categorias ativas', '200: { success, total, data: [categoria] }', false],
                        ['GET', '/produto', 'Listar produtos ativos em ordem alfabética (rota atual; no catálogo: /produtos, com busca, categoria e destaque)', '200: { success, message, total, data: [produto] }', true],
                        ['GET', '/produtos/{id}', 'Detalhes de produto disponível', '200: { success, data: produto } | 404', false],
                        ['GET', '/produtos/{id}/opcoes', 'Personalizações configuradas, se houver', '200: { success, data: [opcao] }', false],
                    ],
                    '4. Atendimento e pedidos compartilhados' => [
                        ['POST', '/atendimentos/participar', 'Ingressar/associar cliente a uma mesa validada', '200: { success, data: { id_atendimento, mesa } }', false],
                        ['GET', '/atendimentos/atual', 'Consultar atendimento corrente do cliente', '200: { success, data: atendimento } | 404 sem atendimento', false],
                        ['GET', '/atendimentos/{id}', 'Consultar resumo, itens, totais e status', '200: { success, data: { itens, total, status } }', false],
                        ['POST', '/atendimentos/{id}/itens', 'Registrar quantidade, observação, autor e preço', '201: { success, data: item } | 422', false],
                        ['GET', '/atendimentos/{id}/status', 'Consultar status para atualização periódica', '200: { success, data: { status, atualizado_em } }', false],
                        ['POST', '/atendimentos/{id}/chamados', 'Pedir auxílio/alteração/cancelamento', '201: { success, data: chamado }', false],
                        ['POST', '/atendimentos/{id}/fechamento', 'Solicitar fechamento e informar participantes', '200: { success, message }', false],
                        ['POST', '/atendimentos/{id}/avaliacao', 'Avaliar visita concluída', '201: { success, message } | 422', false],
                    ],
                    '5. Perfil e histórico' => [
                        ['GET', '/perfil', 'Consultar dados cadastrais (Bearer obrigatório)', '200: { success, data: cliente } | 401', true],
                        ['PATCH', '/perfil', 'Atualizar dados permitidos do cliente (Bearer obrigatório)', '200: { success, data: cliente } | 422', true],
                        ['GET', '/perfil/visitas', 'Listar somente visitas do usuário', '200: { success, total, data: [visita] }', false],
                        ['GET', '/perfil/visitas/{id}', 'Detalhes de visita autorizada', '200: { success, data: visita } | 403/404', false],
                    ],
                ];

                // Somente estas rotas são executadas diretamente pela página.
                // Nunca enviar automaticamente POST, PATCH ou consultas que exijam autenticação.
                // Respostas observadas nos testes locais da TIPI06.
                // Nunca incluir credenciais verdadeiras em uma documentacao publica.
                $exemplosResposta = [
                    '/status' => [
                        'success' => true,
                        'data' => ['aplicacao' => 'Casa do Barista', 'api' => 'v1', 'status' => 'online'],
                    ],
                    '/auth/login' => [
                        'success' => true,
                        'message' => 'Login realizado com sucesso.',
                        'data' => [
                            'token' => 'TOKEN_SANCTUM_EXEMPLO',
                            'token_type' => 'Bearer',
                            'cliente' => [
                                'id_cliente' => 7,
                                'nome_cliente' => 'Cliente Teste TIPI06',
                                'email_cliente' => 'cliente.teste@exemplo.com',
                            ],
                        ],
                    ],
                    '/auth/me' => [
                        'success' => true,
                        'data' => [
                            'id_cliente' => 7,
                            'nome_cliente' => 'Cliente Teste TIPI06',
                            'email_cliente' => 'cliente.teste@exemplo.com',
                            'foto_cliente' => 'cliente/avatar-padrao.png',
                            'status_cliente' => 'ATIVO',
                        ],
                    ],
                    '/auth/logout' => [
                        'success' => true,
                        'message' => 'Logout realizado com sucesso.',
                    ],
                    '/auth/esqueci-senha' => [
                        'success' => true,
                        'message' => 'Se cadastrado, enviaremos um código de verificação.',
                    ],
                    '/auth/validar-codigo' => [
                        'success' => true,
                        'message' => 'Código validado com sucesso.',
                        'data' => ['reset_token' => 'TOKEN_TEMPORARIO_EXEMPLO'],
                    ],
                    '/auth/redefinir-senha' => [
                        'success' => true,
                        'message' => 'Senha redefinida com sucesso.',
                    ],
                ];

                $rotasTesteAoVivo = ['/status', '/produto'];

                // Exemplos fictícios para copiar no Postman. Nunca publique senhas ou tokens reais.
                $exemplos = [
                    '/auth/login' => '{"email":"cliente.teste@exemplo.com","senha":"SUA_SENHA","device_name":"postman-tipi06"}',
                    '/auth/esqueci-senha' => '{"email":"cliente.teste@exemplo.com"}',
                    '/auth/validar-codigo' => '{"email":"cliente.teste@exemplo.com","codigo":"0000"}',
                    '/auth/redefinir-senha' => '{"reset_token":"RESET_TOKEN_RECEBIDO","nova_senha":"NOVA_SENHA_SEGURA","nova_senha_confirmation":"NOVA_SENHA_SEGURA"}',
                    '/perfil' => '{"nome_cliente":"Nome de Exemplo"}',
                ];
                $rotasProtegidas = ['/auth/logout', '/auth/me', '/perfil'];

                $cores = ['GET' => 'success', 'POST' => 'warning', 'PATCH' => 'danger', 'PUT' => 'danger', 'DELETE' => 'danger'];
            @endphp

            {{-- ENDPOINTS --}}
            @foreach ($secoes as $titulo => $endpoints)
                <div class="card mb-4">
                    <div class="card-header">
                        <h3 class="card-title">{{ $titulo }}</h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle m-0">
                                <thead>
                                    <tr>
                                        <th>Método</th>
                                        <th>Rota (relativa a /api/v1)</th>
                                        <th>Finalidade</th>
                                        <th>Situação</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($endpoints as [$metodo, $rota, $finalidade, $resposta, $ok])
                                        <tr>
                                            <td>
                                                <span class="badge metodo text-bg-{{ $cores[$metodo] ?? 'success' }}">{{ $metodo }}</span>
                                            </td>
                                            <td><code>{{ $rota }}</code></td>
                                            <td>{{ $finalidade }}</td>
                                            <td>
                                                <button type="button"
                                                    class="badge border-0 {{ $ok ? 'badge-implementado' : 'badge-previsto' }}"
                                                    data-bs-toggle="modal" data-bs-target="#modal-resposta"
                                                    data-metodo="{{ $metodo }}"
                                                    data-url="{{ url('/api/v1' . $rota) }}"
                                                    data-rota="{{ $rota }}"
                                                    data-resposta="{{ $resposta }}"
                                                    data-implementado="{{ $ok ? '1' : '0' }}"
                                                    data-executavel="{{ $ok && in_array($rota, $rotasTesteAoVivo, true) ? '1' : '0' }}"
                                                    data-autenticacao="{{ in_array($rota, $rotasProtegidas, true) ? 'Bearer Token (Sanctum)' : 'Não exige Bearer Token' }}"
                                                    data-exemplo="{{ $exemplos[$rota] ?? '' }}"
                                                    data-exemplo-resposta="{{ isset($exemplosResposta[$rota]) ? json_encode($exemplosResposta[$rota], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '' }}"
                                                    title="Ver detalhes, exemplo de requisicao e resposta">
                                                    <i class="bi {{ $ok && in_array($rota, $rotasTesteAoVivo, true) ? 'bi-play-fill' : 'bi-eye' }}"></i>
                                                    {{ $ok ? 'Implementado' : 'Previsto' }}
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer">
                        <small>
                            {{ count($endpoints) }} endpoint(s),
                            {{ count(array_filter($endpoints, fn ($endpoint) => $endpoint[4])) }} implementado(s)
                        </small>
                    </div>
                </div>
            @endforeach

        </div>
    </main>

    <footer class="app-footer">
        <div class="container">
            <strong>
                Criado e desenvolvido por TIPI06 - &copy; 2026&nbsp;
                <a href="https://casadobarista.com.br" class="text-decoration-none">CASA DO BARISTA</a>.
            </strong>
            Todos os direitos reservados.
        </div>
    </footer>

    {{-- MODAL: RESPOSTA DINÂMICA DO ENDPOINT --}}
    <div class="modal fade" id="modal-resposta" tabindex="-1" aria-labelledby="modal-resposta-titulo"
        aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-resposta-titulo">Resposta</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-1"><strong>Resposta documentada</strong>
                        <span class="badge badge-previsto" id="resp-situacao"></span>
                    </p>
                    <pre class="exemplo mb-3"><code id="resp-doc"></code></pre>

                    <div id="resp-exemplo-resposta" hidden>
                        <p class="mb-2"><strong>Exemplo de resposta JSON (dados ficticios)</strong></p>
                        <pre class="exemplo mb-3"><code id="resp-json"></code></pre>
                    </div>

                    <p class="mb-2"><strong>Autenticação:</strong> <span id="resp-autenticacao"></span></p>
                    <p class="mb-3 text-muted" id="resp-orientacao">
                        Para testar esta rota, utilize o Postman com <code>Accept: application/json</code>.
                    </p>
                    <div id="resp-requisicao" hidden>
                        <p class="mb-2"><strong>Exemplo de Body (raw → JSON) para Postman</strong></p>
                        <pre class="exemplo mb-3"><code id="resp-exemplo"></code></pre>
                    </div>

                    <div id="resp-dinamica">
                        <p class="mb-2"><strong>Resposta em tempo real</strong>
                            <span class="badge text-bg-success" id="resp-status">-</span>
                            <code id="resp-url"></code>
                            <small class="ms-2" id="resp-tempo"></small>
                        </p>
                        <pre class="exemplo" id="resp-corpo">Carregando...</pre>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" id="resp-recarregar">
                        <i class="bi bi-arrow-clockwise"></i> Executar novamente
                    </button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" crossorigin="anonymous">
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js" crossorigin="anonymous">
    </script>
    <script>
        const modalResposta = document.getElementById('modal-resposta');
        const respTitulo = document.getElementById('modal-resposta-titulo');
        const respStatus = document.getElementById('resp-status');
        const respUrl = document.getElementById('resp-url');
        const respTempo = document.getElementById('resp-tempo');
        const respCorpo = document.getElementById('resp-corpo');
        let requisicao = {};

        // Chama o endpoint de verdade e mostra o retorno
        async function executar() {
            // Proteção extra: a página só executa consultas GET que não exigem autenticação.
            if (requisicao.metodo !== 'GET' || !['/status', '/produto'].includes(requisicao.rota)) return;
            respStatus.textContent = '...';
            respStatus.className = 'badge text-bg-warning';
            respTempo.textContent = '';
            respCorpo.textContent = 'Carregando...';

            const inicio = performance.now();

            try {
                const resposta = await fetch(requisicao.url, {
                    method: requisicao.metodo,
                    headers: { 'Accept': 'application/json' }
                });
                const texto = await resposta.text();

                let corpo = texto;
                try {
                    corpo = JSON.stringify(JSON.parse(texto), null, 4);
                } catch (e) {}

                respStatus.textContent = resposta.status + ' ' + resposta.statusText;
                respStatus.className = 'badge ' + (resposta.ok ? 'text-bg-success' : 'text-bg-danger');
                respCorpo.textContent = corpo;
            } catch (erro) {
                respStatus.textContent = 'Erro';
                respStatus.className = 'badge text-bg-danger';
                respCorpo.textContent = 'Não foi possível chamar o endpoint: ' + erro.message;
            }

            respTempo.textContent = Math.round(performance.now() - inicio) + ' ms';
        }

        modalResposta.addEventListener('show.bs.modal', function(event) {
            const botao = event.relatedTarget;

            const implementado = botao.getAttribute('data-implementado') === '1';
            const executavel = botao.getAttribute('data-executavel') === '1';
            const exemplo = botao.getAttribute('data-exemplo') || '';
            const respostaExemplo = botao.getAttribute('data-exemplo-resposta') || '';

            requisicao = {
                metodo: botao.getAttribute('data-metodo'),
                rota: botao.getAttribute('data-rota'),
                url: botao.getAttribute('data-url')
            };

            respTitulo.textContent = requisicao.metodo + ' /api/v1' + botao.getAttribute('data-rota');
            respUrl.textContent = requisicao.url;
            document.getElementById('resp-doc').textContent = botao.getAttribute('data-resposta');
            document.getElementById('resp-autenticacao').textContent = botao.getAttribute('data-autenticacao');
            document.getElementById('resp-exemplo-resposta').hidden = !respostaExemplo;
            if (respostaExemplo) {
                try {
                    document.getElementById('resp-json').textContent = JSON.stringify(JSON.parse(respostaExemplo), null, 4);
                } catch (e) {
                    document.getElementById('resp-json').textContent = respostaExemplo;
                }
            }
            document.getElementById('resp-requisicao').hidden = !exemplo || requisicao.metodo === 'GET';
            if (exemplo) {
                try {
                    document.getElementById('resp-exemplo').textContent = JSON.stringify(JSON.parse(exemplo), null, 4);
                } catch (e) {
                    document.getElementById('resp-exemplo').textContent = exemplo;
                }
            }
            document.getElementById('resp-orientacao').hidden = executavel;

            const situacao = document.getElementById('resp-situacao');
            situacao.textContent = implementado ? 'Implementado' : 'Previsto';
            situacao.className = 'badge ' + (implementado ? 'badge-implementado' : 'badge-previsto');

            // Evitar disparar POST/PATCH e rotas protegidas ao abrir um modal.
            document.getElementById('resp-dinamica').hidden = !executavel;
            document.getElementById('resp-recarregar').hidden = !executavel;

            if (executavel) {
                executar();
            }
        });

        document.getElementById('resp-recarregar').addEventListener('click', executar);
    </script>

</body>

</html>
