<?php

require('../../config.php');
require_login();

global $OUTPUT, $PAGE, $CFG;

$PAGE->set_context(context_system::instance());
$PAGE->set_url('/local/ai_quiz_generator/check_ollama_models.php');
$PAGE->set_title('Check Ollama Models');

echo $OUTPUT->header();

echo '<h2>Ollama Model Checker</h2>';

echo '<div class="alert alert-info">';
echo '<strong>Current Model:</strong> ' . (get_config('local_ai_quiz_generator', 'model') ?: 'Not set');
echo '</div>';

// Try to get list of models from Ollama
$endpoint = 'http://localhost:11434/api/tags';

echo '<h3>Checking Ollama Installation...</h3>';

$ch = curl_init($endpoint);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 5,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
]);

$result = curl_exec($ch);
$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($error) {
    echo '<div class="alert alert-danger">';
    echo '❌ <strong>Cannot connect to Ollama!</strong><br>';
    echo 'Error: ' . htmlspecialchars($error) . '<br><br>';
    echo '<strong>Make sure Ollama is running:</strong><br>';
    echo '<code>ollama serve</code>';
    echo '</div>';
} else if ($httpcode !== 200) {
    echo '<div class="alert alert-danger">';
    echo '❌ Ollama returned HTTP ' . $httpcode;
    echo '</div>';
} else {
    echo '<div class="alert alert-success">';
    echo '✅ <strong>Ollama is running!</strong>';
    echo '</div>';
    
    $data = json_decode($result, true);
    
    if (isset($data['models']) && is_array($data['models'])) {
        $models = $data['models'];
        
        if (empty($models)) {
            echo '<div class="alert alert-warning">';
            echo '<strong>No models installed!</strong><br>';
            echo 'Install a model first:<br>';
            echo '<code>ollama pull llama3.2:1b</code> (Fastest, 1.3 GB)<br>';
            echo '<code>ollama pull llama3.2</code> (Recommended, 2 GB)<br>';
            echo '<code>ollama pull mistral</code> (Best quality, 4 GB)';
            echo '</div>';
        } else {
            echo '<h3>Installed Models (' . count($models) . '):</h3>';
            
            // Model recommendations
            $recommendations = [
                'llama3.2:1b' => ['speed' => 'Very Fast ⚡⚡⚡', 'quality' => 'Good ⭐⭐⭐', 'size' => '1.3 GB', 'recommended' => 'Low-end PC or testing'],
                'llama3.2' => ['speed' => 'Fast ⚡⚡', 'quality' => 'Very Good ⭐⭐⭐⭐', 'size' => '2 GB', 'recommended' => 'Most users (RECOMMENDED)'],
                'llama3.1:8b' => ['speed' => 'Medium ⚡', 'quality' => 'Excellent ⭐⭐⭐⭐⭐', 'size' => '4.7 GB', 'recommended' => 'High-end PC with GPU'],
                'llama3.1' => ['speed' => 'Medium ⚡', 'quality' => 'Excellent ⭐⭐⭐⭐⭐', 'size' => '4.7 GB', 'recommended' => 'High-end PC with GPU'],
                'mistral' => ['speed' => 'Medium ⚡', 'quality' => 'Excellent ⭐⭐⭐⭐⭐', 'size' => '4.1 GB', 'recommended' => 'Best quality'],
                'phi' => ['speed' => 'Very Fast ⚡⚡⚡', 'quality' => 'Good ⭐⭐⭐', 'size' => '1.6 GB', 'recommended' => 'Quick generation'],
            ];
            
            echo '<div class="table-responsive">';
            echo '<table class="table table-striped">';
            echo '<thead><tr>';
            echo '<th>Model Name</th>';
            echo '<th>Size</th>';
            echo '<th>Modified</th>';
            echo '<th>Speed</th>';
            echo '<th>Quality</th>';
            echo '<th>Best For</th>';
            echo '<th>Action</th>';
            echo '</tr></thead>';
            echo '<tbody>';
            
            foreach ($models as $model) {
                $name = $model['name'];
                $size = isset($model['size']) ? round($model['size'] / (1024*1024*1024), 1) . ' GB' : 'Unknown';
                $modified = isset($model['modified_at']) ? date('Y-m-d H:i', strtotime($model['modified_at'])) : 'Unknown';
                
                // Extract base model name for recommendations
                $baseName = explode(':', $name)[0];
                $rec = $recommendations[$name] ?? $recommendations[$baseName] ?? null;
                
                echo '<tr>';
                echo '<td><strong>' . htmlspecialchars($name) . '</strong></td>';
                echo '<td>' . htmlspecialchars($size) . '</td>';
                echo '<td>' . htmlspecialchars($modified) . '</td>';
                
                if ($rec) {
                    echo '<td>' . $rec['speed'] . '</td>';
                    echo '<td>' . $rec['quality'] . '</td>';
                    echo '<td>' . $rec['recommended'] . '</td>';
                } else {
                    echo '<td>-</td><td>-</td><td>-</td>';
                }
                
                echo '<td>';
                echo '<form method="post" style="display:inline;">';
                echo '<input type="hidden" name="setmodel" value="' . htmlspecialchars($name) . '">';
                echo '<input type="hidden" name="sesskey" value="' . sesskey() . '">';
                echo '<button type="submit" class="btn btn-sm btn-primary">Use This</button>';
                echo '</form>';
                echo '</td>';
                
                echo '</tr>';
            }
            
            echo '</tbody></table>';
            echo '</div>';
        }
    }
}

