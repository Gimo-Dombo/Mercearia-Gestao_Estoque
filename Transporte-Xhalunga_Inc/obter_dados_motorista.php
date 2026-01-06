<?php
session_start();
include 'database.php';

if (isset($_GET['id'])) {
    $motorista_id = intval($_GET['id']);
    
    $sql = "SELECT tipo_carta, data_aquisicao_carta, local_aquisicao_carta 
            FROM usuarios 
            WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $motorista_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $dados = $result->fetch_assoc();
        echo json_encode($dados);
    } else {
        echo json_encode([]);
    }
    
    $conn->close();
} else {
    echo json_encode([]);
}
?>