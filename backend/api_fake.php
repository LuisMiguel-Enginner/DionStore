<?php
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['success' => true, 'message' => 'Login (fake) realizado com sucesso!', 'userData' => ['id' => 1, 'nome' => 'Admin', 'email' => 'admin@admin.com', 'cidade' => 'Saru', 'estado' => 'SP']]);
?>