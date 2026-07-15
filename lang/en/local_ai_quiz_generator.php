<?php

$string['pluginname'] = 'AI Quiz Generator';
$string['aiquizgenerator'] = 'AI Quiz Generator';

// Form fields.
$string['topic'] = 'Topic / Focus (optional)';
$string['topic_help'] = 'Optionally narrow the focus of generated questions. When "Use Course Content" is enabled, questions will be based on the course materials. Adding a topic here further focuses the AI on a specific area. Examples: "Chapter 3 - Photosynthesis", "Key vocabulary", "Final exam review".';

// Error messages.
$string['error_no_apikey'] = 'API key not configured. Please ask your administrator to configure the AI Quiz Generator plugin settings.';
$string['error_api_connection'] = 'Could not connect to the AI service. Please try again later.';
$string['error_api_response'] = 'The AI service returned an error. Please try again.';
$string['error_api_empty'] = 'The AI service returned an empty response. Please try again.';
$string['error_parse'] = 'Could not parse the AI response. Please try again.';
$string['error_no_valid_questions'] = 'The AI did not generate any valid questions. Please try again with a different topic or settings.';
