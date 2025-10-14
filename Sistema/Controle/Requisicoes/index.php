<?php
header('Content-Type: application/json; charset=utf-8');

function typeFILES($file = false)
{
    if (empty($file['userfile']['type'])) {
        return false;
    }

    $types = [
        'application/x-zip-compressed',
        'application/octet-stream',
        'application/pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/msword',
        'text/plain',
        'image/png',
        'image/jpeg',
    ];

    return in_array($file['userfile']['type'], $types, true);
}

try {
    if (!empty($_FILES)) {
        if (typeFILES($_FILES)) {
            echo json_encode(['tipo' => 'success', 'msg' => 'Arquivo valido.']);
        } else {
            throw new Exception(json_encode(['tipo' => 'erro', 'msg' => 'Extensao de arquivo nao permitido. Cod. 16']));
        }
    } else {
        $file_POST = json_decode(file_get_contents('php://input'));

        if (empty($file_POST)) {
            throw new Exception(json_encode(['tipo' => 'erro', 'msg' => 'Problema na solicitacao. Cod. 13']));
        }

        if (empty($file_POST->token)) {
            throw new Exception(json_encode(['tipo' => 'erro', 'msg' => 'Token nulo. Cod. 15']));
        }

        require_once __DIR__ . '/Classes/' . $file_POST->token . _INDEX;

        $class = new $file_POST->token();
        $metodo = 'fs_' . $file_POST->key;

        if (!method_exists($class, $metodo)) {
            throw new Exception(json_encode(['tipo' => 'erro', 'msg' => 'Classe ou metodo nao definido. Cod. 18']));
        }

        call_user_func([$class, $metodo], $file_POST);
    }
} catch (Exception $e) {
    echo $e->getMessage();
}
