<?php
// admin/solicitar.php
require_once '../config/database.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Segurança: Garante que apenas administradores acessem esta página
if (!isset($_SESSION['usuario_nivel']) || $_SESSION['usuario_nivel'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$mensagem = "";
$tipo_mensagem = "";

// 1. BUSCAR TODOS OS ALUNOS ATIVOS PARA O SELECT DE VINCULAÇÃO
$alunos = [];
try {
    $stmt_alunos = $pdo->query("SELECT id, nome FROM usuarios WHERE nivel = 'aluno' ORDER BY nome ASC");
    $alunos = $stmt_alunos->fetchAll();
} catch (PDOException $e) {
    $mensagem = "Erro ao carregar alunos: " . $e->getMessage();
    $tipo_mensagem = "danger";
}

// 2. BUSCAR OS SERVIÇOS ATIVOS NO BANCO
$servicos = [];
try {
    $stmt_servicos = $pdo->query("SELECT id, nome_servico, tempo_estimado FROM servicos ORDER BY nome_servico ASC");
    $servicos = $stmt_servicos->fetchAll();
} catch (PDOException $e) {
    $mensagem = "Erro ao carregar serviços: " . $e->getMessage();
    $tipo_mensagem = "danger";
}

// 3. PROCESSAR O ENVIO DO FORMULÁRIO PELO ADMIN
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data_atendimento = $_POST['data_atendimento'] ?? '';
    $horario_inicial  = $_POST['horario_inicial'] ?? '';
    $cliente_nome     = trim($_POST['cliente_nome'] ?? '');
    $cliente_fone     = trim($_POST['cliente_fone'] ?? '');
    $servico_id       = $_POST['servico_id'] ?? '';
    $previsao_termino = $_POST['previsao_termino'] ?? '';
    
    // Captura o responsável escolhido no formulário (pode ser o ID da professora ou de um aluno)
    $responsavel_id   = $_POST['responsavel_id'] ?? ''; 

    if (!empty($data_atendimento) && !empty($horario_inicial) && !empty($cliente_nome) && !empty($servico_id) && !empty($previsao_termino) && !empty($responsavel_id)) {
        try {
            // Descobre o dia da semana em português baseado na data escolhida
            $dias_semana = [
                'Sunday' => 'Domingo', 'Monday' => 'Segunda', 'Tuesday' => 'Terça',
                'Wednesday' => 'Quarta', 'Thursday' => 'Quinta', 'Friday' => 'Sexta', 'Saturday' => 'Sábado'
            ];
            $dia_ingles = date('l', strtotime($data_atendimento));
            $dia_semana_pt = $dias_semana[$dia_ingles] ?? 'Segunda';

            // ATUALIZADO: Como o Admin está criando, já nasce 'aprovado' e grava a data/hora do registro com NOW()
            $stmt = $pdo->prepare("INSERT INTO agendamentos 
                (data_agendamento, dia_semana, cliente_nome, cliente_fone, servico_id, aluno_id, horario_inicial, previsao_termino, status, criado_em) 
                VALUES (:data, :dia, :cliente, :fone, :servico, :aluno, :inicio, :termino, 'aprovado', NOW())");
            
            $stmt->execute([
                ':data'     => $data_atendimento,
                ':dia'      => $dia_semana_pt,
                ':cliente'  => $cliente_nome,
                ':fone'     => $cliente_fone,
                ':servico'  => $servico_id,
                ':aluno'    => $responsavel_id, // Grava o ID selecionado (professora ou aluno)
                ':inicio'   => $horario_inicial,
                ':termino'  => $previsao_termino
            ]);

            // Redireciona de volta para o painel com mensagem de sucesso
            header("Location: dashboard.php?sucesso_agendamento=1");
            exit();

        } catch (PDOException $e) {
            $mensagem = "❌ Erro ao salvar agendamento: " . $e->getMessage();
            $tipo_mensagem = "danger";
        }
    } else {
        $mensagem = "⚠️ Por favor, preencha todos os campos obrigatórios.";
        $tipo_mensagem = "warning";
    }
}

$titulo_pagina = "Novo Agendamento Administrativo";
include '../includes/header.php';
include 'menu.php';
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            
            <?php if (!empty($mensagem)): ?>
                <div class="alert alert-<?= $tipo_mensagem; ?> alert-dismissible fade show" role="alert">
                    <?= $mensagem; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="card p-4 bg-white shadow-sm mb-5">
                <div class="mb-4">
                    <h4 class="fw-bold" style="color: #1a365d;">Lançar Novo Agendamento</h4>
                    <p class="text-muted small">Insira os atendimentos direto pelo painel de controle. Agendamentos criados aqui serão aprovados automaticamente.</p>
                </div>

                <form action="solicitar.php" method="POST">
                    <div class="row g-3">
                        
                        <div class="col-12">
                            <label class="form-label small fw-bold text-secondary">Responsável pelo Atendimento *</label>
                            <select name="responsavel_id" id="responsavel_id" class="form-select text-dark fw-semibold" style="border-left: 4px solid #b7791f;" required>
                                <option value="<?= $_SESSION['usuario_id']; ?>" class="fw-bold text-primary">
                                    ⭐ Atendimento Direto pela Professora (<?= htmlspecialchars($_SESSION['usuario_nome']); ?>)
                                </option>
                                
                                <?php if (!empty($alunos)): ?>
                                    <optgroup label="Delegar/Vincular a um Aluno:">
                                        <?php foreach ($alunos as $aluno): ?>
                                            <option value="<?= $aluno['id']; ?>">
                                                Aluno: <?= htmlspecialchars($aluno['nome']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div class="col-sm-6">
                            <label class="form-label small fw-bold text-secondary">Data do Atendimento *</label>
                            <input type="date" name="data_atendimento" id="data_atendimento" class="form-control" required min="<?= date('Y-m-d'); ?>">
                        </div>

                        <div class="col-sm-6">
                            <label class="form-label small fw-bold text-secondary">Horário Inicial *</label>
                            <input type="time" name="horario_inicial" id="horario_inicial" class="form-control" required>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-bold text-secondary">Nome da Cliente Modelo *</label>
                            <input type="text" name="cliente_nome" class="form-control" placeholder="Nome completo da cliente" required autocomplete="off">
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-bold text-secondary">Telefone da Cliente</label>
                            <input type="text" name="cliente_fone" class="form-control" placeholder="(31) 99999-9999" autocomplete="off">
                        </div>

                        <div class="col-sm-6">
                            <label class="form-label small fw-bold text-secondary">Serviço / Procedimento *</label>
                            <select name="servico_id" id="servico_id" class="form-select" required>
                                <option value="">-- Selecione o Procedimento --</option>
                                <?php foreach ($servicos as $servico): 
                                    $tempo_limpo = date('H:i', strtotime($servico['tempo_estimado']));
                                ?>
                                    <option value="<?= $servico['id']; ?>" data-tempo="<?= $tempo_limpo; ?>">
                                        <?= htmlspecialchars($servico['nome_servico']) . " (" . $tempo_limpo . "h)"; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-sm-6">
                            <label class="form-label small fw-bold text-secondary">Previsão de Término</label>
                            <input type="text" name="previsao_termino" id="previsao_termino" class="form-control fw-bold bg-light" style="color: #b7791f;" readonly placeholder="Preenchimento automático">
                        </div>
                    </div>

                    <hr class="my-4" style="opacity: 0.1;">

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-dark w-100 w-sm-auto px-4 py-2 fw-bold" style="background-color: #1a365d; border: none;">
                            <i class="bi bi-calendar-check-fill me-2"></i>Confirmar e Salvar Agendamento
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/calculos.js"></script>

<?php include '../includes/footer.php'; ?>