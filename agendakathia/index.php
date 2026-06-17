<?php
// index.php - Forçando Login Direto e Limpo
require_once 'config/database.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$erro = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Pega o que foi digitado tirando espaços extras
    $email = trim($_POST['email'] ?? '');
    $senha = trim($_POST['senha'] ?? '');

    if (!empty($email) && !empty($senha)) {
        try {
            // Busca o usuário exatamente pelo e-mail
            $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = :email");
            $stmt->execute([':email' => $email]);
            $usuario = $stmt->fetch();

            // --- TESTE DE MESA REAL ---
            // Se falhar de novo, essas linhas vão nos ajudar a descobrir o motivo
            if (!$usuario) {
                $erro = "Usuário não encontrado no banco com este e-mail.";
            } elseif ($senha !== $usuario['senha']) {
                $erro = "O e-mail existe, mas a senha digitada não bate com o banco. Digitada: '$senha' | No Banco: '{$usuario['senha']}'";
            } else {
                // Se tudo bater, faz o login!
                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['usuario_nome'] = $usuario['nome'];
                $_SESSION['usuario_nivel'] = $usuario['nivel'];

                if ($usuario['nivel'] === 'admin') {
                    header("Location: admin/dashboard.php");
                } else {
                    header("Location: aluno/historico.php");
                }
                exit();
            }
            
        } catch (PDOException $e) {
            $erro = "Erro de conexão com o Banco: " . $e->getMessage();
        }
    } else {
        $erro = "Por favor, digite o e-mail e a senha.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - agendakathia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/estilo.css" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center vh-100 bg-light">

<div class="container" style="max-width: 420px;">
    <div class="card p-4 shadow-sm bg-white">
        <div class="text-center mb-3">
            <h2 class="fw-bold m-0" style="color: #1a365d;">agenda<span class="text-warning">kathia</span></h2>
            <p class="text-muted small">Sistema de Gestão Salão-Escola</p>
        </div>

        <?php if (!empty($erro)): ?>
            <div class="alert alert-danger small py-2" role="alert">
                <strong>Atenção:</strong> <?= $erro; ?>
            </div>
        <?php endif; ?>

        <form action="index.php" method="POST">
            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">E-mail</label>
                <input type="email" name="email" class="form-control" placeholder="admin@email.com" required autocomplete="off">
            </div>
            <div class="mb-4">
                <label class="form-label small fw-bold text-secondary">Senha</label>
                <input type="password" name="senha" class="form-control" placeholder="Digite a senha" required>
            </div>
            <button type="submit" class="btn btn-primary w-100 fw-bold py-2" style="background-color: #1a365d; border: none;">Entrar no Sistema</button>
        </form>
    </div>
</div>

</body>
</html>