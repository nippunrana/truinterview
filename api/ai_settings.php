<?php
// api/ai_settings.php - Logged-in candidate/recruiter manages their own Google AI Studio key + model overrides.
// The stored key is never returned to the browser (only its last 4 characters).
header("Content-Type: application/json");

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../ai_client.php';

$user = getCurrentUser();
if (!$user || !in_array($user['role'], ['candidate', 'recruiter'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in as a candidate or recruiter.']);
    exit;
}

$groups = aiConfig()['groups'];
$action = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['action'] ?? '') : 'get';

try {
    if ($action === 'get') {
        $credentials = getUserAICredentials($user['id']);
        if (!$credentials) {
            echo json_encode(['success' => true, 'has_key' => false, 'groups' => $groups]);
            exit;
        }
        echo json_encode([
            'success' => true,
            'has_key' => true,
            'key_last4' => $credentials['key_last4'],
            'groups' => $groups,
            'selected' => (object) $credentials['models'],
            'available' => listAIModels($credentials['api_key']),
        ]);
        exit;
    }

    if ($action === 'save_key') {
        $apiKey = trim($_POST['api_key'] ?? '');
        if ($apiKey === '') {
            throw new Exception('API key is required.');
        }
        listAIModels($apiKey); // throws if Google rejects the key
        saveUserAIKey($user['id'], $apiKey);
        echo json_encode(['success' => true, 'message' => 'API key saved.']);
        exit;
    }

    if ($action === 'save_models') {
        $credentials = getUserAICredentials($user['id']);
        if (!$credentials) {
            throw new Exception('Save your API key before choosing models.');
        }
        $availableIds = array_column(listAIModels($credentials['api_key']), 'id');
        $models = [];
        foreach (array_keys($groups) as $group) {
            $model = trim($_POST['models'][$group] ?? '');
            if ($model === '') {
                continue; // platform default
            }
            if (!in_array($model, $availableIds, true)) {
                throw new Exception("Model '{$model}' is not available for your API key.");
            }
            $models[$group] = $model;
        }
        saveUserAIModels($user['id'], $models);
        echo json_encode(['success' => true, 'message' => 'Model preferences saved.']);
        exit;
    }

    if ($action === 'delete') {
        deleteUserAISettings($user['id']);
        echo json_encode(['success' => true, 'message' => 'API key removed. The platform key and default models will be used.']);
        exit;
    }

    throw new Exception('Unknown action.');
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
