# AI Quiz Generator for Moodle

Automatically generate quiz questions using AI (OpenAI or Ollama) based on course content or custom topics.

## Features

- 🤖 **AI-Powered**: Uses OpenAI GPT or local Ollama models
- 📚 **Content-Aware**: Extracts course materials to generate relevant questions
- ✅ **Review Workflow**: Review, edit, approve or reject before importing
- 🎯 **4 Question Types**: Multiple Choice, True/False, Short Answer, Essay
- ⚙️ **Configurable**: Difficulty levels, topic focus, question count

## Quick Start

### For OpenAI (Cloud)

1. Get API key from https://platform.openai.com/api-keys
2. Go to: **Site Administration → Plugins → Local → AI Quiz Generator**
3. Enter API key
4. Keep default endpoint: `https://api.openai.com/v1/chat/completions`
5. Model: `gpt-4o-mini` (recommended for cost)

### For Ollama (Local)

1. Install Ollama from https://ollama.ai
2. Pull a model: `ollama pull llama3.2`
3. Start server: `ollama serve`
4. Configure plugin:
   - Endpoint: `http://localhost:11434/api/chat`
   - Model: `llama3.2`
   - API Key: `ollama` (or leave blank)

📖 **Detailed Ollama Setup**: See [OLLAMA_SETUP.md](OLLAMA_SETUP.md)

## Usage Workflow

```
1. GENERATE                2. REVIEW                 3. IMPORT
┌─────────────┐           ┌─────────────┐           ┌─────────────┐
│   index.php │           │  review.php │           │  import.php │
│             │           │             │           │             │
│ • Course    │  ──────>  │ • Approve   │  ──────>  │ • Question  │
│ • Category  │           │ • Edit      │           │   Bank      │
│ • Settings  │           │ • Reject    │           │             │
└─────────────┘           └─────────────┘           └─────────────┘
```

### Step 1: Generate Questions

1. Navigate to the plugin: **Plugins → AI Quiz Generator**
2. Select course and question category
3. Set parameters:
   - Number of questions
   - Question types (check at least one)
   - Difficulty level
   - Optional topic/focus
   - Enable "Use Course Content" to base questions on course materials
4. Click **Generate Questions**

### Step 2: Review Generated Questions

1. Click **Review Generated Questions**
2. For each question:
   - **Approve**: Ready to import
   - **Edit**: Modify question text or answers
   - **Reject**: Discard this question
3. Edit JSON structure if needed (advanced)

### Step 3: Import to Question Bank

1. Navigate to `import.php`
2. Approved questions are imported into selected category
3. Use questions in quizzes like any other Moodle question

## Supported Question Types

| Type | Description | AI Generates |
|------|-------------|--------------|
| **Multiple Choice** | 4 options, 1 correct | Question + 4 plausible options |
| **True/False** | Boolean question | Question + correct answer |
| **Short Answer** | 1-3 word answer | Question + expected answer |
| **Essay** | Open-ended | Question + grading instructions |

## Content Extraction

When "Use Course Content" is enabled, the plugin extracts text from:

- ✅ Section summaries
- ✅ Pages
- ✅ Books (all chapters)
- ✅ Lesson pages
- ✅ Labels (meaningful ones)
- ✅ Glossary entries
- ✅ Wiki pages

Maximum: ~12,000 characters (~3,000 tokens) to manage API costs.

## File Structure

```
local/ai_quiz_generator/
├── classes/
│   ├── service/
│   │   ├── ai_provider.php          # API communication
│   │   ├── question_generator.php   # Generation orchestration
│   │   ├── content_extractor.php    # Course content extraction
│   │   └── questionbank_manager.php # Question Bank import
│   ├── form/
│   │   └── generation_form.php      # Main form
│   └── external/
│       └── get_categories.php       # AJAX endpoint
├── db/
│   ├── install.xml                  # Database schema
│   ├── services.php                 # Web services
│   └── access.php                   # Capabilities
├── lang/en/
│   └── local_ai_quiz_generator.php  # Language strings
├── amd/src/
│   └── category_filter.js           # Dynamic category filtering
├── index.php                        # Main generation form
├── review.php                       # Review interface
├── import.php                       # Import approved questions
├── settings.php                     # Plugin configuration
├── debug_ollama.php                 # Connection testing
├── test_ollama_generation.php       # Generation testing
└── version.php                      # Plugin metadata
```

