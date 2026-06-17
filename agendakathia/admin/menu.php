<?php
// admin/menu.php
$pagina_atual = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold text-warning" href="dashboard.php">agenda<span class="text-white">kathia</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navAdmin">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navAdmin">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= $pagina_atual == 'dashboard.php' ? 'active text-warning' : '' ?>" href="dashboard.php">Painel / Aprovações</a>
                </li>
                <!-- NOVO BOTÃO ADICIONADO AQUI DENTRO DO MENU ESQUERDO -->
                <li class="nav-item">
                    <a class="nav-link <?= $pagina_atual == 'solicitar.php' ? 'active text-warning' : '' ?>" href="solicitar.php">
                        <i class="bi bi-calendar-plus me-1"></i> Novo Agendamento
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $pagina_atual == 'alunos.php' ? 'active text-warning' : '' ?>" href="alunos.php">Gerenciar Alunos</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $pagina_atual == 'servicos.php' ? 'active text-warning' : '' ?>" href="servicos.php">Gerenciar Serviços</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $pagina_atual == 'relatorios.php' ? 'active text-warning' : '' ?>" href="relatorios.php">Relatórios</a>
                </li>
            </ul>
            <div class="navbar-nav">
                <span class="nav-link text-light me-3 small">Professora ADM</span>
                <a class="btn btn-outline-danger btn-sm text-white" href="../logout.php">Sair</a>
            </div>
        </div>
    </div>
</nav>