<?php
require_once '../config.php'; 
require_once '../ml_service.php';

$cliente_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($cliente_id) {
    try {
        // Query de exclusão
        $stmt = $pdo->prepare("DELETE FROM clientes WHERE id = ?");
        $stmt->execute([$cliente_id]);
        
        // Redireciona com mensagem de sucesso
        header("Location: clientes.php?success=deleted");
        exit();
        
    } catch (PDOException $e) {
        // Redireciona com mensagem de erro
        header("Location: clientes.php?error=Erro ao excluir: " . urlencode($e->getMessage()));
        exit();
    }
} else {
    header("Location: clientes.php");
    exit();
}
?>