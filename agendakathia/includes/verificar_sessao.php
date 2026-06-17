<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Se não existir a sessão do usuário, chuta de volta para o login
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../index.php?erro=autenticacao");
    exit();
}

// Função auxiliar para validar se o usuário tem o nível de acesso correto
function verificarNivelAcesso($nivelRequerido) {
    if ($_SESSION['usuario_nivel'] !== $nivelRequerido) {
        // Se for um aluno tentando entrar no admin, ou vice-versa, redireciona para a área certa
        if ($_SESSION['usuario_nivel'] === 'admin') {
            header("Location: ../admin/dashboard.php?erro=negado");
        } else {
            header("Location: ../aluno/historico.php?erro=negado");
        }
        exit();
    }
}
?>