<?php
require_once '../config.php'; 
require_once '../ml_service.php';

$produto_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($produto_id) {
    try {
        // Query de exclusão
        $stmt = $pdo->prepare("DELETE FROM produtos WHERE id = ?");
        $stmt->execute([$produto_id]);
        
        // Redireciona com mensagem de sucesso
        header("Location: produtos.php?success=deleted");
        exit();
        
    } catch (PDOException $e) {
        // Redireciona com mensagem de erro
        header("Location: produtos.php?error=Erro ao excluir: " . urlencode($e->getMessage()));
        exit();
    }
} else {
    header("Location: produtos.php");
    exit();
}
?>