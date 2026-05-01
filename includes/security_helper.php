<?php
declare(strict_types=1);

class Security {
    private static ?string $csrfToken = null;
    
    public static function generateCSRFToken(): string {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        
        self::$csrfToken = $_SESSION['csrf_token'];
        return self::$csrfToken;
    }
    
    public static function validateCSRFToken(?string $token): bool {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['csrf_token']) || $token === null) {
            return false;
        }
        
        return hash_equals($_SESSION['csrf_token'], $token);
    }
    
    public static function sanitizeInput(string $input): string {
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
    
    public static function sanitizeArray(array $array): array {
        return array_map([self::class, 'sanitizeInput'], $array);
    }
    
    public static function setSecurityHeaders(): void {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('X-XSS-Protection: 1; mode=block');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
    
    public static function requireAuth(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['user_id'])) {
            header('Content-Type: application/json');
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
            exit;
        }
    }
    
    public static function requireRole(string ...$roles): void {
        self::requireAuth();
        
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $roles)) {
            header('Content-Type: application/json');
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Access denied']);
            exit;
        }
    }
    
    public static function getCurrentUserId(): ?int {
        return $_SESSION['user_id'] ?? null;
    }
    
    public static function getCurrentUserRole(): ?string {
        return $_SESSION['role'] ?? null;
    }
    
    public static function getCurrentSchoolId(): ?int {
        return $_SESSION['school_id'] ?? null;
    }
}

Security::setSecurityHeaders();
