<?php
// secure_messenger/includes/encryption.php
require_once 'config.php';

class Encryption {
    
    // Генерация пары RSA ключей
    public static function generateRSAKeys() {
        $config = [
            "digest_alg" => "sha512",
            "private_key_bits" => 2048,
            "private_key_type" => OPENSSL_KEYTYPE_RSA,
        ];
        
        $keypair = openssl_pkey_new($config);
        
        // Извлекаем приватный ключ
        openssl_pkey_export($keypair, $privateKey);
        
        // Извлекаем публичный ключ
        $publicKey = openssl_pkey_get_details($keypair);
        $publicKey = $publicKey["key"];
        
        return [
            'private' => $privateKey,
            'public' => $publicKey
        ];
    }
    
    // Шифрование сообщения публичным ключом получателя
    public static function encryptMessage($message, $publicKey) {
        if (openssl_public_encrypt($message, $encrypted, $publicKey)) {
            return base64_encode($encrypted);
        }
        throw new Exception("Ошибка шифрования сообщения");
    }
    
    // Расшифровка сообщения приватным ключом
    public static function decryptMessage($encryptedMessage, $privateKey) {
        $encrypted = base64_decode($encryptedMessage);
        if (openssl_private_decrypt($encrypted, $decrypted, $privateKey)) {
            return $decrypted;
        }
        throw new Exception("Ошибка расшифровки сообщения");
    }
    
    // Создание HMAC для проверки целостности
    public static function createHMAC($data, $key) {
        return hash_hmac('sha256', $data, $key);
    }
    
    // Проверка HMAC
    public static function verifyHMAC($data, $hmac, $key) {
        return hash_equals($hmac, self::createHMAC($data, $key));
    }
    
    // Упрощенное шифрование для демонстрации (если RSA не работает)
    public static function simpleEncrypt($message, $key) {
        $iv = openssl_random_pseudo_bytes(16);
        $encrypted = openssl_encrypt($message, 'AES-256-CBC', $key, 0, $iv);
        return base64_encode($iv . $encrypted);
    }
    
    // Упрощенная расшифровка для демонстрации
    public static function simpleDecrypt($encryptedMessage, $key) {
        $data = base64_decode($encryptedMessage);
        $iv = substr($data, 0, 16);
        $encrypted = substr($data, 16);
        return openssl_decrypt($encrypted, 'AES-256-CBC', $key, 0, $iv);
    }
}
?>