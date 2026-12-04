<?php
// ai_user_settings.php - Per-user Google AI Studio API key + per-group model overrides.
// Keys are stored AES-256-GCM encrypted with AI_KEY_ENCRYPTION_SECRET and are never sent to the browser.
require_once __DIR__ . '/db.php';

function aiKeyCipherKey() {
    $secret = getenv('AI_KEY_ENCRYPTION_SECRET');
    if (!$secret) {
        throw new Exception("AI_KEY_ENCRYPTION_SECRET is not configured in .env.");
    }
    return hash('sha256', $secret, true);
}

function encryptAIKey($plain) {
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', aiKeyCipherKey(), OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $cipher);
}

function decryptAIKey($encoded) {
    $raw = base64_decode($encoded);
    $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', aiKeyCipherKey(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    if ($plain === false) {
        throw new Exception("A saved Google AI Studio API key could not be decrypted. Its owner must re-enter it in Google AI settings.");
    }
    return $plain;
}

/**
 * Returns ['api_key' => plaintext, 'key_last4' => ..., 'models' => [group => model]] or null if the user has no key.
 */
function getUserAICredentials($userId) {
    $stmt = getDB()->prepare("SELECT api_key_encrypted, api_key_last4, models FROM user_ai_settings WHERE user_id = :id");
    $stmt->execute(['id' => $userId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    return [
        'api_key' => decryptAIKey($row['api_key_encrypted']),
        'key_last4' => $row['api_key_last4'],
        'models' => json_decode($row['models'], true) ?: [],
    ];
}

function saveUserAIKey($userId, $apiKey) {
    $stmt = getDB()->prepare("INSERT INTO user_ai_settings (user_id, api_key_encrypted, api_key_last4)
        VALUES (:id, :enc, :last4)
        ON CONFLICT (user_id) DO UPDATE SET api_key_encrypted = EXCLUDED.api_key_encrypted,
            api_key_last4 = EXCLUDED.api_key_last4, updated_at = CURRENT_TIMESTAMP");
    $stmt->execute(['id' => $userId, 'enc' => encryptAIKey($apiKey), 'last4' => substr($apiKey, -4)]);
}

function saveUserAIModels($userId, $models) {
    $stmt = getDB()->prepare("UPDATE user_ai_settings SET models = :models, updated_at = CURRENT_TIMESTAMP WHERE user_id = :id");
    $stmt->execute(['id' => $userId, 'models' => json_encode((object) $models)]);
}

function deleteUserAISettings($userId) {
    $stmt = getDB()->prepare("DELETE FROM user_ai_settings WHERE user_id = :id");
    $stmt->execute(['id' => $userId]);
}

/**
 * Whose key pays for AI calls in an interview session: the recruiter who created the
 * invite link for assessments, otherwise the candidate who owns the practice session.
 */
function getAIKeyOwnerForSession($session) {
    if (!empty($session['interview_link_id'])) {
        $stmt = getDB()->prepare("SELECT created_by FROM interview_links WHERE id = :id");
        $stmt->execute(['id' => $session['interview_link_id']]);
        return $stmt->fetchColumn() ?: null;
    }
    return $session['user_id'] ?? null;
}
