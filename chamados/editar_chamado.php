<?php
require_once '../config.php';
require_once '../ml_service.php';

$chamado_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$erro = '';
$chamado_atual = null;
$equipes = $clientes = $produtos = [];
$produtos_vinculados_ids = [];

$prioridades = ['Baixa', 'Média', 'Alta', 'Urgente'];
$status_opcoes = ['Aberto', 'Em Andamento', 'Fechado'];

if (!$chamado_id) {
    header("Location: chamados.php");
    exit();
}

try {
    // 1. Busca todas as dependências
    $equipes = $pdo->query("SELECT id, nome FROM equipes ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);
    $clientes = $pdo->query("SELECT id, nome FROM clientes ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);
    $produtos = $pdo->query("SELECT id, nome FROM produtos ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);

    // 2. Busca o chamado atual
    $stmt_chamado = $pdo->prepare("SELECT * FROM chamados WHERE id = ?");
    $stmt_chamado->execute([$chamado_id]);
    $chamado_atual = $stmt_chamado->fetch(PDO::FETCH_ASSOC);

    if (!$chamado_atual) {
        throw new Exception("Chamado não encontrado.");
    }

    // 3. Busca os IDs dos produtos atualmente vinculados
    $stmt_vinculos = $pdo->prepare("SELECT produto_id FROM chamados_produtos WHERE chamado_id = ?");
    $stmt_vinculos->execute([$chamado_id]);
    $produtos_vinculados_ids = $stmt_vinculos->fetchAll(PDO::FETCH_COLUMN, 0);
} catch (Exception $e) {
    $erro = $e->getMessage();
}


// Lógica para processar a atualização (POST)
if ($_SERVER["REQUEST_METHOD"] == "POST" && $chamado_atual && !$erro) {

    $novo_titulo        = filter_input(INPUT_POST, 'titulo', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $nova_prioridade    = filter_input(INPUT_POST, 'prioridade', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $novo_status        = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $nova_equipe_id     = filter_input(INPUT_POST, 'equipe_id', FILTER_VALIDATE_INT);
    $novo_cliente_id    = filter_input(INPUT_POST, 'cliente_id', FILTER_VALIDATE_INT);
    $nova_descricao     = filter_input(INPUT_POST, 'descricao', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $novos_produtos_ids = $_POST['produtos_ids'] ?? [];

    if ($novo_titulo && $nova_prioridade && $novo_status && $novo_cliente_id) {
        try {
            $pdo->beginTransaction();

            // A. Atualiza os dados principais do chamado
            $sql_update = "UPDATE chamados SET titulo=?, prioridade=?, status=?, descricao=?, equipe_id=?, cliente_id=? WHERE id=?";
            $stmt_update = $pdo->prepare($sql_update);
            $stmt_update->execute([
                $novo_titulo,
                $nova_prioridade,
                $novo_status,
                $nova_descricao,
                $nova_equipe_id,
                $novo_cliente_id,
                $chamado_id
            ]);

            // B. Remove todos os vínculos antigos de produtos
            $sql_delete_vinculos = "DELETE FROM chamados_produtos WHERE chamado_id = ?";
            $stmt_delete = $pdo->prepare($sql_delete_vinculos);
            $stmt_delete->execute([$chamado_id]);

            // C. Insere os novos vínculos de produtos
            if (!empty($novos_produtos_ids)) {
                $sql_insert_vinculos = "INSERT INTO chamados_produtos (chamado_id, produto_id) VALUES (?, ?)";
                $stmt_insert = $pdo->prepare($sql_insert_vinculos);

                foreach ($novos_produtos_ids as $produto_id) {
                    $stmt_insert->execute([$chamado_id, $produto_id]);
                }
            }

            $pdo->commit();
            header("Location: chamados.php?success=updated");
            exit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            $erro = "Erro ao atualizar chamado e vínculos: " . $e->getMessage();
        }
    } else {
        $erro = "Título, Prioridade, Status e Cliente são obrigatórios.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../css/crud_styles.css">
    <link rel="stylesheet" href="../css/index.css">
    <title>Document</title>
</head>

<body>
    <?php
    include_once("../navbar.php");
    ?>
    <div class="container">
        <h2>Editar Chamado #<?php echo htmlspecialchars($chamado_id); ?></h2>

        <?php if ($erro): ?>
            <p class="error"><?php echo $erro; ?></p>
        <?php endif; ?>

        <?php if ($chamado_atual): ?>
            <form action="editar_chamado.php?id=<?php echo $chamado_id; ?>" method="POST" class="crud-form">

                <label for="titulo">Título do Chamado:</label>
                <input type="text" id="titulo" name="titulo" value="<?php echo htmlspecialchars($chamado_atual['titulo']); ?>" required>

                <label for="status">Status:</label>
                <select id="status" name="status" required>
                    <?php foreach ($status_opcoes as $s): ?>
                        <option value="<?php echo $s; ?>" <?php echo ($chamado_atual['status'] == $s) ? 'selected' : ''; ?>>
                            <?php echo $s; ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="prioridade">Prioridade:</label>
                <select id="prioridade" name="prioridade" required>
                    <?php foreach ($prioridades as $p): ?>
                        <option value="<?php echo $p; ?>" <?php echo ($chamado_atual['prioridade'] == $p) ? 'selected' : ''; ?>>
                            <?php echo $p; ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="cliente_id">Cliente:</label>
                <select id="cliente_id" name="cliente_id" required>
                    <option value="">-- Selecione o Cliente --</option>
                    <?php foreach ($clientes as $cliente): ?>
                        <option value="<?php echo $cliente['id']; ?>" <?php echo ($chamado_atual['cliente_id'] == $cliente['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cliente['nome']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="equipe_id">Equipe Responsável (Opcional):</label>
                <select id="equipe_id" name="equipe_id">
                    <option value="">-- Nenhuma Equipe --</option>
                    <?php foreach ($equipes as $equipe): ?>
                        <option value="<?php echo $equipe['id']; ?>" <?php echo ($chamado_atual['equipe_id'] == $equipe['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($equipe['nome']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="produtos_ids">Produtos Envolvidos (Múltipla Escolha):</label>
                <select id="produtos_ids" name="produtos_ids[]" multiple size="6">
                    <?php foreach ($produtos as $produto): ?>
                        <?php
                        $selected = in_array($produto['id'], $produtos_vinculados_ids) ? 'selected' : '';
                        ?>
                        <option value="<?php echo $produto['id']; ?>" <?php echo $selected; ?>>
                            <?php echo htmlspecialchars($produto['nome']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small style="display: block; margin-top: 5px;">Segure CTRL/Command para selecionar múltiplos produtos.</small>

                <label for="descricao">Descrição do Problema:</label>
                <textarea id="descricao" name="descricao" rows="6" required><?php echo htmlspecialchars($chamado_atual['descricao']); ?></textarea>

                <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                <a href="chamados.php" class="btn btn-secondary">Cancelar</a>
            </form>
        <?php endif; ?>
    </div>
</body>

</html>