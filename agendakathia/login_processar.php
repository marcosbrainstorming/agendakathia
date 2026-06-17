<?php
session_start();
require_once 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $senha = $_POST['senha'] ?? '';

    if (empty($email) || empty($senha)) {
        header("Location: index.php?erro=dados_invalidos");
        exit();
    }

    try {
        // Busca o usuário pelo e-mail informado
        $stmt = $pdo->prepare("SELECT id, nome, email, senha, nivel FROM usuarios WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        $usuario = $stmt->fetch();

        // Se encontrou o usuário e a senha criptografada bate com a digitada
        if ($usuario && password_verify($senha, $usuario['senha'])) {
            // Cria as variáveis de sessão para manter o usuário logado
            $_SESSION['usuario_id']    = $usuario['id'];
            $_SESSION['usuario_nome']  = $usuario['nome'];
            $_SESSION['usuario_email'] = $usuario['email'];
            $_SESSION['usuario_nivel'] = $usuario['nivel'];

            // Redireciona o usuário dependendo do seu nível de acesso
            if ($usuario['nivel'] === 'admin') {
                header("Location: admin/dashboard.php");
            } else {
                header("Location: aluno/historico.php");
            }
            exit();
        } else {
            // Falha na autenticação (usuário ou senha errados)
            header("Location: index.php?erro=dados_invalidos");
            exit();
        }

    } catch (PDOException $e) {
        // Trate erros de banco em produção salvando em logs, evite expor o erro bruto
        header("Location: index.php?erro=banco");
        exit();
    }
} else {
    // Se tentarem acessar esse script diretamente por GET, joga pro login
    header("Location: index.php");
    exit();
}
?>