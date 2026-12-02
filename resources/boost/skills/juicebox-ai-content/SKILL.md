---
name: juicebox-ai-content
description: Configure or disable the AI content generation that the vitamin2/juicebox addon adds to text, textarea, Markdown and Bard fields of a Statamic site.
---

# Juicebox AI Content

## When to use this skill

Use this skill when a project that uses `vitamin2/juicebox` needs to set up, change, disable or verify the generation of field content with AI.

## How it works

- The feature uses the Laravel AI SDK (`laravel/ai`). It works with OpenAI only for now and exists only while `ai.providers.openai.key` (`OPENAI_API_KEY`) is set; without one, or with `enabled` set to `false`, it adds no field settings, no field action and no route.
- `model` names the OpenAI model; when empty, the Laravel AI SDK picks its default.
- The settings of a text, textarea, Markdown and Bard field have an **AI Content** section with the keys `ai_enabled`, `ai_instructions` (optional), `ai_context` (`entry`, `fields`, `asset` or `value`) and `ai_context_fields`. They are saved in the blueprint or fieldset YAML of the field.
- With `ai_enabled`, the field has the action **Generate with AI**. It sends the instructions and the context to `POST /cp/ai-content/generate` and replaces the value of the field with the answer; the field is disabled, dimmed with a spinner and shows a progress indicator meanwhile, also after a reload of the page: the state of the generation is kept in the cache (`GET`/`DELETE /cp/ai-content/generation`). A text field gets one line, a textarea plain paragraphs, a Markdown field Markdown and a Bard field ProseMirror content made from HTML.
- The context `asset` attaches the image of the asset that is being edited, read from its storage; it fails for an asset that is not an image.
- The permission `use ai content` is required for the route and for the action. Grant it through roles.
- The utility **AI Tone** saves a tone of voice per site in `resources/juicebox/ai-content-tone.yaml` (one key per site handle). Every generation adds the tone of its site to the system prompt after `instructions`. Statamic's permission `access ai_tone utility` gates it; the editor sees only the sites the role has access to.
- The control panel and the messages are translated into `de`, `de_CH` and `fr`.

## Configure

Publish the config, then edit `config/juicebox/ai_content.php`:

```bash
php artisan vendor:publish --tag=juicebox-ai-content-config
```

| Key | Accepted values |
| --- | --- |
| `enabled` | `true`, `false`. Master switch, also set by the `JUICEBOX_AI_CONTENT_ENABLED` env variable. |
| `model` | An OpenAI model, or `''` for the default of the SDK. Also set by `JUICEBOX_AI_CONTENT_MODEL`. |
| `instructions` | The system prompt every generation starts with. |
| `tone_store` | The YAML file, relative to the base path, with the tone of each site. |
