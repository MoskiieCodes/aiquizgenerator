<?php

namespace local_ai_quiz_generator\service;

defined('MOODLE_INTERNAL') || die();

/**
 * AI Provider service — handles communication with LLM APIs
 * to generate quiz questions.
 */
class ai_provider {

    /**
     * Generate questions using the configured AI provider.
     *
     * @param int $count Number of questions to generate.
     * @param array $questiontypes Array of question types to generate.
     * @param string $topic The topic/subject for question generation.
     * @param string $difficulty Difficulty level (easy, medium, hard).
     * @param string $coursecontent Extracted course content for context.
     * @return array Array of generated questions.
     */
    public static function generate_questions(
        int $count,
        array $questiontypes,
        string $topic = '',
        string $difficulty = 'medium',
        string $coursecontent = ''
    ): array {

        $apikey = get_config('local_ai_quiz_generator', 'apikey');

        if (empty($apikey)) {
            throw new \moodle_exception(
                'error_no_apikey',
                'local_ai_quiz_generator',
                '',
                null,
                'API key not configured. Go to Site Administration > Plugins > Local > AI Quiz Generator.'
            );
        }

        $prompt = self::build_prompt($count, $questiontypes, $topic, $difficulty, $coursecontent);
        $response = self::call_api($prompt);
        $questions = self::parse_response($response, $questiontypes);

        return $questions;
    }

    /**
     * Build the system and user prompts for the AI.
     *
     * @param int $count
     * @param array $questiontypes
     * @param string $topic
     * @param string $difficulty
     * @param string $coursecontent
     * @return array ['system' => string, 'user' => string]
     */
    private static function build_prompt(
        int $count,
        array $questiontypes,
        string $topic,
        string $difficulty,
        string $coursecontent = ''
    ): array {

        $typedescriptions = [];

        foreach ($questiontypes as $type) {
            switch ($type) {
                case 'multichoice':
                    $typedescriptions[] = 'Multiple Choice (4 options, 1 correct)';
                    break;
                case 'truefalse':
                    $typedescriptions[] = 'True/False';
                    break;
                case 'shortanswer':
                    $typedescriptions[] = 'Short Answer (1-3 word answer)';
                    break;
                case 'essay':
                    $typedescriptions[] = 'Essay (open-ended)';
                    break;
            }
        }

        $typesinstructions = implode(', ', $typedescriptions);

        $system = <<<PROMPT
You are an expert educational question generator for a Learning Management System.
You generate quiz questions in strict JSON format. Always respond with valid JSON only — no markdown, no explanation, no code fences.

Output format: a JSON array of question objects. Each object must have:
- "questiontype": one of "multichoice", "truefalse", "shortanswer", "essay"
- "questiontext": the question text (clear, unambiguous, educational)
- "answerdata": structured answer data depending on the type

Answer data formats by type:
- multichoice: {"answers": ["option1", "option2", "option3", "option4"], "correct": 0}
  (correct is the zero-based index of the correct answer)
- truefalse: {"correct": true} or {"correct": false}
- shortanswer: {"answer": "the correct short answer"}
- essay: {"instructions": "grading guidance for the instructor"}

Rules:
- Generate exactly the requested number of questions.
- Distribute question types roughly evenly among the requested types.
- Questions must be factually accurate and appropriate for the specified difficulty level.
- For multichoice, all 4 options must be plausible. The correct answer must be unambiguously correct.
- For shortanswer, the answer should be 1-3 words.
- Vary question phrasing — don't start every question the same way.
- When course content is provided, base ALL questions on that content. Questions should test comprehension of the material provided.
- Do NOT ask questions about information that is not covered in the provided course content.
PROMPT;

        $topicinstruction = !empty($topic)
            ? "Topic/Subject: {$topic}"
            : "Topic: General knowledge";

        // Build course content section for the prompt.
        $contentblock = '';
        if (!empty($coursecontent)) {
            $contentblock = <<<CONTENT

--- COURSE CONTENT (base your questions on this material) ---
{$coursecontent}
--- END OF COURSE CONTENT ---

IMPORTANT: Generate questions that specifically test understanding of the course content above. Every question must be answerable from the provided material.
CONTENT;
        }

        $user = <<<PROMPT
Generate exactly {$count} quiz questions with these parameters:
- {$topicinstruction}
- Difficulty: {$difficulty}
- Question types to use: {$typesinstructions}
- Distribute types evenly across the {$count} questions.
{$contentblock}

Respond with only the JSON array.
PROMPT;

        return [
            'system' => $system,
            'user' => $user,
        ];
    }

