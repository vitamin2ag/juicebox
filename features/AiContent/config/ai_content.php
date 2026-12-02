<?php

declare(strict_types=1);

return [

    /*
    |----------------------------------------------------------------------
    | Enable AI Content
    |----------------------------------------------------------------------
    |
    | Master switch for the AI Content feature. The feature also switches
    | itself off while OpenAI has no API key (OPENAI_API_KEY) in config/ai.php.
    |
    | Accepted values: true, false
    |
    */

    'enabled' => env('JUICEBOX_AI_CONTENT_ENABLED', true),

    /*
    |----------------------------------------------------------------------
    | Model
    |----------------------------------------------------------------------
    |
    | The OpenAI model. Leave it empty to use the default model of the
    | Laravel AI SDK.
    |
    | Accepted values: a model name, an empty string
    |
    */

    'model' => env('JUICEBOX_AI_CONTENT_MODEL', ''),

    /*
    |----------------------------------------------------------------------
    | Instructions
    |----------------------------------------------------------------------
    |
    | The system prompt every generation starts with. The instructions of
    | the field and the format of its fieldtype are added to it.
    |
    | Accepted values: a string
    |
    */

    'instructions' => 'You write content for a website. Return only the content itself, without an introduction, a comment or quotation marks around it.',

    /*
    |----------------------------------------------------------------------
    | Tone store
    |----------------------------------------------------------------------
    |
    | The YAML file, relative to the base path, that holds the tone of voice
    | of each site. Editors change it in the AI Tone utility of the control
    | panel; every generation of a site follows its tone.
    |
    | Accepted values: a path
    |
    */

    'tone_store' => 'resources/juicebox/ai-content-tone.yaml',

];
