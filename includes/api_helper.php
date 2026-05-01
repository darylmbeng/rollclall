<?php
declare(strict_types=1);

class ApiResponse {
    private bool $success;
    private string $message;
    private array $data;
    private int $statusCode;
    
    public function __construct(bool $success, string $message = '', array $data = [], int $statusCode = 200) {
        $this->success = $success;
        $this->message = $message;
        $this->data = $data;
        $this->statusCode = $statusCode;
    }
    
    public function send(): void {
        http_response_code($this->statusCode);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => $this->success,
            'message' => $this->message,
            ...$this->data
        ], JSON_PRETTY_PRINT);
    }
    
    public static function success(string $message = '', array $data = []): self {
        return new self(true, $message, $data);
    }
    
    public static function error(string $message, int $statusCode = 400): self {
        return new self(false, $message, [], $statusCode);
    }
}

class ApiController {
    protected mysqli $db;
    
    public function __construct() {
        require_once __DIR__ . '/../config/database.php';
        $this->db = Database::getInstance();
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    protected function requireAuth(): void {
        if (!isset($_SESSION['user_id'])) {
            ApiResponse::error('Unauthorized', 401)->send();
            exit;
        }
    }
    
    protected function requireRole(string ...$roles): void {
        $this->requireAuth();
        
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $roles)) {
            ApiResponse::error('Access denied', 403)->send();
            exit;
        }
    }
    
    protected function getSchoolId(): ?int {
        return $_SESSION['school_id'] ?? null;
    }
    
    protected function getUserId(): ?int {
        return $_SESSION['user_id'] ?? null;
    }
    
    protected function getUserRole(): ?string {
        return $_SESSION['role'] ?? null;
    }
    
    protected function getJsonInput(): ?array {
        return json_decode(file_get_contents('php://input'), true);
    }
    
    protected function validateRequired(array $data, array $fields): ?string {
        foreach ($fields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                return "Field '{$field}' is required";
            }
        }
        return null;
    }
    
    protected function sanitize(string $value): string {
        return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
    }
}
