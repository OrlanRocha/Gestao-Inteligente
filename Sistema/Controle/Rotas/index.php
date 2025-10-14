<?php
namespace Sistema\Controle;

use Exception;

class Rotas
{
    protected $rotas;

    public function jsonRotas()
    {
        $json = json_decode(file_get_contents(__DIR__ . '/../Json/rotas.json'), true);

        if (!is_array($json)) {
            return [];
        }

        $this->rotas = $json;
        return $this->rotas;
    }

    protected function subRotas(array $path)
    {
        try {
            if (empty($path)) {
                throw new Exception('Erro ao carregar informação. Cod. 25');
            }

            $resource = $path[0] ?? null;
            $param = $path[1] ?? null;

            if ($resource === null) {
                throw new Exception('Erro ao carregar informação. Cod. 25');
            }

            $json = json_decode(file_get_contents(__DIR__ . '/../Json/rota.json'), true);

            if (!is_array($json)) {
                throw new Exception('Erro ao carregar informação. Cod. 27');
            }

            $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

            header('Content-Type: application/json');

            $body = file_get_contents('php://input');

            if ($method === 'GET') {
                if (!array_key_exists($resource, $json)) {
                    throw new Exception('Erro ao carregar informação. Cod. 27');
                }

                if ($param === null) {
                    echo json_encode($json[$resource]);
                    return;
                }

                $encontrado = $this->buscarEntradaPorUrl($json[$resource], $param);

                if ($encontrado >= 0) {
                    echo json_encode($json[$resource][$encontrado]);
                    return;
                }

                throw new Exception('Erro ao carregar informação. Cod. 28');
            }

            if ($method === 'POST') {
                $jsonBody = json_decode($body, true);

                if (!is_array($jsonBody)) {
                    throw new Exception('Erro ao carregar informação. Cod. 29');
                }

                $jsonBody['id'] = time();

                if (!isset($json[$resource]) || !is_array($json[$resource])) {
                    $json[$resource] = [];
                }

                $json[$resource][] = $jsonBody;
                echo json_encode($jsonBody);

                file_put_contents(__DIR__ . '/../Json/rota.json', json_encode($json));
                return;
            }

            throw new Exception('REQUEST_METHOD UNKNOWN | NOT FOUND');
        } catch (Exception $e) {
            echo $e->getMessage();
        }
    }

    private function buscarEntradaPorUrl(array $vetor, $param)
    {
        foreach ($vetor as $key => $obj) {
            if (isset($obj['url']) && $obj['url'] == $param) {
                return $key;
            }
        }

        return -1;
    }
}
