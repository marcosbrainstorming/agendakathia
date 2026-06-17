<?php
// admin/servicos.php
require_once '../config/database.php';
require_once '../includes/verificar_sessao.php';
verificarNivelAcesso('admin');

// Processar Cadastro de Novo Serviço
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cadastrar_servico'])) {
    $nome_servico = filter_input(INPUT_POST, 'nome_servico', FILTER_SANITIZE_SPECIAL_CHARS);
    $tempo = $_POST['tempo_estimado'] ?? ''; // formato hh:mm

    if (!empty($nome_servico) && !empty($tempo)) {
        // Formata o tempo hh:mm para o padrão do mysql hh:mm:ss
        $tempo_completo = $tempo . ":00";
        try {
            $stmt = $pdo->prepare("INSERT INTO servicos (nome_servico, tempo_estimado) VALUES (:nome, :tempo)");
            $stmt->execute([':nome' => $nome_servico, ':tempo' => $tempo_completo]);
            header("Location: servicos.php?msg=sucesso_cadastro");
            exit();
        } catch (PDOException $e) {
            header("Location: servicos.php?msg=erro");
            exit();
        }
    }
}

// Processar Exclusão de Serviço
if (isset($_GET['excluir'])) {
    $id_excluir = (int)$_GET['excluir'];
    try {
        $stmt = $pdo->prepare("DELETE FROM servicos WHERE id = :id");
        $stmt->execute([':id' => $id_excluir]);
        header("Location: servicos.php?msg=sucesso_exclusao");
    } catch (PDOException $e) {
        header("Location: servicos.php?msg=erro_vinculo");
    }
    exit();
}

// Listar serviços cadastrados
$servicos = $pdo->query("SELECT * FROM servicos ORDER BY nome_servico ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Gerenciar Serviços - agendakathia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<?php include 'menu.php'; ?>

<div class="container">
    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm border-0 p-3 bg-white">
                <h4 class="fw-bold mb-3 text-dark">Cadastrar Serviço</h4>
                <form action="servicos.php" method="POST">
                    <input type="hidden" name="cadastrar_servico" value="1">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Nome do Serviço</label>
                        <input type="text" name="nome_servico" class="form-control" required placeholder="Ex: Hidratação e escova">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Tempo Estimado Duração</label>
                        <input type="time" name="tempo_estimado" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary bg-dark border-dark w-100 fw-bold">Salvar Serviço</button>
                </form>
            </div>
        </div>

        <div class="col-md-8">
            <?php if (isset($_GET['msg'])): ?>
                <div class="alert alert-info alert-dismissible fade show small" role="alert">
                    <?php
                    if ($_GET['msg'] == 'sucesso_cadastro') echo 'Serviço adicionado ao catálogo.';
                    elseif ($_GET['msg'] == 'sucesso_exclusao') echo 'Serviço deletado.';
                    elseif ($_GET['msg'] == 'erro_vinculo') echo 'Não é possível excluir: existem agendamentos usando este serviço.';
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="card shadow-sm border-0 bg-white">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="fw-bold m-0 text-dark">Catálogo do Salão</h5>
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover align-middle m-0">
                        <thead class="table-light">
                            <tr>
                                <th>Nome do Procedimento</th>
                                <th>Tempo Médio Consumido</th>
                                <th class="text-center">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($servicos)): ?>
                                <tr>
                                    <td colspan="3" class="text-center py-3 text-muted">Nenhum serviço mapeado ainda.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($servicos as $servico): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= htmlspecialchars($servico['nome_servico']); ?></td>
                                        <td><span class="badge bg-primary px-2 py-1"><?= date('H:i', strtotime($servico['tempo_estimado'])); ?> horas</span></td>
                                        <td class="text-center">
                                            <a href="servicos.php?excluir=<?= $servico['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Remover este serviço?')">Excluir</a>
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
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>