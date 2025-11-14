<?php
class BookModel {
    private $conn;
    private $table_name = "books";

    public function __construct($db) {
        $this->conn = $db;
    }


    public function getAll() {
        $query = "SELECT id, title, author, year, genre, created_at, updated_at 
                  FROM " . $this->table_name . " 
                  ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }


    public function getById($id) {
        $query = "SELECT id, title, author, year, genre, created_at, updated_at 
                  FROM " . $this->table_name . " 
                  WHERE id = :id 
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();
        
        return $stmt;
    }


    public function create($data) {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET title = :title, author = :author, year = :year, genre = :genre";
        
        $stmt = $this->conn->prepare($query);
        

        $title = htmlspecialchars(strip_tags($data['title']));
        $author = htmlspecialchars(strip_tags($data['author']));
        $year = intval($data['year']);
        $genre = htmlspecialchars(strip_tags($data['genre']));
        
        $stmt->bindParam(":title", $title);
        $stmt->bindParam(":author", $author);
        $stmt->bindParam(":year", $year);
        $stmt->bindParam(":genre", $genre);
        
        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        
        return false;
    }


    public function update($id, $data) {
        $query = "UPDATE " . $this->table_name . " 
                  SET title = :title, author = :author, year = :year, genre = :genre 
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        
        // Санитизация данных
        $title = htmlspecialchars(strip_tags($data['title']));
        $author = htmlspecialchars(strip_tags($data['author']));
        $year = intval($data['year']);
        $genre = htmlspecialchars(strip_tags($data['genre']));
        
        // Привязка параметров
        $stmt->bindParam(":title", $title);
        $stmt->bindParam(":author", $author);
        $stmt->bindParam(":year", $year);
        $stmt->bindParam(":genre", $genre);
        $stmt->bindParam(":id", $id);
        
        return $stmt->execute();
    }


    public function delete($id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        
        return $stmt->execute();
    }

    // Проверить существование книги
    public function exists($id) {
        $query = "SELECT id FROM " . $this->table_name . " WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    }

    public function validateBookData($data, $isUpdate = false) {
        $errors = [];

        if (!$isUpdate || isset($data['title'])) {
            if (empty($data['title'])) {
                $errors[] = "Title is required";
            } elseif (strlen($data['title']) > 255) {
                $errors[] = "Title must be less than 255 characters";
            }
        }

        if (!$isUpdate || isset($data['author'])) {
            if (empty($data['author'])) {
                $errors[] = "Author is required";
            } elseif (strlen($data['author']) > 255) {
                $errors[] = "Author must be less than 255 characters";
            }
        }

        if (!$isUpdate || isset($data['year'])) {
            if (empty($data['year'])) {
                $errors[] = "Year is required";
            } elseif (!is_numeric($data['year']) || $data['year'] < 1000 || $data['year'] > date('Y')) {
                $errors[] = "Year must be a valid number between 1000 and " . date('Y');
            }
        }

        if (isset($data['genre']) && strlen($data['genre']) > 100) {
            $errors[] = "Genre must be less than 100 characters";
        }

        return $errors;
    }
}
?>