    /**
     * Call the AI API.
     *
     * @param array $prompt ['system' => string, 'user' => string]
     * @return string Raw response content.
     */
    private static function call_api(array $prompt): string {

        $apikey = get_config('local_ai_quiz_generator', 'apikey');
        $model = get_config('local_ai_quiz_generator', 'model') ?: 'gpt-4o-mini';
        $endpoint = get_config('local_ai_quiz_generator', 'apiendpoint')
            ?: 'https://api.openai.com/v1/chat/completions';
        $temperature = (float) (get_config('local_ai_quiz_generator', 'temperature') ?: '0.7');
        $maxtokens = (int) (get_config('local_ai_quiz_generator', 'maxtokens') ?: 4096);

        $payload = [
            'model' => $model,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => $prompt['system'],
                ],
                [
                    'role' => 'user',
                    'content' => $prompt['user'],
                ],
            ],
            'temperature' => $temperature,
            'max_tokens' => $maxtokens,
        ];

        $ch = curl_init($endpoint);

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apikey,
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 120,
        ]);

        $result = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        curl_close($ch);

        if ($error) {
            throw new \moodle_exception(
                'error_api_connection',
                'local_ai_quiz_generator',
                '',
                null,
                'cURL error: ' . $error
            );
        }

        if ($httpcode !== 200) {
            $decoded = json_decode($result, true);
            $errormsg = $decoded['error']['message'] ?? "HTTP {$httpcode}";

            throw new \moodle_exception(
                'error_api_response',
                'local_ai_quiz_generator',
                '',
                null,
                'API error: ' . $errormsg
            );
        }

        $decoded = json_decode($result, true);

        if (empty($decoded['choices'][0]['message']['content'])) {
            throw new \moodle_exception(
                'error_api_empty',
                'local_ai_quiz_generator',
                '',
                null,
                'AI returned an empty response.'
            );
        }

        return $decoded['choices'][0]['message']['content'];
    }

    /**
     * Parse the AI JSON response into our question format.
     *
     * @param string $response Raw AI response.
     * @param array $questiontypes Allowed question types.
     * @return array Parsed questions.
     */
    private static function parse_response(string $response, array $questiontypes): array {

        // Strip markdown code fences if the AI included them despite instructions.
        $response = trim($response);
        $response = preg_replace('/^```(?:json)?\s*/i', '', $response);
        $response = preg_replace('/\s*```$/i', '', $response);

        $questions = json_decode($response, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \moodle_exception(
                'error_parse',
                'local_ai_quiz_generator',
                '',
                null,
                'Failed to parse AI response as JSON: ' . json_last_error_msg()
            );
        }

        if (!is_array($questions)) {
            throw new \moodle_exception(
                'error_parse',
                'local_ai_quiz_generator',
                '',
                null,
                'AI response is not a JSON array.'
            );
        }

        // Validate each question structure.
        $valid = [];

        foreach ($questions as $q) {

            if (
                empty($q['questiontype']) ||
                empty($q['questiontext']) ||
                !isset($q['answerdata'])
            ) {
                continue; // Skip malformed entries.
            }

            if (!in_array($q['questiontype'], $questiontypes)) {
                continue; // Skip types not requested.
            }

            // Type-specific validation.
            $answerdata = $q['answerdata'];

            switch ($q['questiontype']) {
                case 'multichoice':
                    if (
                        empty($answerdata['answers']) ||
                        !is_array($answerdata['answers']) ||
                        count($answerdata['answers']) < 2 ||
                        !isset($answerdata['correct']) ||
                        !is_int($answerdata['correct']) ||
                        $answerdata['correct'] < 0 ||
                        $answerdata['correct'] >= count($answerdata['answers'])
                    ) {
                        continue 2;
                    }
                    break;

                case 'truefalse':
                    if (!isset($answerdata['correct']) || !is_bool($answerdata['correct'])) {
                        continue 2;
                    }
                    break;

                case 'shortanswer':
                    if (empty($answerdata['answer'])) {
                        continue 2;
                    }
                    break;

                case 'essay':
                    // Essay is valid with or without instructions.
                    if (!isset($answerdata['instructions'])) {
                        $q['answerdata']['instructions'] = '';
                    }
                    break;
            }

            $valid[] = [
                'questiontype' => $q['questiontype'],
                'questiontext' => $q['questiontext'],
                'answerdata' => $q['answerdata'],
            ];
        }

        if (empty($valid)) {
            throw new \moodle_exception(
                'error_no_valid_questions',
                'local_ai_quiz_generator',
                '',
                null,
                'AI generated no valid questions. Raw response: ' . substr($response, 0, 500)
            );
        }

        return $valid;
    }
}
