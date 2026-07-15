# Ollama Setup Guide for AI Quiz Generator

This guide will help you configure the AI Quiz Generator plugin to work with Ollama instead of OpenAI.

## Prerequisites

1. **Install Ollama** from https://ollama.ai/download
2. **Pull a model** (recommended: llama3.2, llama2, mistral, or phi)
   ```bash
   ollama pull llama3.2
   ```
3. **Start Ollama server**
   ```bash
   ollama serve
   ```

## Configuration Steps

### 1. Access Plugin Settings

Navigate to: **Site Administration → Plugins → Local plugins → AI Quiz Generator**

Or directly: `http://localhost/moodle/admin/settings.php?section=local_ai_quiz_generator`

### 2. Configure Ollama Settings

Update the following settings:

| Setting | Value | Notes |
|---------|-------|-------|
| **API Provider** | OpenAI | Keep as-is (plugin now auto-detects Ollama) |
| **API Key** | `ollama` or leave blank | Ollama doesn't require authentication |
| **Model** | `llama3.2` | Use your installed model name |
| **API Endpoint** | `http://localhost:11434/api/chat` | Ollama's default endpoint |
| **Temperature** | `0.7` | Adjust creativity (0.0-1.0) |
| **Max Tokens** | `4096` | Not used by Ollama but keep it set |

### 3. Verify Configuration

1. Navigate to: `http://localhost/moodle/local/ai_quiz_generator/debug_ollama.php`
2. Click **"Test Ollama Connection"**
3. You should see a successful response

### 4. Test Question Generation

1. Navigate to: `http://localhost/moodle/local/ai_quiz_generator/test_ollama_generation.php`
2. This will attempt to generate 2 sample questions
3. If successful, you'll see the generated questions displayed

### 5. Use the Plugin

1. Go to: `http://localhost/moodle/local/ai_quiz_generator/index.php`
2. Select a course and question category
3. Configure question parameters
4. Click **"Generate Questions"**
5. Review and approve generated questions
6. Import them into the Question Bank

## Troubleshooting

### Issue: Empty page or blank screen

**Cause:** PHP errors are not being displayed

**Solution:**
1. Check PHP error logs in XAMPP (`xampp/apache/logs/error.log`)
2. The plugin now has error display enabled in `index.php`
3. Use the debug scripts to isolate the issue

### Issue: "cURL error: Connection refused"

**Cause:** Ollama is not running

**Solution:**
1. Start Ollama: `ollama serve`
2. Verify it's running on port 11434
3. Test: `curl http://localhost:11434/api/tags`

### Issue: "Model not found"

**Cause:** The specified model is not installed

**Solution:**
1. List available models: `ollama list`
2. Pull the model: `ollama pull llama3.2`
3. Update plugin settings with the correct model name

### Issue: API returns error or empty response

**Cause:** Incorrect API endpoint format

**Solution:**
- Ensure endpoint is exactly: `http://localhost:11434/api/chat`
- Not `/v1/chat/completions` (OpenAI format)
- Not `/generate` (Ollama's old format)

### Issue: Questions are malformed or invalid JSON

**Cause:** Model is not following the JSON structure requirements

**Solution:**
1. Use a more capable model (llama3.2 or mistral recommended)
2. Reduce the number of questions generated at once
3. Increase temperature for more creativity (or decrease if too creative)
4. Check the model's context window size

### Issue: Slow generation (>60 seconds)

**Cause:** Model is too large for your hardware

**Solution:**
1. Use a smaller model (e.g., `phi` or `llama3.2:1b`)
2. Reduce the number of questions
3. Disable "Use Course Content" to reduce prompt size
4. Increase the timeout in `ai_provider.php` (currently 120 seconds)

## Recommended Models

| Model | Size | Speed | Quality | Recommended For |
|-------|------|-------|---------|-----------------|
| **llama3.2:1b** | 1.3 GB | Very Fast | Good | Testing, low-end hardware |
| **llama3.2** | 2.0 GB | Fast | Very Good | Most users |
| **mistral** | 4.1 GB | Medium | Excellent | Better quality questions |
| **llama2** | 3.8 GB | Medium | Good | General use |
| **phi** | 1.6 GB | Fast | Good | Quick generation |

## Debug Scripts

The plugin includes several debug/test scripts:

1. **debug_ollama.php** - Test connection and view configuration
2. **test_ollama_generation.php** - Test question generation with detailed output
3. **test_questionbank.php** - Verify Question Bank API is working
4. **test_create_question.php** - Test creating questions in Question Bank

## Performance Tips

1. **Reduce prompt size**: Disable "Use Course Content" for faster generation
2. **Smaller batches**: Generate 5 questions at a time instead of 20
3. **Use GPU**: If available, Ollama will automatically use it
4. **Preload model**: Run `ollama run llama3.2` once to load model into memory

## API Format Differences

The plugin now automatically detects and handles both OpenAI and Ollama response formats:

### OpenAI Response Format:
```json
{
  "choices": [
    {
      "message": {
        "content": "..."
      }
    }
  ]
}
```

### Ollama Response Format:
```json
{
  "message": {
    "content": "..."
  }
}
```

Or:

```json
{
  "response": "..."
}
```

The `ai_provider.php` now checks all three formats automatically.

## Support

If you continue to experience issues:

1. Run the debug scripts and save the output
2. Check XAMPP error logs
3. Verify Ollama is responding: `curl http://localhost:11434/api/tags`
4. Test with a simple prompt: `ollama run llama3.2 "Say hello"`

## Files Modified for Ollama Support

- `classes/service/ai_provider.php` - Added Ollama API format detection and support
- `index.php` - Enabled error display for debugging
- `debug_ollama.php` - New connection testing tool
- `test_ollama_generation.php` - New generation testing tool
- `OLLAMA_SETUP.md` - This guide
