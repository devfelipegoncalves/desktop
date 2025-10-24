<?php
require_once '../config.php';
require_once '../ml_service.php';
// Não checamos o acesso aqui, pois a página é usada tanto por Nível 1 quanto Nível 5.
// A restrição é feita na lógica da consulta SQL abaixo.

$nivel_acesso = $_SESSION['nivel_acesso'] ?? 0;
$cliente_id = $_SESSION['cliente_id'] ?? null;
$is_cliente = ($nivel_acesso == 1);
$chamados = [];
$erro = '';

try {
    // 1. Início da consulta SQL base
    $sql = "SELECT 
                c.id, c.titulo, c.status, c.prioridade, c.data_abertura, 
                u.nome as nome_usuario, p.nome as nome_produto 
            FROM chamados c
            LEFT JOIN usuarios u ON c.usuario_id = u.id
            LEFT JOIN produtos p ON c.produto_id = p.id";

    $parametros = [];

    // 2. Lógica de FILTRAGEM por Cliente (Nível 1)
    if ($is_cliente) {
        if (!$cliente_id) {
            // Cliente logado sem um ID de cliente associado (problema de dados)
            $erro = "Erro de autenticação: Seu perfil não está vinculado a um cliente válido.";
        } else {
            // Se for cliente, mostra APENAS os chamados criados por ele
            $sql .= " WHERE c.cliente_id = ?";
            $parametros[] = $cliente_id;
        }
    }
    // Se for Nível 5 (Interno), nenhuma cláusula WHERE é adicionada,
    // resultando na listagem de TODOS os chamados.

    // 3. Ordenação
    $sql .= " ORDER BY c.prioridade DESC, c.data_abertura DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);
    $chamados = $stmt->fetchAll();
} catch (PDOException $e) {
    $erro = "Erro ao buscar chamados: " . $e->getMessage();
}

// Verifica se há alguma mensagem de exclusão na URL
$msg_sucesso = isset($_GET['success']) ? htmlspecialchars($_GET['success']) : '';
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <title>
        <?php echo $is_cliente ? 'Meus Chamados' : 'Gestão de Chamados'; ?>
    </title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../tema.php">
    <link rel="stylesheet" href="../css/index.css">
    <link rel="stylesheet" href="../css/crud_styles.css">
</head>

<body>
    <?php
    include_once("../navbar.php");
    ?>
    <div class="container">
        <h2>
            <?php echo $is_cliente ? 'Meus Chamados Abertos' : 'Gestão de Chamados'; ?>
        </h2>

        <?php if ($erro): ?>
            <p class="error"><?php echo $erro; ?></p>
        <?php endif; ?>
        <?php if ($msg_sucesso): ?>
            <p class="success"><?php echo $msg_sucesso; ?></p>
        <?php endif; ?>

        <div class="actions">
            <a href="adicionar_chamado.php" class="btn btn-primary">
                <i class="fa-solid fa-file-circle-plus"></i> Abrir Novo Chamado
            </a>
            <a href="../index.php" class="btn btn-secondary">
                <i class="fa-solid fa-arrow-left"></i> Voltar ao Painel
            </a>
        </div>

        <?php if (count($chamados) > 0): ?>
            <table class="crud-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Título</th>
                        <th>Status</th>
                        <th>Prioridade</th>
                        <th>Produto</th>
                        <?php if (!$is_cliente): // Apenas internos precisam ver o usuário que abriu 
                        ?>
                            <th>Aberto Por</th>
                        <?php endif; ?>
                        <th>Data Abertura</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($chamados as $chamado): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($chamado['id']); ?></td>
                            <td><?php echo htmlspecialchars($chamado['titulo']); ?></td>
                            <td><?php echo htmlspecialchars($chamado['status']); ?></td>
                            <td><?php echo htmlspecialchars($chamado['prioridade']); ?></td>
                            <td><?php echo htmlspecialchars($chamado['nome_produto'] ?: 'N/A'); ?></td>
                            <?php if (!$is_cliente): ?>
                                <td><?php echo htmlspecialchars($chamado['nome_usuario']); ?></td>
                            <?php endif; ?>
                            <td><?php echo date('d/m/Y H:i', strtotime($chamado['data_abertura'])); ?></td>
                            <td class="actions">
                                <a href="ver_chamado.php?id=<?php echo $chamado['id']; ?>" class="btn-action view" title="Ver Detalhes">
                                    <i class="fa-solid fa-eye"></i> Ver
                                </a>

                                <?php if (!$is_cliente): // Apenas usuários internos (Nível 5) 
                                ?>

                                    <?php if ($chamado['status'] != 'Concluído'): // NOVO: Botão de Concluir 
                                    ?>
                                        <a href="concluir_chamado.php?id=<?php echo $chamado['id']; ?>" class="btn-action success" title="Concluir Chamado"
                                            onclick="return confirm('Tem certeza que deseja marcar este chamado como CONCLUÍDO?');">
                                            <i class="fa-solid fa-check"></i> Concluir
                                        </a>
                                    <?php endif; ?>

                                    <a href="editar_chamado.php?id=<?php echo $chamado['id']; ?>" class="btn-action edit" title="Editar">
                                        <i class="fa-solid fa-pencil"></i> Editar
                                    </a>
                                    <a href="excluir_chamado.php?id=<?php echo $chamado['id']; ?>" class="btn-action delete" title="Excluir"
                                        onclick="return confirm('Tem certeza que deseja excluir este chamado?');">
                                        <i class="fa-solid fa-trash"></i> Excluir
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="error">
                <?php echo $is_cliente ? 'Você ainda não abriu nenhum chamado.' : 'Nenhum chamado registrado no sistema.'; ?>
            </p>
        <?php endif; ?>
    </div>

</body>

</html>