## Database Tables

### `local_aiqg_requests`
Tracks generation requests.

| Field | Type | Description |
|-------|------|-------------|
| id | int | Primary key |
| userid | int | User who created request |
| courseid | int | Target course |
| categoryid | int | Target question category |
| questioncount | int | Number requested |
| status | char | Request status |
| timecreated | int | Unix timestamp |

### `local_aiqg_questions`
Stores generated questions before import.

| Field | Type | Description |
|-------|------|-------------|
| id | int | Primary key |
| requestid | int | Parent request |
| questiontype | char | Type (multichoice, etc.) |
| questiontext | text | Question content |
| answerdata | text | JSON with answers |
| status | char | pending/approved/rejected |
| imported | int | 0 or 1 |
| timecreated | int | Unix timestamp |

## Configuration Options

Access: **Site Administration → Plugins → Local → AI Quiz Generator**

| Setting | Default | Description |
|---------|---------|-------------|
| **AI Provider** | OpenAI | Currently only OpenAI (Ollama auto-detected) |
| **API Key** | - | Your API key (not needed for Ollama) |
| **Model** | gpt-4o-mini | Model name |
| **API Endpoint** | OpenAI URL | Full API endpoint URL |
| **Temperature** | 0.7 | Creativity (0.0-2.0) |
| **Max Tokens** | 4096 | Response length limit |

## Troubleshooting

### Empty Page / No Questions Generated

**For Ollama users**: See [QUICK_FIX.txt](QUICK_FIX.txt) and [OLLAMA_SETUP.md](OLLAMA_SETUP.md)

**Steps**:
1. Check plugin settings are configured
2. Run `debug_ollama.php` to test connection
3. Run `test_ollama_generation.php` to test generation
4. Check XAMPP error logs: `xampp/apache/logs/error.log`
5. Enable Moodle debugging: **Site Administration → Development → Debugging**

### Common Errors

| Error | Cause | Solution |
|-------|-------|----------|
| "API key not configured" | Missing API key | Set in plugin settings |
| "cURL error: Connection refused" | Ollama not running | Run `ollama serve` |
| "Model not found" | Model not installed | `ollama pull <model>` |
| "Failed to parse JSON" | Model didn't follow format | Use better model or reduce question count |
| "Empty response" | API issue | Check endpoint and model |

### Debug Tools

1. **debug_ollama.php** - Test API connection and view configuration
2. **test_ollama_generation.php** - Test question generation with detailed output
3. **test_questionbank.php** - Verify Question Bank API
4. **test_create_question.php** - Test question creation

## Performance Tips

### For Ollama

- **Use appropriate model size**:
  - Low-end PC: `llama3.2:1b` (1.3 GB)
  - Medium PC: `llama3.2` (2 GB)
  - High-end PC: `mistral` (4.1 GB)
- **Generate in batches**: 3-5 questions at a time
- **Disable course content** for faster generation
- **Use GPU**: Ollama automatically uses GPU if available

### For OpenAI

- **Use gpt-4o-mini** (cheapest, fast, good quality)
- **Monitor costs**: Each generation uses tokens
- **Use course content** sparingly (increases token usage)

## Requirements

- Moodle 4.0 or higher
- PHP 7.4+
- cURL enabled
- For Ollama: Ollama installed locally
- For OpenAI: Valid API key and internet connection

## Capabilities

- `local/ai_quiz_generator:generate` - Generate questions

Assigned to: **Teacher** and **Manager** roles by default.

## Version

- **Version**: 0.1
- **Maturity**: Alpha
- **Release**: 0.1

## License

(Add your license here)

## Credits

Developed for Moodle LMS.

## Support

For issues, questions, or contributions:
- Check troubleshooting docs
- Run debug scripts
- Review error logs

---

**Made with ❤️ for educators**
