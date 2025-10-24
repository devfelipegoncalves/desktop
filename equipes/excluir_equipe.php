<?php
require_once '../config.php'; 
require_once '../ml_service.php';

$equipe_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($equipe_id) {
    try {
        // Query de exclusão da equipe principal.
        // O MySQL se encarrega de deletar as referências em 'equipes_usuarios'.
        $stmt = $pdo->prepare("DELETE FROM equipes WHERE id = ?");
        $stmt->execute([$equipe_id]);
        
        // Redireciona
        header("Location: equipes.php?success=deleted");
        exit();
        
    } catch (PDOException $e) {
        // Em caso de erro, retorna à lista
        header("Location: equipes.php?error=Erro ao excluir a equipe: " . urlencode($e->getMessage()));
        exit();
    }
} else {
    // Redireciona se o ID for inválido
    header("Location: equipes.php");
    exit();
}
?>