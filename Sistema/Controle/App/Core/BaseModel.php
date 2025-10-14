<?php

namespace Sistema\Controle\App\Core;

use PDO;
use Sistema\Controle\Conexao;

abstract class BaseModel
{
    protected PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Conexao::conectar();
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }
}
