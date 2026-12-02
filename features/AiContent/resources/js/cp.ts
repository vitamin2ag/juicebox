import { config, fieldActions, toast } from '@statamic/cms/api';
import { publishContextKey } from '@statamic/cms/ui';
import { unref } from 'vue';
import Tone from './pages/Tone.vue';

// What a publish form provides to its fields: the values of the form and what it edits.
type PublishContext = {
    values: unknown;
    reference: unknown;
    site: unknown;
};

// What Statamic passes to a field action of a fieldtype. It has no publish form, so the mixin below collects them.
type Payload = {
    fieldPathPrefix?: string;
    handle: string;
    value: unknown;
    config: Record<string, unknown>;
    update: (value: unknown) => void;
    isReadOnly: boolean;
};

// The props of the component of a field, which is all the mixin reads from a component.
type FieldComponent = {
    $el: unknown;
    $emit: (event: string, value: unknown) => void;
    aiContentPublishContext: PublishContext | null;
    $props?: { config?: Record<string, unknown>; handle?: string; fieldPathPrefix?: string };
};

type Script = { allowed: boolean; url: string; generation: string };

type State = { status: string; content?: unknown; message?: string };

const fieldtypes = ['text', 'textarea', 'bard', 'markdown'];

// The publish forms that are open, with the number of components that use each, the newest last. A stack can open
// a form above another one.
const contexts = new Map<PublishContext, number>();

type Field = { element: HTMLElement; update: (value: unknown) => void };

// Every field with AI that is on the page, by the publish form it is in and its path there: the element that is locked
// while the field generates, and how to give it a value that finished while the page was away. A path alone is not
// enough, because a stack can open a form with the same fields above another one.
const fields = new WeakMap<object, Map<string, Field>>();

// What a field outside of any publish form is kept under.
const outside = {};

const fieldsOf = (context: PublishContext | null | undefined): Map<string, Field> => {
    const key = context ?? outside;

    if (!fields.has(key)) {
        fields.set(key, new Map());
    }

    return fields.get(key) as Map<string, Field>;
};

const styles = `
@keyframes juicebox-ai-content-spin { to { transform: rotate(360deg); } }
[data-ai-content-generating] { position: relative; cursor: progress; }
[data-ai-content-generating] > :not(.juicebox-ai-content-status) { opacity: 0.55; }
.juicebox-ai-content-status {
    position: absolute; z-index: 10; display: flex; align-items: center; justify-content: center; gap: 0.5rem;
    font-size: 0.875rem; pointer-events: none;
}
.juicebox-ai-content-status[data-layout='stacked'] { flex-direction: column; }
.juicebox-ai-content-status::before {
    content: ''; flex: none; width: 1.5rem; height: 1.5rem; border: 0.125rem solid currentColor; border-right-color: transparent;
    border-radius: 50%; animation: juicebox-ai-content-spin 0.8s linear infinite;
}
`;

// Locks the field and shows that it generates: the browser disables everything inside it (`inert`), its content is dimmed, and a spinner with the status sits in its middle. It gives back what unlocks the field again.
const lock = (context: PublishContext | null | undefined, path: string, label: string): (() => void) => {
    const field = fieldsOf(context).get(path)?.element;

    if (!field?.isConnected) {
        return () => {};
    }

    if (!document.getElementById('juicebox-ai-content-styles')) {
        const style = document.head.appendChild(document.createElement('style'));
        style.id = 'juicebox-ai-content-styles';
        style.textContent = styles;
    }

    const status = document.createElement('div');
    status.className = 'juicebox-ai-content-status';
    status.setAttribute('role', 'status');
    status.textContent = label;
    // A field of one line has the text next to the spinner, a bigger one under it.
    // It covers the place where the editor writes, not the toolbar around it.
    const editor =
        ['.ProseMirror', '.cm-editor', '.CodeMirror', '[contenteditable="true"]', 'textarea', 'input']
            .flatMap((selector) => Array.from(field.querySelectorAll<HTMLElement>(selector)))
            .find((element) => element.offsetWidth > 0 && element.offsetHeight > 24) ?? field;
    const box = field.getBoundingClientRect();
    const area = editor.getBoundingClientRect();
    const rem = (pixels: number): string => `${pixels / parseFloat(getComputedStyle(document.documentElement).fontSize)}rem`;
    status.style.top = rem(area.top - box.top);
    status.style.left = rem(area.left - box.left);
    status.style.width = rem(area.width);
    status.style.height = rem(area.height);
    status.dataset.layout = area.height < 64 ? 'inline' : 'stacked';

    field.inert = true;
    field.setAttribute('aria-busy', 'true');
    field.setAttribute('data-ai-content-generating', '');
    field.append(status);

    return () => {
        field.inert = false;
        field.removeAttribute('aria-busy');
        field.removeAttribute('data-ai-content-generating');
        status.remove();
    };
};

// A field of the composition API can have a fragment as its root, so its element is the field around the component.
const wrapperOf = ({ $el }: FieldComponent): HTMLElement | null =>
    ($el instanceof Element ? $el : ($el as Node | null)?.parentElement)?.closest<HTMLElement>('[data-ui-input-group]') ?? null;

const valueAt = (values: unknown, path: string): unknown =>
    path
        .split('.')
        .reduce<unknown>(
            (value, key) => (typeof value === 'object' && value !== null ? (value as Record<string, unknown>)[key] : undefined),
            values,
        );

// The form that holds this value of this field, or else the newest one.
const contextOf = ({ fieldPathPrefix, handle, value }: Payload): PublishContext | undefined => {
    const open = [...contexts.keys()].reverse();

    return open.find((context) => valueAt(unref(context.values), fieldPathPrefix || handle) === value) ?? open[0];
};

