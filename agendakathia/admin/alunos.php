<?php
// admin/alunos.php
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

// 1. LÓGICA DE CADASTRO DO ALUNO (Quando o formulário for enviado)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'cadastrar') {
    $nome  = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = trim($_POST['senha'] ?? ''); // Texto limpo conforme seu index.php

    if (!empty($nome) && !empty($email) && !empty($senha)) {
        try {
            // Verifica se o e-mail já está cadastrado no sistema
            $check = $pdo->prepare("SELECT id FROM usuarios WHERE email = :email");
            $check->execute([':email' => $email]);
            
            if ($check->rowCount() > 0) {
                $mensagem = "❌ Este e-mail já está cadastrado para outro aluno.";
                $tipo_mensagem = "danger";
            } else {
                // Insere o novo aluno no banco de dados
                $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, senha, nivel) VALUES (:nome, :email, :senha, 'aluno')");
                $stmt->execute([
                    ':nome'  => $nome,
                    ':email' => $email,
                    ':senha' => $senha
                ]);
                $mensagem = "✅ Aluno cadastrado com sucesso!";
                $tipo_mensagem = "success";
            }
        } catch (PDOException $e) {
            $mensagem = "❌ Erro ao cadastrar aluno: " . $e->getMessage();
            $tipo_mensagem = "danger";
        }
    } else {
        $mensagem = "⚠️ Por favor, preencha todos os campos obrigatórios.";
        $tipo_mensagem = "warning";
    }
}

// 2. LÓGICA DE EXCLUSÃO DE ALUNO (Caso precise remover)
if (isset($_GET['excluir'])) {
    $id_excluir = (int)$_GET['excluir'];
    try {
        $del = $pdo->prepare("DELETE FROM usuarios WHERE id = :id AND nivel = 'aluno'");
        $del->execute([':id' => $id_excluir]);
        header("Location: alunos.php?sucesso=1");
        exit();
    } catch (PDOException $e) {
        $mensagem = "❌ Não é possível excluir este aluno pois ele possui agendamentos vinculados.";
        $tipo_mensagem = "danger";
    }
}

if (isset($_GET['sucesso']) && $_GET['sucesso'] == 1) {
    $mensagem = "✅ Aluno removido com sucesso!";
    $tipo_mensagem = "success";
}

// 3. BUSCAR TODOS OS ALUNOS MATRICULADOS PARA EXIBIR NA TABELA
$alunos = [];
try {
    $stmt = $pdo->query("SELECT id, nome, email, criado_em FROM usuarios WHERE nivel = 'aluno' ORDER BY nome ASC");
    $alunos = $stmt->fetchAll();
} catch (PDOException $e) {
    $mensagem = "Erro ao buscar alunos: " . $e->getMessage();
}

$titulo_pagina = "Gerenciar Alunos";
include '../includes/header.php';
include 'menu.php';
?>

<div class="container mt-4">
    <div class="mb-4">
        <h3 class="fw-bold" style="color: #1a365d;">Gerenciar Alunos</h3>
        <p class="text-muted small">Cadastre novos estudantes e controle os acessos ao sistema de agendamento prático.</p>
    </div>

    <?php if (!empty($mensagem)): ?>
        <div class="alert alert-<?= $tipo_mensagem; ?> alert-dismissible fade show" role="alert">
            <?= $mensagem; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card p-4 bg-white">
                <h5 class="fw-bold mb-3" style="color: #2c5282;">Novo Aluno</h5>
                <hr class="mt-0 mb-3" style="opacity: 0.1;">
                
                <form action="alunos.php" method="POST">
                    <input type="hidden" name="acao" value="cadastrar">
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Nome Completo</label>
                        <input type="text" name="nome" class="form-control" placeholder="Ex: Maria Souza" required autocomplete="off">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">E-mail Corporativo</label>
                        <input type="email" name="email" class="form-control" placeholder="aluno@email.com" required autocomplete="off">
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-secondary">Senha de Acesso</label>
                        <input type="password" name="senha" class="form-control" placeholder="Defina uma senha" required>
                    </div>
                    
                    <button type="submit" class="btn btn-dark-custom w-100 py-2">
                        <i class="bi bi-person-plus-fill me-2"></i>Cadastrar Aluno
                    </button>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card p-4 bg-white">
                <h5 class="fw-bold mb-3" style="color: #2c5282;">Alunos Cadastrados</h5>
                <hr class="mt-0 mb-3" style="opacity: 0.1;">

                <?php if (empty($alunos)): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-people text-light mb-2" style="font-size: 2.5rem; display: block;"></i>
                        Nenhum aluno cadastrado até o momento.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Nome</th>
                                    <th>E-mail</th>
                                    <th>Data de Cadastro</th>
                                    <th class="text-center">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($alunos as $aluno): ?>
                                    <tr>
                                        <td class="fw-semibold text-dark"><?= htmlspecialchars($aluno['nome']); ?></td>
                                        <td><?= htmlspecialchars($aluno['email']); ?></td>
                                        <td class="small text-muted"><?= date('d/m/Y H:i', strtotime($aluno['criado_em'])); ?></td>
                                        <td class="text-center">
                                            <a href="alunos.php?excluir=<?= $aluno['id']; ?>" 
                                               class="btn btn-sm btn-outline-danger" 
                                               onclick="return confirm('Tem certeza que deseja remover o acesso do aluno <?= htmlspecialchars($aluno['nome']); ?>?');">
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
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>