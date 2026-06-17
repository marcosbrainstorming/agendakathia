<?php
// aluno/solicitar.php
require_once '../config/database.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Segurança: Garante que apenas alunos acessem esta página
if (!isset($_SESSION['usuario_nivel']) || $_SESSION['usuario_nivel'] !== 'aluno') {
    header("Location: ../index.php");
    exit();
}

$mensagem = "";
$tipo_mensagem = "";

// 1. BUSCAR OS SERVIÇOS ATIVOS NO BANCO PARA O SELECT
$servicos = [];
try {
    $stmt = $pdo->query("SELECT id, nome_servico, tempo_estimado FROM servicos ORDER BY nome_servico ASC");
    $servicos = $stmt->fetchAll();
} catch (PDOException $e) {
    $mensagem = "Erro ao carregar serviços: " . $e->getMessage();
    $tipo_mensagem = "danger";
}

// 2. PROCESSAR O ENVIO DO FORMULÁRIO
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data_atendimento = $_POST['data_atendimento'] ?? '';
    $horario_inicial  = $_POST['horario_inicial'] ?? '';
    $cliente_nome     = trim($_POST['cliente_nome'] ?? '');
    $cliente_fone     = trim($_POST['cliente_fone'] ?? '');
    $servico_id       = $_POST['servico_id'] ?? '';
    $previsao_termino = $_POST['previsao_termino'] ?? '';
    $aluno_id         = $_SESSION['usuario_id']; // Pega o ID do aluno logado

    if (!empty($data_atendimento) && !empty($horario_inicial) && !empty($cliente_nome) && !empty($servico_id) && !empty($previsao_termino)) {
        try {
            // Descobre o dia da semana em português baseado na data escolhida
            $dias_semana = [
                'Sunday' => 'Domingo', 'Monday' => 'Segunda', 'Tuesday' => 'Terça',
                'Wednesday' => 'Quarta', 'Thursday' => 'Quinta', 'Friday' => 'Sexta', 'Saturday' => 'Sábado'
            ];
            $dia_ingles = date('l', strtotime($data_atendimento));
            $dia_semana_pt = $dias_semana[$dia_ingles] ?? 'Segunda';

            // ATUALIZADO: Insere a solicitação incluindo a data/hora exata do registro com NOW()
            $stmt = $pdo->prepare("INSERT INTO agendamentos 
                (data_agendamento, dia_semana, cliente_nome, cliente_fone, servico_id, aluno_id, horario_inicial, previsao_termino, status, criado_em) 
                VALUES (:data, :dia, :cliente, :fone, :servico, :aluno, :inicio, :termino, 'pendente', NOW())");
            
            $stmt->execute([
                ':data'     => $data_atendimento,
                ':dia'      => $dia_semana_pt,
                ':cliente'  => $cliente_nome,
                ':fone'     => $cliente_fone,
                ':servico'  => $servico_id,
                ':aluno'    => $aluno_id,
                ':inicio'   => $horario_inicial,
                ':termino'  => $previsao_termino
            ]);

            header("Location: historico.php?sucesso=1");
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

$titulo_pagina = "Solicitar Agendamento";
include '../includes/header.php';
?>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <span class="navbar-brand fw-bold text-warning">agenda<span class="text-white">kathia</span></span>
        <div class="ms-auto d-flex align-items-center">
            <span class="text-light small me-3">Aluno: <strong><?= htmlspecialchars($_SESSION['usuario_nome']); ?></strong></span>
            <a href="historico.php" class="btn btn-sm btn-outline-light me-2">Ver Meu Histórico</a>
            <a href="../logout.php" class="btn btn-sm btn-danger">Sair</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            
            <?php if (!empty($mensagem)): ?>
                <div class="alert alert-<?= $tipo_mensagem; ?>" role="alert"><?= $mensagem; ?></div>
            <?php endif; ?>

            <div class="card p-4 bg-white shadow-sm">
                <div class="mb-4">
                    <h4 class="fw-bold" style="color: #1a365d;">Solicitar Novo Agendamento</h4>
                    <p class="text-muted small">Preencha os dados do cliente modelo. O pedido será enviado para a aprovação da professora.</p>
                </div>

                <form action="solicitar.php" method="POST">
                    <div class="row g-3">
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
                            <label class="form-label small fw-bold text-secondary">Telefone da Cliente (Opcional)</label>
                            <input type="text" name="cliente_fone" class="form-control" placeholder="(31) 99999-9999" autocomplete="off">
                        </div>

                        <div class="col-sm-6">
                            <label class="form-label small fw-bold text-secondary">Serviço / Procedimento *</label>
                            <select name="servico_id" id="servico_id" class="form-select" required>
                                <option value="">-- Selecione o Procedimento --</option>
                                <?php foreach ($servicos as $servico): 
                                    // Limpa o formato TIME do banco (de 01:30:00 para 01:30) para o JS ler correto
                                    $tempo_limpo = date('H:i', strtotime($servico['tempo_estimado']));
                                ?>
                                    <option value="<?= $servico['id']; ?>" data-tempo="<?= $tempo_limpo; ?>">
                                        <?= htmlspecialchars($servico['nome_servico']) . " (Duração: " . $tempo_limpo . "h)"; ?>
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
                        <button type="submit" class="btn btn-primary-custom px-4 py-2">
                            <i class="bi bi-calendar-check me-2"></i>Enviar Solicitação
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/calculos.js"></script>

<?php include '../includes/footer.php'; ?>