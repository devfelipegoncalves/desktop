<?php
// Certifique-se de que o caminho para o config.php está correto
require_once '../config.php';
require_once '../ml_service.php';

$erro = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 1. Coletar e Sanear os dados do formulário
    $nome              = filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $documento         = filter_input(INPUT_POST, 'documento', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $valor_contrato    = filter_input(INPUT_POST, 'valor_contrato', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $endereco          = filter_input(INPUT_POST, 'endereco', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $telefone          = filter_input(INPUT_POST, 'telefone', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $email             = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $descricao         = filter_input(INPUT_POST, 'descricao', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

    // Converte o valor do contrato para float, se não for nulo, senão define como 0.00
    $valor_contrato = $valor_contrato ? floatval(str_replace(',', '.', $valor_contrato)) : 0.00;


    // 2. Validação básica
    if ($nome && $documento && $email) {

        try {
            // 3. Inserir no DB usando prepared statement
            $sql = "INSERT INTO clientes (nome, documento, valor_contrato, endereco, telefone, email, descricao) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $nome,
                $documento,
                $valor_contrato,
                $endereco,
                $telefone,
                $email,
                $descricao
            ]);

            // Redireciona para a lista de clientes
            header("Location: clientes.php?success=created");
            exit();
        } catch (PDOException $e) {
            // Verifica se é um erro de duplicidade (documento único)
            if ($e->getCode() == '23000') {
                $erro = "Erro: Já existe um cliente com este CNPJ/CPF cadastrado.";
            } else {
                $erro = "Erro ao cadastrar: " . $e->getMessage();
            }
        }
    } else {
        $erro = "Nome, CNPJ/CPF e E-mail são obrigatórios.";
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
        <h2>Cadastrar Novo Cliente</h2>

        <?php if ($erro): ?>
            <p class="error"><?php echo $erro; ?></p>
        <?php endif; ?>

        <form action="" method="POST" class="crud-form">

            <label for="nome">Nome / Razão Social:</label>
            <input type="text" id="nome" name="nome" required>

            <label for="documento">CNPJ ou CPF:</label>
            <input type="text" id="documento" name="documento" required>

            <label for="valor_contrato">Valor do Contrato (R$):</label>
            <input type="text" id="valor_contrato" name="valor_contrato" placeholder="Ex: 5000.50" value="0.00">

            <hr style="margin: 20px 0; border-top: 1px solid #eee;">

            <label for="endereco">Endereço:</label>
            <input type="text" id="endereco" name="endereco">

            <label for="telefone">Telefone:</label>
            <input type="text" id="telefone" name="telefone">

            <label for="email">E-mail:</label>
            <input type="email" id="email" name="email" required>

            <label for="descricao">Descrição / Detalhes do Contrato:</label>
            <textarea id="descricao" name="descricao" rows="4"></textarea>

            <button type="submit" class="btn btn-primary">Cadastrar Cliente</button>
            <a href="clientes.php" class="btn btn-secondary">Cancelar</a>
        </form>
    </div>
</body>

</html>