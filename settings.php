<?php

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {

    $settings = new admin_settingpage(
        'local_ai_quiz_generator',
        get_string('pluginname', 'local_ai_quiz_generator')
    );

    // AI Provider selection.
    $settings->add(new admin_setting_configselect(
        'local_ai_quiz_generator/aiprovider',
        'AI Provider',
        'Select the AI provider to use for question generation.',
        'openai',
        [
            'openai' => 'OpenAI',
        ]
    ));

    // API Key.
    $settings->add(new admin_setting_configpasswordunmask(
        'local_ai_quiz_generator/apikey',
        'API Key',
        'Your AI provider API key. For OpenAI, get this from platform.openai.com.',
        ''
    ));

    // Model.
    $settings->add(new admin_setting_configtext(
        'local_ai_quiz_generator/model',
        'Model',
        'The AI model to use for generation. Default: gpt-4o-mini',
        'gpt-4o-mini'
    ));

    // API Endpoint (allows custom/self-hosted endpoints).
    $settings->add(new admin_setting_configtext(
        'local_ai_quiz_generator/apiendpoint',
        'API Endpoint',
        'The API endpoint URL. Default is OpenAI. Change for Azure OpenAI or compatible APIs.',
        'https://api.openai.com/v1/chat/completions'
    ));

    // Temperature.
    $settings->add(new admin_setting_configtext(
        'local_ai_quiz_generator/temperature',
        'Temperature',
        'Controls randomness. Lower values (0.3) = more focused, higher (1.0) = more creative. Range: 0.0 - 2.0',
        '0.7'
    ));

    // Max tokens.
    $settings->add(new admin_setting_configtext(
        'local_ai_quiz_generator/maxtokens',
        'Max Tokens',
        'Maximum tokens in the AI response. Higher values allow more questions but cost more.',
        '4096'
    ));

    $ADMIN->add('localplugins', $settings);
}
