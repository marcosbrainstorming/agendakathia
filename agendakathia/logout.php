<?php
session_start();

// Limpa todas as variáveis de sessão
$_SESSION = array();

// Se desejar destruir completamente os cookies de sessão, faça isso também
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destrói a sessão no servidor
session_destroy();

// Redireciona de volta para a tela de login informando o sucesso
header("Location: index.php?logout=sucesso");
exit();
?>