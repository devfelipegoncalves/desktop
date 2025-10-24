<?php
require_once '../config.php';
require_once '../ml_service.php';

$erro = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 1. Coletar e Sanear os dados do formulário
    $nome              = filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $descricao         = filter_input(INPUT_POST, 'descricao', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $data_criacao      = filter_input(INPUT_POST, 'data_criacao', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

    // 2. Validação básica
    if ($nome && $data_criacao) {

        try {
            // 3. Inserir no DB usando prepared statement
            $sql = "INSERT INTO produtos (nome, descricao, data_criacao) VALUES (?, ?, ?)";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $nome,
                $descricao,
                $data_criacao
            ]);

            // Redireciona para a lista de produtos
            header("Location: produtos.php?success=created");
            exit();
        } catch (PDOException $e) {
            $erro = "Erro ao cadastrar produto: " . $e->getMessage();
        }
    } else {
        $erro = "O Nome do produto e a Data de Criação são obrigatórios.";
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
        <h2>Cadastrar Novo Produto</h2>

        <?php if ($erro): ?>
            <p class="error"><?php echo $erro; ?></p>
        <?php endif; ?>

        <form action="" method="POST" class="crud-form">

            <label for="nome">Nome do Produto:</label>
            <input type="text" id="nome" name="nome" required>

            <label for="data_criacao">Data de Criação:</label>
            <input type="date" id="data_criacao" name="data_criacao" value="<?php echo date('Y-m-d'); ?>" required>

            <label for="descricao">Descrição:</label>
            <textarea id="descricao" name="descricao" rows="4"></textarea>

            <button type="submit" class="btn btn-primary">Cadastrar Produto</button>
            <a href="produtos.php" class="btn btn-secondary">Cancelar</a>
        </form>
    </div>
</body>

</html>