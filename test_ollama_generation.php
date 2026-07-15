<?php

require('../../config.php');

// Enable error reporting
@ini_set('display_errors', '1');
@error_reporting(E_ALL);

// Increase execution time for Ollama (can be slow on CPU)
@set_time_limit(360); // 6 minutes

require_login();

require_once(
    $CFG->dirroot .
    '/local/ai_quiz_generator/classes/service/ai_provider.php'
);

global $OUTPUT, $PAGE;

$PAGE->set_context(context_system::instance());
$PAGE->set_url('/local/ai_quiz_generator/test_ollama_generation.php');
$PAGE->set_title('Test Ollama Question Generation');

echo $OUTPUT->header();

echo '<h2>Test Ollama Question Generation</h2>';

echo '<div class="alert alert-info">';
echo '<strong>Configuration:</strong><br>';
echo 'Endpoint: ' . (get_config('local_ai_quiz_generator', 'apiendpoint') ?: 'Default OpenAI') . '<br>';
echo 'Model: ' . (get_config('local_ai_quiz_generator', 'model') ?: 'gpt-4o-mini') . '<br>';
echo 'API Key: ' . (get_config('local_ai_quiz_generator', 'apikey') ? 'Set' : 'Not set') . '<br>';
echo '</div>';

try {
    
    echo '<p>Attempting to generate 2 multiple choice questions about "Basic Math"...</p>';
    
    $starttime = microtime(true);
    
    $questions = \local_ai_quiz_generator\service\ai_provider::generate_questions(
        2,                          // count
        ['multichoice'],            // question types
        'Basic Math',              // topic
        'easy',                    // difficulty
        ''                         // no course content
    );
    
    $endtime = microtime(true);
    $duration = round($endtime - $starttime, 2);
    
    echo '<div class="alert alert-success">';
    echo '✅ <strong>Success!</strong> Generated ' . count($questions) . ' questions in ' . $duration . ' seconds.';
    echo '</div>';
    
    echo '<h3>Generated Questions:</h3>';
    
    foreach ($questions as $index => $q) {
        echo '<div class="card p-3 mb-3">';
        echo '<h4>Question ' . ($index + 1) . '</h4>';
        echo '<p><strong>Type:</strong> ' . htmlspecialchars($q['questiontype']) . '</p>';
        echo '<p><strong>Question:</strong> ' . htmlspecialchars($q['questiontext']) . '</p>';
        
        echo '<p><strong>Answer Data:</strong></p>';
        echo '<pre style="background: #f5f5f5; padding: 10px; border: 1px solid #ddd;">';
        echo htmlspecialchars(json_encode($q['answerdata'], JSON_PRETTY_PRINT));
        echo '</pre>';
        
        // Display answers nicely
        if ($q['questiontype'] === 'multichoice' && isset($q['answerdata']['answers'])) {
            echo '<p><strong>Options:</strong></p>';
            echo '<ol type="A">';
            foreach ($q['answerdata']['answers'] as $idx => $answer) {
                $correct = ($idx === $q['answerdata']['correct']) ? ' ✅ <strong>(Correct)</strong>' : '';
                echo '<li>' . htmlspecialchars($answer) . $correct . '</li>';
            }
            echo '</ol>';
        }
        
        echo '</div>';
    }
    
} catch (\Throwable $e) {
    
    echo '<div class="alert alert-danger">';
    echo '<strong>❌ Error:</strong> ' . htmlspecialchars($e->getMessage());
    echo '</div>';
    
    echo '<div class="card p-3">';
    echo '<h4>Debug Information:</h4>';
    echo '<pre style="max-height: 400px; overflow: auto;">';
    echo htmlspecialchars($e->getTraceAsString());
    echo '</pre>';
    echo '</div>';
    
    echo '<div class="alert alert-warning mt-3">';
    echo '<strong>Troubleshooting Steps:</strong>';
    echo '<ol>';
    echo '<li>Verify Ollama is running: <code>ollama serve</code></li>';
    echo '<li>Check your model is available: <code>ollama list</code></li>';
    echo '<li>Test the endpoint: <a href="debug_ollama.php">Debug Ollama Configuration</a></li>';
    echo '<li>Verify plugin settings: <a href="' . $CFG->wwwroot . '/admin/settings.php?section=local_ai_quiz_generator">Plugin Settings</a></li>';
    echo '</ol>';
    echo '</div>';
}

echo '<hr>';
echo '<div class="mt-3">';
echo '<a href="debug_ollama.php" class="btn btn-secondary">Debug Connection</a> ';
echo '<a href="index.php" class="btn btn-primary">Generate Questions (Full Form)</a>';
echo '</div>';

echo $OUTPUT->footer();
