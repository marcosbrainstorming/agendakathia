<?php
// config/database.php

  $local=$_SERVER['HTTP_HOST'];
  if($local=='localhost'){
    // 1. Configurações de acesso ao Banco de Dados local (XAMPP / Laragon / Wamp)
    $host    = 'localhost';
    $db      = 'agendakathia';
    $user    = 'root';
    $pass    = ''; // Por padrão, no ambiente local o XAMPP vem sem senha. Se usar Laragon, pode ser 'root'.
    }
  else {
    $host    = '108.179.192.85';
    $db      = 'avisnetc_agendasalao';
    $user    = 'avisnetc_agendas';
    $pass    = 'agendasalao@2024'; // Por padrão, no ambiente local o XAMPP vem sem senha. Se usar Laragon, pode ser 'root'.
  }
    $charset = 'utf8mb4'; // Garante o suporte a acentos, cedilhas e caracteres especiais em português

// 2. Montagem da DSN (Data Source Name)
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

// 3. Configurações extras do Driver PDO para maior segurança e estabilidade
$options = [
    // Lança exceções em caso de erros no SQL, permitindo capturar falhas com try/catch
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    
    // Define o retorno dos dados como array associativo (Ex: $resultado['cliente_nome'])
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    
    // Desativa a emulação de preparado para obrigar o MySQL a usar queries blindadas reais
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    // 4. Tenta efetuar a conexão com o banco de dados
    $pdo = new PDO($dsn, $user, $pass, $options);
    
} catch (\PDOException $e) {
    // 5. Em caso de falha na conexão, interrompe o sistema e exibe uma mensagem clara
    // NOTA DE SEGURANÇA: Em produção, o ideal é salvar $e->getMessage() em um arquivo de log 
    // e mostrar apenas uma mensagem genérica para o usuário não ver os dados do servidor.
    die("❌ Erro crítico: Não foi possível conectar ao banco de dados agendakathia. Detalhes: " . $e->getMessage());
}
?>