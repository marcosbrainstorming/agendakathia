<?php
// admin/relatorios.php
require_once '../config/database.php';
require_once '../includes/verificar_sessao.php';
verificarNivelAcesso('admin');

// Consultas matemáticas para somar tempo de serviço por aluno usando funções nativas SQL SEC_TO_TIME e SUM
try {
    // 1. Relatório Semanal (Últimos 7 dias)
    $querySemanal = "SELECT u.nome, SEC_TO_TIME(SUM(TIME_TO_SEC(s.tempo_estimado))) AS total_horas
                     FROM agendamentos a
                     JOIN usuarios u ON a.aluno_id = u.id
                     JOIN servicos s ON a.servico_id = s.id
                     WHERE a.status IN ('aprovado', 'concluido') 
                       AND a.data_agendamento >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                     GROUP BY u.id ORDER BY total_horas DESC";
    $relatorioSemanal = $pdo->query($querySemanal)->fetchAll();

    // 2. Relatório Mensal (Últimos 30 dias)
    $queryMensal = "SELECT u.nome, SEC_TO_TIME(SUM(TIME_TO_SEC(s.tempo_estimado))) AS total_horas, COUNT(a.id) as total_atendimentos
                    FROM agendamentos a
                    JOIN usuarios u ON a.aluno_id = u.id
                    JOIN servicos s ON a.servico_id = s.id
                    WHERE a.status IN ('aprovado', 'concluido') 
                      AND a.data_agendamento >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                    GROUP BY u.id ORDER BY total_horas DESC";
    $relatorioMensal = $pdo->query($queryMensal)->fetchAll();
} catch (PDOException $e) {
    die("Erro ao consolidar relatórios: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Relatórios de Produtividade - agendakathia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<?php include 'menu.php'; ?>

<div class="container">
    <div class="mb-4">
        <h2 class="fw-bold text-dark m-0">Relatórios de Controle Horário</h2>
        <p class="text-muted">Acompanhe a volumetria de horas práticas de atendimento acumuladas pelos alunos</p>
    </div>

    <div class="row">
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm border-0 bg-white">
                <div class="card-header bg-dark text-white py-3">
                    <h5 class="m-0 fw-bold">Desempenho Semanal (Últimos 7 dias)</h5>
                </div>
                <div class="card-body p-0">
                    <table class="table table-striped align-middle m-0">
                        <thead class="table-light">
                            <tr>
                                <th>Aluno</th>
                                <th class="text-end">Total de Horas Práticas</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($relatorioSemanal)): ?>
                                <tr>
                                    <td colspan="2" class="text-center py-3 text-muted">Nenhum atendimento finalizado nesta semana.</td>
                                endforeach; ?>
                            <?php else: ?>
                                <?php foreach ($relatorioSemanal as $dado): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= htmlspecialchars($dado['nome']); ?></td>
                                        <td class="text-end text-success fw-bold"><?= date('H:i', strtotime($dado['total_horas'])); ?>h</td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-6 mb-4">
            <div class="card shadow-sm border-0 bg-white">
                <div class="card-header bg-secondary text-white py-3">
                    <h5 class="m-0 fw-bold">Consolidado Mensal (Últimos 30 dias)</h5>
                </div>
                <div class="card-body p-0">
                    <table class="table table-striped align-middle m-0">
                        <thead class="table-light">
                            <tr>
                                <th>Aluno</th>
                                <th class="text-center">Atendimentos</th>
                                <th class="text-end">Total de Horas</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($relatorioMensal)): ?>
                                <tr>
                                    <td colspan="3" class="text-center py-3 text-muted">Nenhum dado computado no último mês.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($relatorioMensal as $dadoM): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= htmlspecialchars($dadoM['nome']); ?></td>
                                        <td class="text-center"><span class="badge bg-light text-dark border"><?= $dadoM['total_atendimentos']; ?> modelos</span></td>
                                        <td class="text-end text-primary fw-bold"><?= date('H:i', strtotime($dadoM['total_horas'])); ?>h</td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>