const translate = (key: string): string => Statamic.$app.config.globalProperties.__(key) as string;

const headers = (): Record<string, string> => ({ Accept: 'application/json', 'X-CSRF-TOKEN': String(config.get('csrfToken', '')) });

const generationUrl = (script: Script, reference: string, path: string): string =>
    `${script.generation}?${new URLSearchParams({ reference, path })}`;

// The server keeps what a field generated until the page has it, and lets go of it here.
const clear = (script: Script, reference: string, path: string): Promise<unknown> =>
    fetch(generationUrl(script, reference, path), { method: 'DELETE', headers: headers() }).catch(() => {});

const wait = (milliseconds: number): Promise<void> => new Promise((resolve) => setTimeout(resolve, milliseconds));

// After a reload: keeps the field locked while the server still generates for it, then gives it the content.
const resume = async (script: Script, context: PublishContext | null, reference: string, path: string): Promise<void> => {
    let unlock: (() => void) | undefined;

    while (fieldsOf(context).get(path)?.element.isConnected) {
        const state = await fetch(generationUrl(script, reference, path), { headers: headers() })
            .then((response) => response.json() as Promise<State>)
            .catch((): State => ({ status: 'idle' }));

        if (state.status === 'generating') {
            unlock ??= lock(context, path, translate('Generating…'));
            await wait(2000);
            continue;
        }

        unlock?.();

        if (state.status === 'done') {
            fieldsOf(context).get(path)?.update(state.content);
        }

        if (state.status === 'failed') {
            toast.error(state.message ?? translate('The AI could not generate the content.'), {});
        }

        if (state.status !== 'idle') {
            await clear(script, reference, path);
        }

        return;
    }

    unlock?.();
};

const generate = async (script: Script, fieldtype: string, payload: Payload): Promise<void> => {
    const { handle, value, config: settings, update } = payload;
    const context = contextOf(payload);
    const selected = settings.ai_context_fields;
    const path = payload.fieldPathPrefix || handle;
    const reference = unref(context?.reference) ?? null;
    const unlock = lock(context, path, translate('Generating…'));

    try {
        const response = await fetch(script.url, {
            method: 'POST',
            headers: { ...headers(), 'Content-Type': 'application/json' },
            body: JSON.stringify({
                fieldtype,
                handle,
                path,
                instructions: settings.ai_instructions ?? '',
                context: settings.ai_context ?? 'entry',
                fields: Array.isArray(selected) ? selected : [],
                values: unref(context?.values) ?? {},
                value,
                reference,
                site: unref(context?.site) ?? null,
            }),
        });

        const body = (await response.json().catch(() => ({}))) as { content?: unknown; message?: string };

        // The server holds the state of a generation for a page that reloads, so a finished one is let go of here.
        if (response.status !== 409) {
            await clear(script, String(reference ?? ''), path);
        }

        if (!response.ok) {
            toast.error(body.message ?? translate('The AI could not generate the content.'), {});
            return;
        }

        update(body.content);
    } catch {
        toast.error(translate('The AI could not generate the content.'), {});
    } finally {
        unlock();
    }
};

Statamic.booting(() => {
    Statamic.$inertia.register('ai-content::Tone', Tone);
});

Statamic.booted(() => {
    const script = config.get('juiceboxAiContent', undefined) as Script | undefined;

    if (!script?.allowed) {
        return;
    }

    // A field action gets no publish form, so every component keeps the one it is in, for as long as it lives.
    Statamic.$app.mixin({
        inject: { aiContentPublishContext: { from: publishContextKey, default: null } },
        mounted(this: FieldComponent) {
            const { config: settings, handle, fieldPathPrefix } = this.$props ?? {};
            const path = fieldPathPrefix || handle;
            const element = wrapperOf(this);

            // The innermost component of a field mounts first, so it is the one that is kept.
            const registry = fieldsOf(this.aiContentPublishContext);

            if (settings?.ai_enabled === true && element && path && !registry.has(path)) {
                registry.set(path, { element, update: (value) => this.$emit('update:value', value) });

                const reference = unref(this.aiContentPublishContext?.reference);

                if (reference !== null && reference !== undefined) {
                    void resume(script, this.aiContentPublishContext, String(reference), path);
                }
            }
        },
        created(this: { aiContentPublishContext: PublishContext | null }) {
            const context = this.aiContentPublishContext;

            if (context) {
                contexts.set(context, (contexts.get(context) ?? 0) + 1);
            }
        },
        beforeUnmount(this: FieldComponent) {
            const { handle, fieldPathPrefix } = this.$props ?? {};
            const path = fieldPathPrefix || handle || '';

            const registry = fieldsOf(this.aiContentPublishContext);

            if (registry.get(path)?.element === wrapperOf(this)) {
                registry.delete(path);
            }

            const context = this.aiContentPublishContext;
            const count = (context && contexts.get(context)) ?? 0;

            if (context && count > 1) {
                contexts.set(context, count - 1);
            } else if (context) {
                contexts.delete(context);
            }
        },
    });

    fieldtypes.forEach((fieldtype) => {
        fieldActions.add(`${fieldtype}-fieldtype`, {
            title: translate('Generate with AI'),
            icon: 'ai-sparks',
            quick: true,
            visible: ({ config: settings, isReadOnly }: Payload) => settings.ai_enabled === true && !isReadOnly,
            // It returns nothing on purpose: Statamic shows the loading state of an action that returns a promise through
            // the form of the field, which a field of the composition API does not have, and it fails without it. The
            // field shows its own progress while it generates.
            run: (payload: Payload) => {
                void generate(script, fieldtype, payload);
            },
        });
    });
});
