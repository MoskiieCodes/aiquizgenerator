<?php

require('../../config.php');

// Enable error display
@ini_set('display_errors', '1');
@error_reporting(E_ALL);
@set_time_limit(360);

require_login();

require_once($CFG->dirroot . '/local/ai_quiz_generator/classes/service/ai_provider.php');

global $OUTPUT, $PAGE;

$PAGE->set_context(context_system::instance());
$PAGE->set_url('/local/ai_quiz_generator/debug_ai_response.php');
$PAGE->set_title('Debug AI Response');

echo $OUTPUT->header();

echo '<h2>Debug AI Response Format</h2>';

echo '<div class="alert alert-info">';
echo '<strong>This will:</strong>';
echo '<ol>';
echo '<li>Send a simple request to your AI</li>';
echo '<li>Show you EXACTLY what the AI returns</li>';
echo '<li>Help diagnose why JSON parsing fails</li>';
echo '</ol>';
echo '</div>';

// Configuration
$endpoint = get_config('local_ai_quiz_generator', 'apiendpoint') ?: 'https://api.openai.com/v1/chat/completions';
$model = get_config('local_ai_quiz_generator', 'model') ?: 'gpt-4o-mini';
$apikey = get_config('local_ai_quiz_generator', 'apikey') ?: '';

echo '<div class="card p-3 mb-3">';
echo '<h4>Current Configuration:</h4>';
echo '<ul>';
echo '<li><strong>Endpoint:</strong> ' . htmlspecialchars($endpoint) . '</li>';
echo '<li><strong>Model:</strong> ' . htmlspecialchars($model) . '</li>';
echo '<li><strong>API Key:</strong> ' . (empty($apikey) ? 'Not set' : 'Set') . '</li>';
echo '</ul>';
echo '</div>';

// Simple test prompt
$systemPrompt = 'You are a JSON generator. You ONLY output valid JSON. No explanations, no markdown, just pure JSON.';

$userPrompt = 'Generate exactly 1 multiple choice question about basic math in this EXACT JSON format:

[
  {
    "questiontype": "multichoice",
    "questiontext": "What is 2 + 2?",
    "answerdata": {
      "answers": ["3", "4", "5", "6"],
      "correct": 1
    }
  }
]

Output ONLY the JSON array. No markdown code fences, no explanations, just the JSON.';

echo '<div class="card p-3 mb-3">';
echo '<h4>Sending Test Request...</h4>';
echo '<p>Asking AI to generate 1 simple math question</p>';
echo '</div>';

$isOllama = (stripos($endpoint, 'ollama') !== false || stripos($endpoint, '11434') !== false);
$timeout = $isOllama ? 300 : 120;

$payload = [
    'model' => $model,
    'messages' => [
        ['role' => 'system', 'content' => $systemPrompt],
        ['role' => 'user', 'content' => $userPrompt]
    ],
    'temperature' => 0.3,
    'stream' => false,
];

if ($isOllama) {
    $payload['options'] = [
        'num_predict' => 512,
        'num_ctx' => 2048,
    ];
    $payload['format'] = 'json'; // Tell Ollama to output JSON
} else {
    $payload['max_tokens'] = 500;
}

$ch = curl_init($endpoint);

$headers = ['Content-Type: application/json'];
if (!empty($apikey) && !$isOllama) {
    $headers[] = 'Authorization: Bearer ' . $apikey;
}

curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => $headers,
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => $timeout,
]);

$startTime = microtime(true);
$result = curl_exec($ch);
$endTime = microtime(true);
$duration = round($endTime - $startTime, 2);

$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo '<div class="alert alert-secondary">';
echo '<strong>Request completed in ' . $duration . ' seconds</strong>';
echo '</div>';

if ($error) {
    echo '<div class="alert alert-danger">';
    echo '❌ <strong>cURL Error:</strong> ' . htmlspecialchars($error);
    echo '</div>';
    echo $OUTPUT->footer();
    exit;
}

echo '<div class="card p-3 mb-3">';
echo '<h4>HTTP Response Code: ' . $httpcode . '</h4>';
if ($httpcode === 200) {
    echo '<div class="alert alert-success">✅ API responded successfully</div>';
} else {
    echo '<div class="alert alert-danger">❌ API returned error code</div>';
}
echo '</div>';

echo '<div class="card p-3 mb-3">';
echo '<h4>Raw API Response:</h4>';
echo '<pre style="max-height: 400px; overflow: auto; background: #f5f5f5; padding: 10px; border: 1px solid #ddd;">';
echo htmlspecialchars($result);
echo '</pre>';
echo '</div>';

$decoded = json_decode($result, true);

if (!$decoded) {
    echo '<div class="alert alert-danger">';
    echo '❌ <strong>Failed to parse API response:</strong> ' . json_last_error_msg();
    echo '</div>';
    echo $OUTPUT->footer();
    exit;
}

echo '<div class="card p-3 mb-3">';
echo '<h4>Parsed API Response:</h4>';
echo '<pre style="max-height: 400px; overflow: auto; background: #f5f5f5; padding: 10px; border: 1px solid #ddd;">';
echo htmlspecialchars(json_encode($decoded, JSON_PRETTY_PRINT));
echo '</pre>';
echo '</div>';

