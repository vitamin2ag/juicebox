# AI Content

Generates the content of a text, textarea, Markdown or Bard field with the [Laravel AI SDK](https://laravel.com/docs/ai-sdk).

The feature exists only while OpenAI has an API key. Without one, or with `enabled` set to `false`, the field settings, the field action and the routes are not there.

## Setup

Set the OpenAI API key, for example in `.env`:

``` bash
OPENAI_API_KEY=...
JUICEBOX_AI_CONTENT_MODEL=gpt-5-mini
```

The feature works with OpenAI only for now; the model is optional. Grant the `use ai content` permission to the roles that may generate content.

## Field settings

The settings of a text, textarea, Markdown and Bard field have an **AI Content** section:

| Setting | Description |
|---|---|
| Generate with AI | Adds the action **Generate with AI** to the field. |
| Instructions | What the AI writes for this field, for example the length and the tone. Optional. |
| Context | What the AI reads: the **Whole entry**, **Selected fields** (their handles), the **Image of the asset** (for a field of an asset blueprint, for example `alt`) or the **Value of this field**. |

The action replaces the value of the field. A text field gets one line, a textarea plain paragraphs, a Markdown field Markdown and a Bard field headings, paragraphs, lists and links. While the AI generates, the field is disabled (`inert`), dimmed with a spinner and shows a progress indicator. The generation goes on when the editor reloads the page: the field stays locked until it finishes and then receives the content. The AI writes in the language of the current site. The context is cut to 20,000 characters.

## Tone

The utility **AI Tone** (Utilities in the control panel) sets the tone of voice of each site, for example the form of address, the voice and words to avoid. Every generation on a site adds that site's tone to its system prompt, after the `instructions` of the config. A site without a tone adds nothing.

The tones are saved in `resources/juicebox/ai-content-tone.yaml`, one key per site handle, so they are part of the project and its git history (change the path with `tone_store`). Statamic adds the permission **Access AI Tone Utility**; grant it to the roles that may edit the tone. An editor sees and changes only the sites the role has access to.

## Route

`POST /cp/ai-content/generate` (`statamic.cp.ai-content.generate`) returns `{ "content": ... }`, or `{ "message": ... }` with the status 409 (the field already generates), 422 or 502. The state of a generation is kept in the cache per user, entry and field: `GET /cp/ai-content/generation` (`statamic.cp.ai-content.generation.show`) returns `idle`, `generating`, `done` (with `content`) or `failed` (with `message`), and `DELETE` on the same URL lets go of a result. Both take `reference` and `path`. All routes need the `use ai content` permission.

## Permissions

| Permission | Allows |
|---|---|
| `use ai content` | Generating content with the field action. |
| `access ai_tone utility` | Editing the tone of the sites the role has access to (added by Statamic for the utility). |

## Configuration

Publish the config file:

``` bash
php artisan vendor:publish --tag=juicebox-ai-content-config
```

| Key | Default | Accepted values |
|---|---|---|
| `enabled` | `true` | `true`, `false` |
| `model` | `''` | An OpenAI model, or empty for the default of the Laravel AI SDK |
| `instructions` | A short system prompt | A string |
| `tone_store` | `resources/juicebox/ai-content-tone.yaml` | A path relative to the base path |

## Environment variables

| Variable | Default | Description |
|---|---|---|
| `JUICEBOX_AI_CONTENT_ENABLED` | `true` | Master toggle for the feature. |
| `JUICEBOX_AI_CONTENT_MODEL` | empty | OpenAI model. |
