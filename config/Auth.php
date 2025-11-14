<?php
class Auth {
    private $conn;
    private $table_name = "api_keys";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function validateApiKey($api_key) {
        if (empty($api_key)) {
            return false;
        }

        $query = "SELECT id, user_id, is_active FROM " . $this->table_name . " WHERE api_key = :api_key";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":api_key", $api_key);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch();
            return $row['is_active'] ? $row : false;
        }

        return false;
    }

    public function getApiKeyFromHeader() {
        $headers = getallheaders();
        
        if (isset($headers['X-API-Key'])) {
            return $headers['X-API-Key'];
        } elseif (isset($headers['x-api-key'])) {
            return $headers['x-api-key'];
        } elseif (isset($_SERVER['HTTP_X_API_KEY'])) {
            return $_SERVER['HTTP_X_API_KEY'];
        }
        
        return null;
    }

    public function authenticate() {
        $api_key = $this->getApiKeyFromHeader();
        
        if (!$api_key) {
            $this->sendUnauthorizedResponse('API key is missing');
            return false;
        }

        $api_key_data = $this->validateApiKey($api_key);
        
        if (!$api_key_data) {
            $this->sendUnauthorizedResponse('Invalid API key');
            return false;
        }

        return $api_key_data;
    }

    private function sendUnauthorizedResponse($message) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'error',
            'message' => $message,
            'code' => 401
        ]);
        exit;
    }
}
?>