// Extract content
$content = null;
if (isset($decoded['choices'][0]['message']['content'])) {
    $content = $decoded['choices'][0]['message']['content'];
    echo '<div class="alert alert-info">📝 Using OpenAI format: choices[0].message.content</div>';
} else if (isset($decoded['message']['content'])) {
    $content = $decoded['message']['content'];
    echo '<div class="alert alert-info">📝 Using Ollama format: message.content</div>';
} else if (isset($decoded['response'])) {
    $content = $decoded['response'];
    echo '<div class="alert alert-info">📝 Using alternative format: response</div>';
}

if (empty($content)) {
    echo '<div class="alert alert-danger">';
    echo '❌ <strong>No content found in response!</strong>';
    echo '</div>';
    echo $OUTPUT->footer();
    exit;
}

echo '<div class="card p-3 mb-3">';
echo '<h4>🎯 AI Generated Content (What we need to parse):</h4>';
echo '<pre style="max-height: 400px; overflow: auto; background: #fffacd; padding: 10px; border: 2px solid #ff9800; font-family: monospace;">';
echo htmlspecialchars($content);
echo '</pre>';
echo '</div>';

// Try to clean and parse
$cleaned = trim($content);
$cleaned = preg_replace('/^```(?:json)?\s*/i', '', $cleaned);
$cleaned = preg_replace('/\s*```$/i', '', $cleaned);

if ($cleaned !== $content) {
    echo '<div class="alert alert-warning">';
    echo '⚠️ <strong>AI added markdown code fences</strong> - Stripped them automatically';
    echo '</div>';
    
    echo '<div class="card p-3 mb-3">';
    echo '<h4>After Cleaning:</h4>';
    echo '<pre style="background: #f5f5f5; padding: 10px;">';
    echo htmlspecialchars($cleaned);
    echo '</pre>';
    echo '</div>';
}

$questions = json_decode($cleaned, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    echo '<div class="alert alert-danger">';
    echo '❌ <strong>JSON PARSING FAILED!</strong>';
    echo '<br><br><strong>Error:</strong> ' . json_last_error_msg();
    echo '<br><br><strong>This is why generation fails!</strong>';
    echo '</div>';
    
    echo '<div class="alert alert-warning">';
    echo '<h5>Common Issues:</h5>';
    echo '<ul>';
    echo '<li><strong>AI added explanation text:</strong> Model isn\'t following instructions</li>';
    echo '<li><strong>Invalid JSON syntax:</strong> Missing commas, quotes, brackets</li>';
    echo '<li><strong>Model not suitable:</strong> llama3.1 may struggle with JSON. Try llama3.2 or mistral</li>';
    echo '<li><strong>Prompt too complex:</strong> Simplify or reduce question count</li>';
    echo '</ul>';
    echo '</div>';
    
    echo '<div class="alert alert-info">';
    echo '<h5>💡 Solutions:</h5>';
    echo '<ol>';
    echo '<li><strong>Switch to llama3.2:</strong> Better at following JSON format<br>';
    echo '<code>ollama pull llama3.2</code><br>';
    echo 'Then update model in plugin settings</li>';
    echo '<li><strong>Use "format":"json" parameter</strong> (added in this test for Ollama)</li>';
    echo '<li><strong>Simplify prompts</strong> and generate fewer questions at once</li>';
    echo '<li><strong>Use mistral</strong> if you have resources - excellent JSON compliance</li>';
    echo '</ol>';
    echo '</div>';
    
} else {
    echo '<div class="alert alert-success">';
    echo '✅ <strong>JSON PARSED SUCCESSFULLY!</strong>';
    echo '</div>';
    
    echo '<div class="card p-3 mb-3">';
    echo '<h4>Parsed Questions:</h4>';
    echo '<pre style="background: #f5f5f5; padding: 10px;">';
    echo htmlspecialchars(json_encode($questions, JSON_PRETTY_PRINT));
    echo '</pre>';
    echo '</div>';
    
    if (is_array($questions) && count($questions) > 0) {
        echo '<div class="alert alert-success">';
        echo '🎉 <strong>SUCCESS! Found ' . count($questions) . ' valid question(s)</strong>';
        echo '<br><br>Your AI is working correctly. The issue might be with longer/more complex prompts.';
        echo '</div>';
    }
}

echo '<hr>';
echo '<h3>Recommendations:</h3>';

if ($isOllama) {
    echo '<div class="alert alert-warning">';
    echo '<strong>You\'re using Ollama.</strong> Some models struggle with strict JSON formatting.';
    echo '<br><br><strong>Best models for JSON generation:</strong>';
    echo '<ul>';
    echo '<li><strong>llama3.2</strong> (2GB) - Good JSON compliance ⭐ RECOMMENDED</li>';
    echo '<li><strong>mistral</strong> (4GB) - Excellent JSON compliance</li>';
    echo '<li><strong>llama3.1</strong> (5GB) - Sometimes adds explanations (problematic)</li>';
    echo '</ul>';
    echo '<br>Current model: <strong>' . htmlspecialchars($model) . '</strong>';
    echo '</div>';
}

echo '<div class="mt-3">';
echo '<a href="check_ollama_models.php" class="btn btn-primary">Check/Switch Models</a> ';
echo '<a href="debug_ai_response.php" class="btn btn-secondary">Test Again</a> ';
echo '<a href="index.php" class="btn btn-success">Try Generation</a>';
echo '</div>';

echo $OUTPUT->footer();
