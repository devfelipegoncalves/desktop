<?php
// Certifique-se de que a variável $logo_html está disponível.
// Se este arquivo for incluído em páginas de CRUD, ajuste o caminho
require_once 'header_logo.php'; 
?>

<aside class="sidebar" id="sidebar">
    
    <div class="sidebar-header">
        <?php echo $logo_html; ?> <button class="toggle-btn" id="toggle-btn">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <ul class="menu-list">
        <li>
            <a href="../chamados/chamados.php">
                <i class="fa-solid fa-house menu-icon"></i>
                <span class="menu-text">Início</span>
            </a>
        </li>
        <li>
            <a href="../chamados/adicionar_chamado.php">
                <i class="fa-solid fa-circle-plus menu-icon"></i>
                <span class="menu-text">Novo Chamado</span>
            </a>
        </li>
        <li>
            <a href="../equipes/equipes.php">
                <i class="fa-solid fa-users-gear menu-icon"></i>
                <span class="menu-text">Equipes</span>
            </a>
        </li>
        <li>
            <a href="../usuarios/usuarios.php">
                <i class="fa-solid fa-user-gear menu-icon"></i>
                <span class="menu-text">Usuários</span>
            </a>
        </li>
        <li>
            <a href="../clientes/clientes.php">
                <i class="fa-solid fa-building menu-icon"></i>
                <span class="menu-text">Clientes</span>
            </a>
        </li>
        <li>
            <a href="../produtos/produtos.php">
                <i class="fa-solid fa-box menu-icon"></i>
                <span class="menu-text">Produtos</span>
            </a>
        </li>
        <li>
            <a href="../relatorios/relatorios.php">
                <i class="fa-solid fa-chart-line menu-icon"></i>
                <span class="menu-text">Relatórios</span>
            </a>
        </li>
        <li>
            <a href="../configuracoes/configuracoes.php">
                <i class="fa-solid fa-gear menu-icon"></i>
                <span class="menu-text">Configurações</span>
            </a>
        </li>
        
        <li class="logout-item">
            <a href="../logout.php">
                <i class="fa-solid fa-right-from-bracket menu-icon"></i>
                <span class="menu-text">Sair (Logout)</span>
            </a>
        </li>
    </ul>
</aside>
<script>
    // 1. Pega os elementos necessários
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('toggle-btn'); // O botão agora está dentro de .sidebar-header

    // 2. Adiciona o evento de clique ao botão
    toggleBtn.addEventListener('click', function() {
        // 3. Alterna a classe 'collapsed' no menu lateral
        sidebar.classList.toggle('collapsed');
    });

    $(document).ready(function() {
    
    // ... seu código de toggle da sidebar (se houver) ...

    // NOVO: Fecha a sidebar ao clicar em qualquer link de navegação
    $('.menu-list a').on('click', function() {
        // Encontra o elemento principal que controla o estado (a tag .sidebar)
        var sidebar = $('.sidebar'); 
        
        // Verifica se a sidebar está aberta (assumindo que 'collapsed' significa fechada)
        if (!sidebar.hasClass('collapsed')) {
            // Se estiver aberta, adiciona a classe 'collapsed' para fechá-la
            sidebar.addClass('collapsed');
            
            // Opcional: Ajusta o padding do conteúdo principal (se for o caso)
            $('.main-content').css('margin-left', '60px'); 
        }
    });
});
</script>