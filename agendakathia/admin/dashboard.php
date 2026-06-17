<?php
// admin/dashboard.php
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

// ==========================================================================
// 1. LÓGICA DE AÇÃO: APROVAR, RECUSAR OU EXCLUIR AGENDAMENTOS INDIVIDUAIS
// ==========================================================================
if (isset($_GET['acao']) && isset($_GET['id'])) {
    $id_agendamento = (int)$_GET['id'];
    $acao = $_GET['acao'];

    if ($acao === 'aprovar') {
        try {
            $stmt = $pdo->prepare("UPDATE agendamentos SET status = 'aprovado' WHERE id = :id");
            $stmt->execute([':id' => $id_agendamento]);
            $mensagem = "✅ Agendamento aprovado com sucesso!";
            $tipo_mensagem = "success";
        } catch (PDOException $e) {
            $mensagem = "Erro ao aprovar: " . $e->getMessage();
            $tipo_mensagem = "danger";
        }
    } elseif ($acao === 'recusar') {
        try {
            $stmt = $pdo->prepare("UPDATE agendamentos SET status = 'recusado' WHERE id = :id");
            $stmt->execute([':id' => $id_agendamento]);
            $mensagem = "❌ Agendamento recusado e devolvido ao aluno.";
            $tipo_mensagem = "warning";
        } catch (PDOException $e) {
            $mensagem = "Erro ao recusar: " . $e->getMessage();
            $tipo_mensagem = "danger";
        }
    } elseif ($acao === 'excluir_individual') {
        try {
            $stmt = $pdo->prepare("DELETE FROM agendamentos WHERE id = :id");
            $stmt->execute([':id' => $id_agendamento]);
            $mensagem = "🗑️ Agendamento excluído permanentemente do sistema.";
            $tipo_mensagem = "success";
        } catch (PDOException $e) {
            $mensagem = "Erro ao excluir agendamento: " . $e->getMessage();
            $tipo_mensagem = "danger";
        }
    }
}

// ==========================================================================
// 2. LÓGICA DE AÇÃO GLOBAL: RESETAR SISTEMA OU EXCLUIR TODOS OS AGENDAMENTOS
// ==========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao_global'])) {
    $acao_global = $_POST['acao_global'];

    if ($acao_global === 'limpar_agenda') {
        try {
            $pdo->exec("DELETE FROM agendamentos");
            $mensagem = "🗑️ Histórico limpo! Todos os agendamentos foram excluídos permanentemente.";
            $tipo_mensagem = "success";
        } catch (PDOException $e) {
            $mensagem = "Erro ao limpar agenda: " . $e->getMessage();
            $tipo_mensagem = "danger";
        }
    } elseif ($acao_global === 'reset_total') {
        try {
            $pdo->exec("DELETE FROM agendamentos");
            $pdo->exec("DELETE FROM usuarios WHERE nivel = 'aluno'");
            $mensagem = "🎓 Ciclo Encerrado! Todos os alunos e agendamentos foram removidos. O sistema está pronto para a nova turma!";
            $tipo_mensagem = "success";
        } catch (PDOException $e) {
            $mensagem = "Erro ao resetar o ciclo: " . $e->getMessage();
            $tipo_mensagem = "danger";
        }
    }
}

// ==========================================================================
// 3. BUSCAR DADOS DE EXIBIÇÃO (Horas, Pendentes, Próximos Atendimentos)
// ==========================================================================
$total_horas_semana = "00:00";
try {
    $sql_horas = "SELECT SEC_TO_TIME(SUM(TIME_TO_SEC(s.tempo_estimado))) as total 
                  FROM agendamentos a
                  JOIN servicos s ON a.servico_id = s.id
                  WHERE a.status = 'concluido' 
                  AND YEARWEEK(a.data_agendamento, 1) = YEARWEEK(CURDATE(), 1)";
    $res_horas = $pdo->query($sql_horas)->fetch();
    if (!empty($res_horas['total'])) {
        $total_horas_semana = date('H:i', strtotime($res_horas['total']));
    }
} catch (PDOException $e) {}

$pendentes = [];
try {
    // ATUALIZADO: Adicionado 'a.criado_em' no SELECT para capturar o registro
    $sql_pendentes = "SELECT a.*, u.nome as aluno_nome, s.nome_servico 
                      FROM agendamentos a
                      JOIN usuarios u ON a.aluno_id = u.id
                      JOIN servicos s ON a.servico_id = s.id
                      WHERE a.status = 'pendente'
                      ORDER BY a.data_agendamento ASC, a.horario_inicial ASC";
    $pendentes = $pdo->query($sql_pendentes)->fetchAll();
} catch (PDOException $e) {}

