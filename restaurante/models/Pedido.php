<?php
class Pedido {
    private $conn;
    private $table_name = "pedidos";

    public $id;
    public $cliente_nome;
    public $mesa;
    public $total;
    public $status;
    public $tipo;
    public $data_hora;
    public $observacoes;
    public $itens = array();

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                 SET cliente_nome=:cliente_nome, mesa=:mesa, total=:total, 
                     status=:status, tipo=:tipo, observacoes=:observacoes";

        $stmt = $this->conn->prepare($query);

        // Limpar dados
        $this->cliente_nome = htmlspecialchars(strip_tags($this->cliente_nome));
        $this->mesa = htmlspecialchars(strip_tags($this->mesa));
        $this->total = htmlspecialchars(strip_tags($this->total));
        $this->status = htmlspecialchars(strip_tags($this->status));
        $this->tipo = htmlspecialchars(strip_tags($this->tipo));
        $this->observacoes = htmlspecialchars(strip_tags($this->observacoes));

        // Bind parameters
        $stmt->bindParam(":cliente_nome", $this->cliente_nome);
        $stmt->bindParam(":mesa", $this->mesa);
        $stmt->bindParam(":total", $this->total);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":tipo", $this->tipo);
        $stmt->bindParam(":observacoes", $this->observacoes);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    public function createItens($itens) {
        foreach($itens as $item) {
            $query = "INSERT INTO pedido_itens 
                     SET pedido_id=:pedido_id, produto_id=:produto_id, 
                         quantidade=:quantidade, preco_unitario=:preco_unitario, 
                         observacoes=:observacoes";

            $stmt = $this->conn->prepare($query);

            $stmt->bindParam(":pedido_id", $this->id);
            $stmt->bindParam(":produto_id", $item['produto_id']);
            $stmt->bindParam(":quantidade", $item['quantidade']);
            $stmt->bindParam(":preco_unitario", $item['preco_unitario']);
            $stmt->bindParam(":observacoes", $item['observacoes']);

            $stmt->execute();
        }
    }

    public function readAll() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY data_hora DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function updateStatus() {
        $query = "UPDATE " . $this->table_name . " 
                 SET status = :status 
                 WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":id", $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }
}
?>