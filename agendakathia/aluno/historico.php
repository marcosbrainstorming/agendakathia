<?php
// aluno/historico.php
require_once '../config/database.php';
require_once '../includes/verificar_sessao.php';
verificarNivelAcesso('aluno');

$aluno_id = $_SESSION['usuario_id'];

// 1. Calcular somatório de horas práticas aprovadas/concluídas do aluno na semana atual
try {
    $sqlHoras = "SELECT SEC_TO_TIME(SUM(TIME_TO_SEC(s.tempo_estimado))) AS total_semana
                 FROM agendamentos a
                 JOIN servicos s ON a.servico_id = s.id
                 WHERE a.aluno_id = :aluno_id 
                   AND a.status IN ('aprovado', 'concluido')
                   AND a.data_agendamento >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
    
    $stmtHoras = $pdo->prepare($sqlHoras);
    $stmtHoras->execute([':aluno_id' => $aluno_id]);
    $resultadoHoras = $stmtHoras->fetch();
    $total_horas_semana = $resultadoHoras['total_semana'] ? date('H:i', strtotime($resultadoHoras['total_semana'])) : '00:00';
} catch (PDOException $e) {
    $total_horas_semana = '00:00';
}

// 2. Buscar histórico completo de agendamentos deste aluno específico
try {
    $sqlAgenda = "SELECT a.*, s.nome_servico, s.tempo_estimado 
                  FROM agendamentos a
                  JOIN servicos s ON a.servico_id = s.id
                  WHERE a.aluno_id = :aluno_id
                  ORDER BY a.data_agendamento DESC, a.horario_inicial DESC";
    $stmtAgenda = $pdo->prepare($sqlAgenda);
    $stmtAgenda->execute([':aluno_id' => $aluno_id]);
    $meus_agendamentos = $stmtAgenda->fetchAll();
} catch (PDOException $e) {
    die("Erro ao carregar histórico: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Meu Painel - agendakathia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold text-warning" href="historico.php">agenda<span class="text-white">kathia</span></a>
        <div class="navbar-nav ms-auto d-flex flex-row align-items-center">
            <span class="navbar-text text-light me-3 d-none d-sm-inline">Aluno: <strong><?= htmlspecialchars($_SESSION['usuario_nome']); ?></strong></span>
            <a class="btn btn-warning btn-sm fw-bold me-2" href="solicitar.php">+ Novo Agendamento</a>
            <a class="btn btn-outline-danger btn-sm" href="../logout.php">Sair</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-white p-3 text-center">
                <h6 class="text-secondary fw-bold text-uppercase small m-0">Horas Práticas na Semana</h6>
                <h2 class="display-5 fw-bold text-success my-1"><?= $total_horas_semana; ?>h</h2>
                <p class="text-muted small m-0">Soma de atendimentos validados nos últimos 7 dias</p>
            </div>
        </div>
    </div>

    <?php if (isset($_GET['msg']) && $_GET['msg'] == 'sucesso'): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            Solicitação enviada com sucesso! Aguarde a aprovação da professora.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm border-0 bg-white">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold m-0 text-dark">Meus Agendamentos Realizados</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle m-0">
                    <thead class="table-light">
                        <tr>
                            <th>Data</th>
                            <th>Dia</th>
                            <th>Cliente Modelo</th>
                            <th>Serviço</th>
                            <th>Duração</th>
                            <th>Início</th>
                            <th>Previsão Término</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($meus_agendamentos)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">Você ainda não realizou nenhuma solicitação.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($meus_agendamentos as $agenda): ?>
                                <tr>
                                    <td><strong><?= date('d/m/Y', strtotime($agenda['data_agendamento'])); ?></strong></td>
                                    <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($agenda['dia_semana']); ?></span></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($agenda['cliente_nome']); ?></td>
                                    <td><?= htmlspecialchars($agenda['nome_servico']); ?></td>
                                    <td><?= date('H:i', strtotime($agenda['tempo_estimado'])); ?>h</td>
                                    <td><?= date('H:i', strtotime($agenda['horario_inicial'])); ?></td>
                                    <td class="text-primary fw-bold"><?= date('H:i', strtotime($agenda['previsao_termino'])); ?></td>
                                    <td>
                                        <?php if ($agenda['status'] == 'pendente'): ?>
                                            <span class="badge bg-warning text-dark">Aguardando Professora</span>
                                        <?php elseif ($agenda['status'] == 'aprovado'): ?>
                                            <span class="badge bg-success">Aprovado</span>
                                        <?php elseif ($agenda['status'] == 'recusado'): ?>
                                            <span class="badge bg-danger">Recusado</span>
                                        <?php else: ?>
                                            <span class="badge bg-info text-dark">Atendimento Concluído</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>