$agenda = [];
try {
    $sql_agenda = "SELECT a.*, u.nome as executante_nome, s.nome_servico 
                   FROM agendamentos a
                   JOIN usuarios u ON a.aluno_id = u.id
                   JOIN servicos s ON a.servico_id = s.id
                   WHERE a.status = 'aprovado' AND a.data_agendamento >= CURDATE()
                   ORDER BY a.data_agendamento ASC, a.horario_inicial ASC 
                   LIMIT 10";
    $agenda = $pdo->query($sql_agenda)->fetchAll();
} catch (PDOException $e) {}

$titulo_pagina = "Painel de Controle Administrativo";
include '../includes/header.php';
include 'menu.php';
?>

<div class="container mt-2">
    <?php if (isset($_GET['sucesso_agendamento'])): ?>
        <div class="alert alert-success alert-dismissible fade show mb-4 shadow-sm" role="alert">
            🚀 <strong>Sucesso!</strong> O agendamento foi registrado e aprovado automaticamente no sistema.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($mensagem)): ?>
        <div class="alert alert-<?= $tipo_mensagem; ?> alert-dismissible fade show mb-4 shadow-sm" role="alert">
            <?= $mensagem; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4 mb-4">
        <div class="col-md-8 d-flex align-items-center">
            <div>
                <h3 class="fw-bold m-0" style="color: #1a365d;">Olá, <?= htmlspecialchars($_SESSION['usuario_nome']); ?>!</h3>
                <p class="text-muted small m-0">Bem-vinda ao centro de gestão prática do seu salão-escola.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-3 bg-white border-start border-success border-4 shadow-sm text-end">
                <span class="text-muted small fw-bold text-uppercase d-block mb-1">Horas Concluídas (Esta Semana)</span>
                <span class="display-6 fw-bold text-success m-0"><?= $total_horas_semana; ?>h</span>
            </div>
        </div>
    </div>

    <div class="card p-4 bg-white mb-4 shadow-sm">
        <h5 class="fw-bold mb-3 text-dark d-flex align-items-center">
            <i class="bi bi-clock-history text-warning me-2"></i> Solicitações Aguardando Aprovação
            <?php if (count($pendentes) > 0): ?>
                <span class="badge bg-danger ms-2" style="font-size: 0.75rem;"><?= count($pendentes); ?></span>
            <?php endif; ?>
        </h5>
        <hr class="mt-0 mb-3" style="opacity: 0.1;">

        <?php if (empty($pendentes)): ?>
            <div class="text-center py-4 text-muted small">
                <i class="bi bi-check2-circle text-success mb-2" style="font-size: 2.5rem; display: block;"></i>
                Não há nenhuma solicitação pendente. Tudo em dia!
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Aluno</th>
                            <th>Data / Horário do Atendimento</th>
                            <th>Cliente Modelo</th>
                            <th>Serviço</th>
                            <th>Solicitado Em</th> <th class="text-center">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pendentes as $p): ?>
                            <tr>
                                <td class="fw-bold text-dark"><?= htmlspecialchars($p['aluno_nome']); ?></td>
                                <td><?= date('d/m/Y', strtotime($p['data_agendamento'])); ?> <small class="text-muted">(<?= $p['dia_semana']; ?>)</small> <br>
                                <small class="fw-bold text-dark"><?= date('H:i', strtotime($p['horario_inicial'])); ?>h até <?= date('H:i', strtotime($p['previsao_termino'])); ?>h</small></td>
                                <td><?= htmlspecialchars($p['cliente_nome']); ?></td>
                                <td><span class="badge bg-secondary text-white"><?= htmlspecialchars($p['nome_servico']); ?></span></td>
                                <td>
                                    <small class="text-muted d-block">
                                        <i class="bi bi-calendar2-check text-primary me-1"></i>
                                        <?= date('d/m/Y \à\s H:i', strtotime($p['criado_em'])); ?>
                                    </small>
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex gap-1">
                                        <a href="dashboard.php?acao=aprovar&id=<?= $p['id']; ?>" class="btn btn-sm btn-success px-2 py-1"><i class="bi bi-check-lg"></i></a>
                                        <a href="dashboard.php?acao=recusar&id=<?= $p['id']; ?>" class="btn btn-sm btn-warning px-2 py-1" onclick="return confirm('Recusar esta solicitação?');"><i class="bi bi-x-lg"></i></a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card p-4 bg-white shadow-sm mb-4">
        <h5 class="fw-bold mb-3 text-dark d-flex align-items-center">
            <i class="bi bi-calendar-check text-primary me-2"></i> Próximos Atendimentos Confirmados
        </h5>
        <hr class="mt-0 mb-3" style="opacity: 0.1;">

        <?php if (empty($agenda)): ?>
            <div class="text-center py-4 text-muted small">Nenhum atendimento confirmado agendado.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Data / Horário</th>
                            <th>Responsável</th>
                            <th>Cliente Modelo</th>
                            <th>Serviço</th>
                            <th class="text-center">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($agenda as $ag): 
                            $is_admin = ($ag['executante_nome'] === $_SESSION['usuario_nome']);
                        ?>
                            <tr>
                                <td>
                                    <span class="fw-bold d-block text-dark"><?= date('d/m/Y', strtotime($ag['data_agendamento'])); ?></span>
                                    <small class="text-muted"><?= date('H:i', strtotime($ag['horario_inicial'])); ?>h - <?= date('H:i', strtotime($ag['previsao_termino'])); ?>h</small>
                                </td>
                                <td>
                                    <?php if ($is_admin): ?>
                                        <span class="badge bg-primary text-white"><i class="bi bi-star-fill me-1"></i> Professora Káthia</span>
                                    <?php else: ?>
                                        <span class="text-secondary fw-semibold"><?= htmlspecialchars($ag['executante_nome']); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($ag['cliente_nome']); ?></td>
                                <td><span class="text-dark fw-medium"><?= htmlspecialchars($ag['nome_servico']); ?></span></td>
                                <td class="text-center">
                                    <a href="dashboard.php?acao=excluir_individual&id=<?= $ag['id']; ?>" 
                                       class="btn btn-sm btn-outline-danger px-2 py-1" 
                                       title="Excluir Agendamento" 
                                       onclick="return confirm('Deseja realmente remover permanentemente este agendamento confirmado da cliente <?= htmlspecialchars($ag['cliente_nome']); ?>?');">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card p-4 bg-white border-start border-danger border-4 shadow-sm mb-5">
        <h5 class="fw-bold text-danger d-flex align-items-center mb-1">
            <i class="bi bi-sliders me-2"></i> Ferramentas Administrativas e Fim de Ciclo
        </h5>
        <p class="text-muted small mb-3">Ações globais para controle das turmas e manutenção preventiva do banco de dados do salão-escola.</p>
        <hr class="mt-0 mb-4" style="opacity: 0.1;">

        <div class="row g-3">
            <div class="col-md-6">
                <div class="p-3 border rounded bg-light">
                    <h6 class="fw-bold text-dark mb-1">Limpar Histórico da Agenda</h6>
                    <p class="text-muted small mb-3" style="font-size: 0.8rem;">Apaga todos os registros de agendamentos salvos. Ideal para limpar a planilha mantendo as contas de acesso dos alunos intactas.</p>
                    
                    <form action="dashboard.php" method="POST" onsubmit="return confirm('⚠️ ATENÇÃO CRÍTICA:\n\nVocê está prestes a EXCLUIR TODOS OS AGENDAMENTOS do sistema!\nEsta ação apagará todo o histórico e NÃO pode ser desfeita.\n\nDeseja continuar?');">
                        <input type="hidden" name="acao_global" value="limpar_agenda">
                        <button type="submit" class="btn btn-sm btn-outline-danger fw-bold w-100 py-2">
                            <i class="bi bi-calendar-x-fill me-2"></i>Excluir Todos os Agendamentos
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-md-6">
                <div class="p-3 border rounded bg-light">
                    <h6 class="fw-bold text-dark mb-1">Resetar Ano Letivo / Formatura</h6>
                    <p class="text-muted small mb-3" style="font-size: 0.8rem;">Apaga de uma vez todos os agendamentos e remove as contas de todos os alunos formados. Preserva os serviços já cadastrados no salão.</p>
                    
                    <form action="dashboard.php" method="POST" onsubmit="return confirm('🚨 ALERTA MÁXIMO DE APAGÃO:\n\nEsta ação vai remover TODOS OS ALUNOS matriculados e zerar toda a agenda do sistema de uma vez só.\nUse apenas na formatura da turma!\n\nConfirma o reset total para o próximo semestre?');">
                        <input type="hidden" name="acao_global" value="reset_total">
                        <button type="submit" class="btn btn-sm btn-danger fw-bold w-100 py-2" style="background-color: #dc3545;">
                            <i class="bi bi-mortarboard-fill me-2"></i>Zerar Dados da Turma (Reset Total)
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>