<?php
class Produto {
    private $conn;
    private $table_name = "produtos";

    public $id;
    public $nome;
    public $descricao;
    public $preco;
    public $categoria;
    public $imagem_url;
    public $disponivel;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function read() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE disponivel = 1 ORDER BY categoria, nome";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function readByCategoria($categoria) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE categoria = ? AND disponivel = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $categoria);
        $stmt->execute();
        return $stmt;
    }
}
?>