// Handle model selection
if (optional_param('setmodel', '', PARAM_TEXT)) {
    require_sesskey();
    $newmodel = optional_param('setmodel', '', PARAM_TEXT);
    
    set_config('model', $newmodel, 'local_ai_quiz_generator');
    
    echo '<div class="alert alert-success mt-3">';
    echo '✅ <strong>Model updated to: ' . htmlspecialchars($newmodel) . '</strong><br>';
    echo 'You can now generate questions with this model.';
    echo '</div>';
}

echo '<hr>';

echo '<h3>Model Recommendations for Question Generation:</h3>';

echo '<div class="row">';

// Fast option
echo '<div class="col-md-4">';
echo '<div class="card p-3">';
echo '<h4>🚀 Fastest</h4>';
echo '<p><strong>Model:</strong> <code>llama3.2:1b</code></p>';
echo '<p><strong>Size:</strong> 1.3 GB</p>';
echo '<p><strong>Speed:</strong> 10-30 seconds</p>';
echo '<p><strong>Quality:</strong> Good for simple questions</p>';
echo '<p><strong>Best for:</strong> Testing, low-end hardware, quick batches</p>';
if (stripos($result, 'llama3.2:1b') === false && $httpcode === 200) {
    echo '<p><code>ollama pull llama3.2:1b</code></p>';
}
echo '</div>';
echo '</div>';

// Balanced option
echo '<div class="col-md-4">';
echo '<div class="card p-3 border-primary" style="border-width: 2px;">';
echo '<h4>⭐ RECOMMENDED</h4>';
echo '<p><strong>Model:</strong> <code>llama3.2</code></p>';
echo '<p><strong>Size:</strong> 2 GB</p>';
echo '<p><strong>Speed:</strong> 30-60 seconds</p>';
echo '<p><strong>Quality:</strong> Very good questions</p>';
echo '<p><strong>Best for:</strong> Most users, good balance</p>';
if (stripos($result, 'llama3.2') === false && $httpcode === 200) {
    echo '<p><code>ollama pull llama3.2</code></p>';
}
echo '</div>';
echo '</div>';

// Quality option
echo '<div class="col-md-4">';
echo '<div class="card p-3">';
echo '<h4>💎 Best Quality</h4>';
echo '<p><strong>Model:</strong> <code>mistral</code></p>';
echo '<p><strong>Size:</strong> 4.1 GB</p>';
echo '<p><strong>Speed:</strong> 60-120 seconds</p>';
echo '<p><strong>Quality:</strong> Excellent questions</p>';
echo '<p><strong>Best for:</strong> High-end PC with GPU, important exams</p>';
if (stripos($result, 'mistral') === false && $httpcode === 200) {
    echo '<p><code>ollama pull mistral</code></p>';
}
echo '</div>';
echo '</div>';

echo '</div>';

echo '<hr>';

echo '<div class="alert alert-warning">';
echo '<h4>⚠️ Your Current Model: <code>' . (get_config('local_ai_quiz_generator', 'model') ?: 'Not set') . '</code></h4>';

$currentModel = get_config('local_ai_quiz_generator', 'model');
if (stripos($currentModel, 'llama3.1') !== false) {
    echo '<p><strong>llama3.1</strong> is a large model (4.7 GB) and may be slow without a GPU.</p>';
    echo '<p><strong>Recommendation:</strong> Switch to <code>llama3.2</code> or <code>llama3.2:1b</code> for faster generation.</p>';
    echo '<p>Use the "Use This" button in the table above to switch models.</p>';
}
echo '</div>';

echo '<div class="mt-3">';
echo '<a href="test_ollama_generation.php" class="btn btn-primary">Test Current Model</a> ';
echo '<a href="index.php" class="btn btn-success">Generate Questions</a> ';
echo '<a href="debug_ollama.php" class="btn btn-secondary">Connection Debug</a>';
echo '</div>';

echo $OUTPUT->footer();
