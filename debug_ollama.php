<?php

require('../../config.php');
require_login();

global $CFG, $OUTPUT, $PAGE;

$PAGE->set_context(context_system::instance());
$PAGE->set_url('/local/ai_quiz_generator/debug_ollama.php');
$PAGE->set_title('Debug Ollama Configuration');

echo $OUTPUT->header();

echo '<h2>Ollama Configuration Debug</h2>';

// Display current configuration
echo '<div class="alert alert-info">';
echo '<h3>Current Plugin Settings:</h3>';
$apikey = get_config('local_ai_quiz_generator', 'apikey');
$model = get_config('local_ai_quiz_generator', 'model');
$endpoint = get_config('local_ai_quiz_generator', 'apiendpoint');
$temperature = get_config('local_ai_quiz_generator', 'temperature');
$maxtokens = get_config('local_ai_quiz_generator', 'maxtokens');

echo '<ul>';
echo '<li><strong>API Key:</strong> ' . (empty($apikey) ? '<span class="text-danger">NOT SET</span>' : '<span class="text-success">SET (' . strlen($apikey) . ' chars)</span>') . '</li>';
echo '<li><strong>Model:</strong> ' . ($model ?: 'gpt-4o-mini (default)') . '</li>';
echo '<li><strong>API Endpoint:</strong> ' . ($endpoint ?: 'https://api.openai.com/v1/chat/completions (default)') . '</li>';
echo '<li><strong>Temperature:</strong> ' . ($temperature ?: '0.7 (default)') . '</li>';
echo '<li><strong>Max Tokens:</strong> ' . ($maxtokens ?: '4096 (default)') . '</li>';
echo '</ul>';
echo '</div>';

// Ollama recommended settings
echo '<div class="alert alert-warning">';
echo '<h3>Recommended Ollama Settings:</h3>';
echo '<ul>';
echo '<li><strong>API Endpoint:</strong> http://localhost:11434/api/chat</li>';
echo '<li><strong>API Key:</strong> ollama (or leave blank - Ollama doesn\'t need auth)</li>';
echo '<li><strong>Model:</strong> llama3.2, llama2, mistral, or your installed model</li>';
echo '</ul>';
echo '</div>';

// Test connection button
echo '<form method="post">';
echo '<input type="hidden" name="action" value="test_connection">';
echo '<input type="hidden" name="sesskey" value="' . sesskey() . '">';
echo '<button type="submit" class="btn btn-primary mb-3">Test Ollama Connection</button>';
echo '</form>';

