<?php
class Producto_DAO {
    private PDO $pdo;
    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }
    public function todos() : array {
        $stmt = $this->pdo->query("SELECT * FROM productos");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function porId(int $id) : ?array {
        $stmt = $this->pdo->query("SELECT * FROM productos WHERE id = ?");
        $stmt->bindParam(1, $id, PDO::PARAM_INT);
        $stmt->execute([$id]);
        $producto = $stmt->fetch(PDO::FETCH_ASSOC);
        return $producto ?: null;
    }
    public function insertar(array $producto) : int {
        $stmt = $this->pdo->prepare("INSERT INTO productos (nombre,precio) VALUES (?,?)");
        $stmt->bindParam(1, $producto['nombre'], PDO::PARAM_STR);
        $stmt->bindParam(2, $producto['precio'], PDO::PARAM_STR);
        return (int)$this->pdo->lastInsertId();
    }
    public function actualizar(int $id, string $nombre, float $precio) : bool {
        $stmt = $this->pdo->prepare("UPDATE productos SET nombre = ?, precio = ? WHERE id = ?");
        return $stmt->execute([$nombre, $precio, $id]);
    }
    public function eliminar(int $id) : bool {
        $stmt = $this->pdo->prepare("DELETE FROM productos WHERE id = ?");
        return $stmt->execute([$id]);
    }
}