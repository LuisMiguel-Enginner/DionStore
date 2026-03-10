<?php
// CRÍTICO: Não imprima NADA antes dos headers JSON
ob_start();

// Configurações de erro - só para log, não para output
error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE);
ini_set('display_errors', 0); // CRÍTICO: Não mostrar erros na tela

// Headers JSON - devem ser os primeiros
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    ob_end_clean();
    exit();
}

// Função para enviar resposta JSON limpa
function sendJsonResponse($data, $httpCode = 200) {
    // Limpa qualquer output anterior
    ob_clean();
    
    http_response_code($httpCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    
    // Finaliza o buffer e encerra
    ob_end_flush();
    exit();
}

// Inicia a sessão se necessário
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Inclui arquivo de conexão - CERTIFIQUE-SE que não há echo/print nele
require_once('conexao.php');

// Verifica se a conexão foi estabelecida
if (!isset($conn) || !$conn) {
    sendJsonResponse(['success' => false, 'error' => 'Erro de conexão com banco de dados'], 500);
}

// Helper: verificar existência de tabela
function tableExists($conn, $table) {
    if (!in_array($table, ['favoritos', 'lista_desejos'])) {
        return false;
    }
    $t = $conn->real_escape_string($table);
    $res = $conn->query("SHOW TABLES LIKE '$t'");
    return $res && $res->num_rows > 0;
}

// Determina a ação
$action = $_GET['action'] ?? 'adicionar';
$method = $_SERVER['REQUEST_METHOD'];

// Log para debug (só vai para arquivo, não para output)
error_log("Favoritos API - Ação: $action, Método: $method");

try {
    switch ($action) {
        case 'adicionar':
            adicionarFavorito($conn);
            break;
        
        case 'remover':
            removerFavorito($conn);
            break;
        
        case 'listar':
            listarFavoritos($conn);
            break;
        
        case 'verificar':
            verificarFavorito($conn);
            break;
        
        case 'limpar':
            limparFavoritos($conn);
            break;
        
        default:
            sendJsonResponse(['success' => false, 'error' => 'Ação inválida'], 400);
    }
} catch (Exception $e) {
    error_log("Erro na API de favoritos: " . $e->getMessage());
    sendJsonResponse(['success' => false, 'error' => 'Erro interno do servidor'], 500);
}

function adicionarFavorito($conn) {
    // Lê os dados JSON
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    // Log dos dados recebidos
    error_log("Dados recebidos para adicionar: " . print_r($data, true));
    
    // Verifica se os dados foram recebidos
    if (!$data) {
        sendJsonResponse(['success' => false, 'error' => 'Dados JSON inválidos'], 400);
    }
    
    // Extrai e valida os dados
    $usuario_id = filter_var($data['usuario_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$usuario_id && isset($_SESSION['user_id'])) {
        $usuario_id = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT);
    }
    $usuario_email = isset($data['usuario_email']) ? trim($data['usuario_email']) : null;
    $produto_id = filter_var($data['produto_id'] ?? null, FILTER_VALIDATE_INT);
    $produto_nome = trim($data['produto_nome'] ?? '');
    $produto_preco = filter_var($data['produto_preco'] ?? 0, FILTER_VALIDATE_FLOAT);
    $produto_preco_original = isset($data['produto_preco_original']) ? filter_var($data['produto_preco_original'], FILTER_VALIDATE_FLOAT) : null;
    $produto_imagem = trim($data['produto_imagem'] ?? '');
    $produto_categoria = trim($data['produto_categoria'] ?? '');
    $produto_descricao = trim($data['produto_descricao'] ?? '');
    $desconto_porcentagem = isset($data['desconto_porcentagem']) ? filter_var($data['desconto_porcentagem'], FILTER_VALIDATE_INT) : null;
    
    // Log dos dados extraídos
    error_log("Usuario ID: $usuario_id, Produto ID: $produto_id");
    
    // Validações
    if ((!$usuario_id && !$usuario_email) || !$produto_id) {
        sendJsonResponse(['success' => false, 'error' => 'Usuário ou produto inválido'], 400);
    }
    
    
    
    if ($produto_preco === false || $produto_preco < 0) {
        sendJsonResponse(['success' => false, 'error' => 'Preço do produto inválido'], 400);
    }
    
    // Resolve usuário por ID ou email (usa colunas reais do schema: usuarios.id, usuarios.email)
    if ($usuario_id) {
        $stmt = $conn->prepare("SELECT id AS uid FROM usuarios WHERE id = ?");
        if (!$stmt) {
            error_log("Erro na preparação da consulta de usuário (id): " . $conn->error);
            sendJsonResponse(['success' => false, 'error' => 'Erro interno do servidor'], 500);
        }
        $stmt->bind_param("i", $usuario_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 0) {
            $stmt->close();
            sendJsonResponse(['success' => false, 'error' => 'Usuário não encontrado'], 404);
        }
        $row = $result->fetch_assoc();
        $usuario_id = (int)$row['uid'];
        $stmt->close();
    } elseif ($usuario_email) {
        $stmt = $conn->prepare("SELECT id AS uid FROM usuarios WHERE email = ?");
        if (!$stmt) {
            error_log("Erro na preparação da consulta de usuário (email): " . $conn->error);
            sendJsonResponse(['success' => false, 'error' => 'Erro interno do servidor'], 500);
        }
        $stmt->bind_param("s", $usuario_email);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 0) {
            $stmt->close();
            sendJsonResponse(['success' => false, 'error' => 'Usuário não encontrado'], 404);
        }
        $row = $result->fetch_assoc();
        $usuario_id = (int)$row['uid'];
        $stmt->close();
    }
    
    // Insere favorito de acordo com a tabela disponível (prioriza lista_desejos)
    if (tableExists($conn, 'lista_desejos')) {
        $stmt = $conn->prepare("INSERT IGNORE INTO lista_desejos (id_usuario, id_produto) VALUES (?, ?)");
        if (!$stmt) {
            error_log("Erro na preparação da inserção (lista_desejos): " . $conn->error);
            sendJsonResponse(['success' => false, 'error' => 'Erro interno do servidor'], 500);
        }
        $stmt->bind_param("ii", $usuario_id, $produto_id);
        if ($stmt->execute()) {
            $stmt->close();
            sendJsonResponse(['success' => true, 'message' => 'Favorito adicionado com sucesso']);
        } else {
            error_log("Erro SQL ao inserir favorito (lista_desejos): " . $stmt->error);
            $stmt->close();
            sendJsonResponse(['success' => false, 'error' => 'Erro ao inserir nos favoritos'], 500);
        }
    } else if (tableExists($conn, 'favoritos')) {
        $stmt = $conn->prepare("INSERT INTO favoritos 
            (usuario_id, produto_id, produto_nome, produto_preco, produto_preco_original, produto_imagem, produto_categoria, produto_descricao, desconto_porcentagem, data_adicao)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE 
            produto_nome = VALUES(produto_nome),
            produto_preco = VALUES(produto_preco),
            produto_preco_original = VALUES(produto_preco_original),
            produto_imagem = VALUES(produto_imagem),
            produto_categoria = VALUES(produto_categoria),
            produto_descricao = VALUES(produto_descricao),
            desconto_porcentagem = VALUES(desconto_porcentagem),
            data_adicao = NOW()
        ");
        if (!$stmt) {
            error_log("Erro na preparação da inserção (favoritos): " . $conn->error);
            sendJsonResponse(['success' => false, 'error' => 'Erro interno do servidor'], 500);
        }
        // Usa tipos permissivos para lidar com possíveis nulls
        $stmt->bind_param("iissssssi", $usuario_id, $produto_id, $produto_nome, $produto_preco, $produto_preco_original, $produto_imagem, $produto_categoria, $produto_descricao, $desconto_porcentagem);
        if ($stmt->execute()) {
            $stmt->close();
            sendJsonResponse(['success' => true, 'message' => 'Favorito adicionado com sucesso']);
        } else {
            error_log("Erro SQL ao inserir favorito (favoritos): " . $stmt->error);
            $stmt->close();
            sendJsonResponse(['success' => false, 'error' => 'Erro ao inserir nos favoritos'], 500);
        }
    } else {
        sendJsonResponse(['success' => false, 'error' => 'Tabela de favoritos não encontrada'], 500);
    }
}

function removerFavorito($conn) {
    $usuario_id = filter_var($_GET['usuario_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$usuario_id && isset($_SESSION['user_id'])) {
        $usuario_id = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT);
    }
    $produto_id = filter_var($_GET['produto_id'] ?? null, FILTER_VALIDATE_INT);
    
    error_log("Removendo favorito - Usuario: $usuario_id, Produto: $produto_id");
    
    if (!$usuario_id || !$produto_id) {
        sendJsonResponse(['success' => false, 'error' => 'Usuário ou produto inválido'], 400);
    }
    
    if (tableExists($conn, 'lista_desejos')) {
        $stmt = $conn->prepare("DELETE FROM lista_desejos WHERE id_usuario = ? AND id_produto = ?");
        if (!$stmt) {
            error_log("Erro na preparação da remoção (lista_desejos): " . $conn->error);
            sendJsonResponse(['success' => false, 'error' => 'Erro interno do servidor'], 500);
        }
        $stmt->bind_param("ii", $usuario_id, $produto_id);
        if ($stmt->execute()) {
            $affected_rows = $stmt->affected_rows;
            $stmt->close();
            sendJsonResponse([
                'success' => true, 
                'message' => 'Favorito removido com sucesso',
                'affected_rows' => $affected_rows
            ]);
        } else {
            error_log("Erro SQL ao remover favorito (lista_desejos): " . $stmt->error);
            $stmt->close();
            sendJsonResponse(['success' => false, 'error' => 'Erro ao remover favorito'], 500);
        }
    } else if (tableExists($conn, 'favoritos')) {
        $stmt = $conn->prepare("DELETE FROM favoritos WHERE usuario_id = ? AND produto_id = ?");
        if (!$stmt) {
            error_log("Erro na preparação da remoção (favoritos): " . $conn->error);
            sendJsonResponse(['success' => false, 'error' => 'Erro interno do servidor'], 500);
        }
        $stmt->bind_param("ii", $usuario_id, $produto_id);
        if ($stmt->execute()) {
            $affected_rows = $stmt->affected_rows;
            $stmt->close();
            sendJsonResponse([
                'success' => true, 
                'message' => 'Favorito removido com sucesso',
                'affected_rows' => $affected_rows
            ]);
        } else {
            error_log("Erro SQL ao remover favorito (favoritos): " . $stmt->error);
            $stmt->close();
            sendJsonResponse(['success' => false, 'error' => 'Erro ao remover favorito'], 500);
        }
    } else {
        sendJsonResponse(['success' => false, 'error' => 'Tabela de favoritos não encontrada'], 500);
    }
}

function listarFavoritos($conn) {
    $usuario_id = filter_var($_GET['usuario_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$usuario_id && isset($_SESSION['user_id'])) {
        $usuario_id = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT);
    }
    
    if (!$usuario_id) {
        sendJsonResponse(['success' => false, 'error' => 'ID do usuário não fornecido'], 400);
    }
    
    if (tableExists($conn, 'lista_desejos')) {
        $stmt = $conn->prepare("SELECT p.* FROM lista_desejos ld INNER JOIN produtos p ON ld.id_produto = p.id_produto WHERE ld.id_usuario = ? ORDER BY p.id_produto DESC");
        if (!$stmt) {
            error_log("Erro na preparação da listagem (lista_desejos): " . $conn->error);
            sendJsonResponse(['success' => false, 'error' => 'Erro interno do servidor'], 500);
        }
        $stmt->bind_param("i", $usuario_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $favoritos = [];
        while ($row = $result->fetch_assoc()) {
            $favoritos[] = [
                'id' => isset($row['id']) ? (int)$row['id'] : (int)$row['id_produto'],
                'id_produto' => (int)$row['id_produto'],
                'produto_nome' => $row['nome'] ?? $row['produto_nome'] ?? '',
                'nome' => $row['nome'] ?? $row['produto_nome'] ?? '',
                'preco' => isset($row['preco']) ? (float)$row['preco'] : 0,
                'preco_promocional' => 0,
                'preco_original' => null,
                'imagem' => $row['imagem'] ?? $row['produto_imagem'] ?? '',
                'categoria' => $row['categoria'] ?? $row['produto_categoria'] ?? '',
                'descricao' => $row['descricao'] ?? $row['produto_descricao'] ?? ''
            ];
        }
        $stmt->close();
        sendJsonResponse([
            'success' => true,
            'data' => [
                'favoritos' => $favoritos,
                'total' => count($favoritos)
            ]
        ]);
    } else if (tableExists($conn, 'favoritos')) {
        $stmt = $conn->prepare("SELECT * FROM favoritos WHERE usuario_id = ? ORDER BY data_adicao DESC");
        if (!$stmt) {
            error_log("Erro na preparação da listagem (favoritos): " . $conn->error);
            sendJsonResponse(['success' => false, 'error' => 'Erro interno do servidor'], 500);
        }
        $stmt->bind_param("i", $usuario_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $favoritos = [];
        while ($row = $result->fetch_assoc()) {
            $favoritos[] = [
                'id' => (int)$row['id'],
                'id_produto' => (int)$row['produto_id'],
                'produto_nome' => $row['produto_nome'],
                'nome' => $row['produto_nome'],
                'preco' => isset($row['produto_preco']) ? (float)$row['produto_preco'] : 0,
                'preco_promocional' => $row['produto_preco_original'] ? (float)$row['produto_preco'] : 0,
                'preco_original' => $row['produto_preco_original'] ? (float)$row['produto_preco_original'] : null,
                'imagem' => $row['produto_imagem'],
                'categoria' => $row['produto_categoria'],
                'descricao' => $row['produto_descricao'],
                'desconto_porcentagem' => $row['desconto_porcentagem'] ? (int)$row['desconto_porcentagem'] : null,
                'em_promocao' => $row['produto_preco_original'] && $row['produto_preco_original'] > $row['produto_preco'],
                'data_adicao' => $row['data_adicao']
            ];
        }
        $stmt->close();
        sendJsonResponse([
            'success' => true,
            'data' => [
                'favoritos' => $favoritos,
                'total' => count($favoritos)
            ]
        ]);
    } else {
        sendJsonResponse(['success' => false, 'error' => 'Tabela de favoritos não encontrada'], 500);
    }
}

function verificarFavorito($conn) {
    $usuario_id = filter_var($_GET['usuario_id'] ?? null, FILTER_VALIDATE_INT);
    $produto_id = filter_var($_GET['produto_id'] ?? null, FILTER_VALIDATE_INT);
    
    if (!$usuario_id || !$produto_id) {
        sendJsonResponse(['success' => false, 'error' => 'Usuário ou produto inválido'], 400);
    }
    if (tableExists($conn, 'lista_desejos')) {
        $stmt = $conn->prepare("SELECT id_usuario FROM lista_desejos WHERE id_usuario = ? AND id_produto = ?");
        if (!$stmt) {
            error_log("Erro na verificação (lista_desejos): " . $conn->error);
            sendJsonResponse(['success' => false, 'error' => 'Erro interno do servidor'], 500);
        }
        $stmt->bind_param("ii", $usuario_id, $produto_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
        sendJsonResponse([
            'success' => true,
            'data' => [
                'isFavorite' => $result->num_rows > 0
            ]
        ]);
    } else if (tableExists($conn, 'favoritos')) {
        $stmt = $conn->prepare("SELECT id FROM favoritos WHERE usuario_id = ? AND produto_id = ?");
        if (!$stmt) {
            error_log("Erro na verificação (favoritos): " . $conn->error);
            sendJsonResponse(['success' => false, 'error' => 'Erro interno do servidor'], 500);
        }
        $stmt->bind_param("ii", $usuario_id, $produto_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
        sendJsonResponse([
            'success' => true,
            'data' => [
                'isFavorite' => $result->num_rows > 0
            ]
        ]);
    } else {
        sendJsonResponse(['success' => false, 'error' => 'Tabela de favoritos não encontrada'], 500);
    }
}

function limparFavoritos($conn) {
    $usuario_id = filter_var($_GET['usuario_id'] ?? null, FILTER_VALIDATE_INT);
    
    if (!$usuario_id) {
        sendJsonResponse(['success' => false, 'error' => 'ID do usuário não fornecido'], 400);
    }
    if (tableExists($conn, 'lista_desejos')) {
        $stmt = $conn->prepare("DELETE FROM lista_desejos WHERE id_usuario = ?");
        if (!$stmt) {
            error_log("Erro na preparação da limpeza (lista_desejos): " . $conn->error);
            sendJsonResponse(['success' => false, 'error' => 'Erro interno do servidor'], 500);
        }
        $stmt->bind_param("i", $usuario_id);
        if ($stmt->execute()) {
            $affected_rows = $stmt->affected_rows;
            $stmt->close();
            sendJsonResponse([
                'success' => true, 
                'message' => 'Todos os favoritos foram removidos',
                'removed_count' => $affected_rows
            ]);
        } else {
            error_log("Erro SQL ao limpar favoritos (lista_desejos): " . $stmt->error);
            $stmt->close();
            sendJsonResponse(['success' => false, 'error' => 'Erro ao limpar favoritos'], 500);
        }
    } else if (tableExists($conn, 'favoritos')) {
        $stmt = $conn->prepare("DELETE FROM favoritos WHERE usuario_id = ?");
        if (!$stmt) {
            error_log("Erro na preparação da limpeza (favoritos): " . $conn->error);
            sendJsonResponse(['success' => false, 'error' => 'Erro interno do servidor'], 500);
        }
        $stmt->bind_param("i", $usuario_id);
        if ($stmt->execute()) {
            $affected_rows = $stmt->affected_rows;
            $stmt->close();
            sendJsonResponse([
                'success' => true, 
                'message' => 'Todos os favoritos foram removidos',
                'removed_count' => $affected_rows
            ]);
        } else {
            error_log("Erro SQL ao limpar favoritos (favoritos): " . $stmt->error);
            $stmt->close();
            sendJsonResponse(['success' => false, 'error' => 'Erro ao limpar favoritos'], 500);
        }
    } else {
        sendJsonResponse(['success' => false, 'error' => 'Tabela de favoritos não encontrada'], 500);
    }
}

// Fecha a conexão se ainda estiver aberta
if ($conn) {
    $conn->close();
}

// Se chegou até aqui sem executar nenhuma função, é erro
sendJsonResponse(['success' => false, 'error' => 'Nenhuma ação válida executada'], 400);
?>