// Handle test connection
if (optional_param('action', '', PARAM_ALPHA) === 'test_connection') {
    require_sesskey();
    
    echo '<div class="card p-3 mb-3">';
    echo '<h3>Connection Test Results:</h3>';
    
    $endpoint = get_config('local_ai_quiz_generator', 'apiendpoint') ?: 'https://api.openai.com/v1/chat/completions';
    $apikey = get_config('local_ai_quiz_generator', 'apikey') ?: '';
    $model = get_config('local_ai_quiz_generator', 'model') ?: 'gpt-4o-mini';
    
    // Test payload
    $payload = [
        'model' => $model,
        'messages' => [
            [
                'role' => 'user',
                'content' => 'Say "Hello, I am working!" and nothing else.'
            ]
        ],
        'temperature' => 0.7,
        'stream' => false
    ];
    
    echo '<p><strong>Endpoint:</strong> ' . htmlspecialchars($endpoint) . '</p>';
    echo '<p><strong>Model:</strong> ' . htmlspecialchars($model) . '</p>';
    echo '<p><strong>Payload:</strong></p>';
    echo '<pre>' . htmlspecialchars(json_encode($payload, JSON_PRETTY_PRINT)) . '</pre>';
    
    $ch = curl_init($endpoint);
    
    $headers = ['Content-Type: application/json'];
    
    // Only add auth header if API key is set
    if (!empty($apikey)) {
        $headers[] = 'Authorization: Bearer ' . $apikey;
    }
    
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 120,
        CURLOPT_VERBOSE => true
    ]);
    
    $result = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    echo '<hr>';
    echo '<h4>Response:</h4>';
    
    if ($error) {
        echo '<div class="alert alert-danger">';
        echo '<strong>cURL Error:</strong> ' . htmlspecialchars($error);
        echo '</div>';
    } else {
        echo '<p><strong>HTTP Status Code:</strong> ' . $httpcode . '</p>';
        
        if ($httpcode === 200) {
            echo '<div class="alert alert-success">✅ Connection successful!</div>';
        } else {
            echo '<div class="alert alert-danger">❌ Connection failed with HTTP ' . $httpcode . '</div>';
        }
        
        echo '<p><strong>Raw Response:</strong></p>';
        echo '<pre style="max-height: 400px; overflow: auto; background: #f5f5f5; padding: 10px; border: 1px solid #ddd;">';
        echo htmlspecialchars($result);
        echo '</pre>';
        
        // Try to parse response
        $decoded = json_decode($result, true);
        if ($decoded) {
            echo '<p><strong>Parsed JSON:</strong></p>';
            echo '<pre style="max-height: 400px; overflow: auto; background: #f5f5f5; padding: 10px; border: 1px solid #ddd;">';
            echo htmlspecialchars(json_encode($decoded, JSON_PRETTY_PRINT));
            echo '</pre>';
            
            // Try to extract the message based on different API formats
            echo '<h4>Extracted Message:</h4>';
            
            // OpenAI format
            if (isset($decoded['choices'][0]['message']['content'])) {
                echo '<div class="alert alert-success">';
                echo '<strong>OpenAI Format Detected:</strong><br>';
                echo htmlspecialchars($decoded['choices'][0]['message']['content']);
                echo '</div>';
            }
            // Ollama format
            else if (isset($decoded['message']['content'])) {
                echo '<div class="alert alert-warning">';
                echo '<strong>Ollama Format Detected:</strong><br>';
                echo htmlspecialchars($decoded['message']['content']);
                echo '<br><br><strong>⚠️ The plugin needs to be modified to support Ollama\'s response format!</strong>';
                echo '</div>';
            }
            // Alternative Ollama format
            else if (isset($decoded['response'])) {
                echo '<div class="alert alert-warning">';
                echo '<strong>Alternative Ollama Format Detected:</strong><br>';
                echo htmlspecialchars($decoded['response']);
                echo '<br><br><strong>⚠️ The plugin needs to be modified to support Ollama\'s response format!</strong>';
                echo '</div>';
            }
            else {
                echo '<div class="alert alert-danger">';
                echo '❌ Could not extract message content. Unknown response format.';
                echo '</div>';
            }
        } else {
            echo '<div class="alert alert-danger">';
            echo '❌ Response is not valid JSON: ' . json_last_error_msg();
            echo '</div>';
        }
    }
    
    echo '</div>';
}

// Instructions
echo '<div class="card p-3">';
echo '<h3>Setup Instructions for Ollama:</h3>';
echo '<ol>';
echo '<li>Make sure Ollama is running: <code>ollama serve</code></li>';
echo '<li>Verify your model is installed: <code>ollama list</code></li>';
echo '<li>If not installed, pull a model: <code>ollama pull llama3.2</code></li>';
echo '<li>Go to <a href="' . $CFG->wwwroot . '/admin/settings.php?section=local_ai_quiz_generator">Plugin Settings</a></li>';
echo '<li>Set <strong>API Endpoint</strong> to: <code>http://localhost:11434/api/chat</code></li>';
echo '<li>Set <strong>Model</strong> to your installed model (e.g., <code>llama3.2</code>)</li>';
echo '<li>Set <strong>API Key</strong> to: <code>ollama</code> (or leave blank)</li>';
echo '<li>Click "Save changes"</li>';
echo '<li>Return here and click "Test Ollama Connection"</li>';
echo '</ol>';
echo '</div>';

echo $OUTPUT->footer();
