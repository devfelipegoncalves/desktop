<?php
require_once '../config.php';

$erro = '';
$equipes = [];
$clientes = [];
$produtos = [];

try {
    // 1. Buscar todas as dependências para os SELECTs
    $equipes = $pdo->query("SELECT id, nome FROM equipes ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);
    $clientes = $pdo->query("SELECT id, nome, documento FROM clientes ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);
    $produtos = $pdo->query("SELECT id, nome FROM produtos ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $erro = "Erro ao carregar dados de dependência (Equipes/Clientes/Produtos): " . $e->getMessage();
}

// Opções fixas de Prioridade
$prioridades = ['Baixa', 'Média', 'Alta', 'Urgente'];


if ($_SERVER["REQUEST_METHOD"] == "POST" && empty($erro)) {

    // 2. Coletar e Sanear os dados
    $titulo             = filter_input(INPUT_POST, 'titulo', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $prioridade         = filter_input(INPUT_POST, 'prioridade', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $equipe_id          = filter_input(INPUT_POST, 'equipe_id', FILTER_VALIDATE_INT);
    $cliente_id         = filter_input(INPUT_POST, 'cliente_id', FILTER_VALIDATE_INT);
    $descricao          = filter_input(INPUT_POST, 'descricao', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $produtos_selecionados = $_POST['produtos_ids'] ?? [];
    // Assumindo que o usuário logado que abre o chamado é o ID 1, ajuste conforme seu sistema de login.
    $usuario_abertura_id = 1;

    // 3. Validação
    if ($titulo && $prioridade && $cliente_id && in_array($prioridade, $prioridades)) {

        try {
            // Início da transação para Chamado e Vínculos de Produto
            $pdo->beginTransaction();

            // A. Inserir o novo Chamado
            $sql_chamado = "INSERT INTO chamados (titulo, prioridade, descricao, equipe_id, cliente_id, usuario_abertura_id) 
                            VALUES (?, ?, ?, ?, ?, ?)";

            $stmt_chamado = $pdo->prepare($sql_chamado);
            $stmt_chamado->execute([
                $titulo,
                $prioridade,
                $descricao,
                $equipe_id,
                $cliente_id,
                $usuario_abertura_id
            ]);

            $novo_chamado_id = $pdo->lastInsertId();

            // B. Vincular Produtos (se houver)
            if (!empty($produtos_selecionados)) {
                $sql_vinculo = "INSERT INTO chamados_produtos (chamado_id, produto_id) VALUES (?, ?)";
                $stmt_vinculo = $pdo->prepare($sql_vinculo);

                foreach ($produtos_selecionados as $produto_id) {
                    $stmt_vinculo->execute([$novo_chamado_id, $produto_id]);
                }
            }

            $pdo->commit(); // Confirma
            header("Location: chamados.php?success=created");
            exit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            $erro = "Erro ao abrir chamado e vincular produtos: " . $e->getMessage();
        }
    } else {
        $erro = "Título, Prioridade e Cliente são campos obrigatórios.";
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
        <h2>Abrir Novo Chamado</h2>

        <?php if ($erro): ?>
            <p class="error"><?php echo $erro; ?></p>
        <?php endif; ?>

        <form action="" method="POST" class="crud-form">

            <label for="titulo">Título do Chamado:</label>
            <input type="text" id="titulo" name="titulo" required>

            <label for="prioridade">Prioridade:</label>
            <select id="prioridade" name="prioridade" required>
                <?php foreach ($prioridades as $p): ?>
                    <option value="<?php echo $p; ?>"><?php echo $p; ?></option>
                <?php endforeach; ?>
            </select>

            <label for="cliente_id">Cliente:</label>
            <select id="cliente_id" name="cliente_id" required>
                <option value="">-- Selecione o Cliente --</option>
                <?php foreach ($clientes as $cliente): ?>
                    <option value="<?php echo $cliente['id']; ?>">
                        <?php echo htmlspecialchars($cliente['nome']) . " (" . htmlspecialchars($cliente['documento']) . ")"; ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="equipe_id">Equipe Responsável (Opcional):</label>
            <select id="equipe_id" name="equipe_id">
                <option value="">-- Nenhuma Equipe --</option>
                <?php foreach ($equipes as $equipe): ?>
                    <option value="<?php echo $equipe['id']; ?>"><?php echo htmlspecialchars($equipe['nome']); ?></option>
                <?php endforeach; ?>
            </select>

            <label for="produtos_ids">Produtos Envolvidos (Múltipla Escolha):</label>
            <select id="produtos_ids" name="produtos_ids[]" multiple size="6">
                <?php foreach ($produtos as $produto): ?>
                    <option value="<?php echo $produto['id']; ?>"><?php echo htmlspecialchars($produto['nome']); ?></option>
                <?php endforeach; ?>
            </select>
            <small style="display: block; margin-top: 5px;">Segure CTRL/Command para selecionar múltiplos produtos.</small>

            <label for="descricao">Descrição do Problema:</label>
            <textarea id="descricao" name="descricao" rows="6" required></textarea>

            <button type="submit" class="btn btn-primary">Abrir Chamado</button>
            <a href="chamados.php" class="btn btn-secondary">Cancelar</a>
        </form>
    </div>
</body>

</html>