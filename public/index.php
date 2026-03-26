<?php
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../src/db.php';

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;

$app = AppFactory::create();

// CORS (IMPORTANTE)
$app->add(function ($request, $handler) {
    $response = $handler->handle($request);
    return $response
        ->withHeader('Access-Control-Allow-Origin', '*')
        ->withHeader('Access-Control-Allow-Headers', 'Content-Type')
        ->withHeader('Access-Control-Allow-Methods', 'POST, GET, OPTIONS');
});

// ROTA AGENDAR
$app->post('/agendar', function (Request $request, Response $response) {

    $dados = json_decode($request->getBody()->getContents(), true);
    $db = getDB();

    // validação
    if (empty($dados['nome']) || empty($dados['data']) || empty($dados['horario'])) {
        $response->getBody()->write(json_encode([
            "status" => "erro",
            "mensagem" => "Preencha os campos obrigatorios"
        ]));
        return $response->withHeader('Content-Type', 'application/json');
    }

    // verificar duplicado
    $check = $db->prepare("SELECT id_agem FROM agendamentos WHERE data = :data AND horario = :horario");
    $check->execute([
        'data' => $dados['data'],
        'horario' => $dados['horario']
    ]);

    if ($check->rowCount() > 0) {
        $response->getBody()->write(json_encode([
            "status" => "erro",
            "mensagem" => "Horario ja ocupado"
        ]));
        return $response->withHeader('Content-Type', 'application/json');
    }

    // inserir
    $sql = "INSERT INTO agendamentos 
    (nome, email, telefone, data, horario, mensagem)
    VALUES (:nome, :email, :telefone, :data, :horario, :mensagem)";

    $stmt = $db->prepare($sql);

    $stmt->execute([
        'nome' => $dados['nome'],
        'email' => $dados['email'] ?? '',
        'telefone' => $dados['telefone'] ?? '',
        'data' => $dados['data'],
        'horario' => $dados['horario'],
        'mensagem' => $dados['mensagem'] ?? ''
    ]);

    $response->getBody()->write(json_encode([
        "status" => "sucesso",
        "mensagem" => "Agendamento realizado com sucesso"
    ]));

    return $response->withHeader('Content-Type', 'application/json');
});


$app->get('/admin', function ($request, $response) {

    $params = $request->getQueryParams();

    // 🔐 CHAVE SECRETA
    $chaveCorreta = 'biondi';

    if (!isset($params['chave']) || $params['chave'] !== $chaveCorreta) {
        $response->getBody()->write(json_encode([
            "status" => "erro",
            "mensagem" => "Acesso negado"
        ]));
        return $response
            ->withStatus(403)
            ->withHeader('Content-Type', 'application/json');
    }

    $db = getDB();

    $stmt = $db->query("SELECT * FROM agendamentos ORDER BY data, horario");
    $dados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $response->getBody()->write(json_encode($dados));
    return $response->withHeader('Content-Type', 'application/json');
});

$app->delete('/agendamento/{id}', function ($request, $response, $args) {

    $params = $request->getQueryParams();


    if (!isset($params['chave']) || $params['chave'] !== 'biondi') {
        return $response->withStatus(403);
    }

    $id = $args['id'];
    $db = getDB();

    $stmt = $db->prepare("DELETE FROM agendamentos WHERE id_agem = :id");
    $stmt->execute(['id' => $id]);

    $response->getBody()->write(json_encode([
        "status" => "sucesso",
        "mensagem" => "Apagado com sucesso"
    ]));

    return $response->withHeader('Content-Type', 'application/json');
});

$app->run();