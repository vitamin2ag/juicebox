// Statamic offers no API to open a publish form at a field, so this reads the markup of its forms: the label of a field
// points to `field_<container>_<handle>`, a tab panel to the id of its tab, and Bard renders a link as `<a href>`. Any
// step that finds nothing leaves the form as it opened.

export interface LinkTarget {
    container: string;
    tab: string | null;
    field: string;
    url: string;
}

const pulse: Keyframe[] = [{ boxShadow: '0 0 0 4px rgb(245 158 11 / 0.7)' }, { boxShadow: '0 0 0 4px rgb(245 158 11 / 0)' }];
const glow: Keyframe[] = [{ backgroundColor: 'rgb(245 158 11 / 0.45)' }, { backgroundColor: 'rgb(245 158 11 / 0)' }];

export async function revealLink(target: LinkTarget, signal: AbortSignal): Promise<void> {
    const labels = `label[for^="field_${target.container}_"]`;

    if ((await waitFor(() => document.querySelector(labels), signal)) === null) {
        return;
    }

    if (target.tab !== null) {
        openTab(labels, target.tab);
    }

    const label = `label[for="field_${target.container}_${target.field}"]`;
    const field = await waitFor(() => document.querySelector(label)?.closest<HTMLElement>('[data-ui-input-group]') ?? null, signal);

    if (field === null) {
        return;
    }

    const found = await waitFor(() => findLink(field, target.url), signal, 2000);

    if (found !== null) {
        expandSets(found, field);
    }

    const link = found === null ? null : await waitFor(() => (found.checkVisibility() ? found : null), signal, 2000);

    (link ?? field).scrollIntoView({ block: 'center' });
    field.animate(pulse, { duration: 900, iterations: 3 });

    if (link !== null) {
        link.animate(glow, { duration: 900, iterations: 3 });
        select(link, target.url);
    }
}

// The tab trigger shares its id with the open panel's `aria-labelledby`, apart from the tab handle at its end. A trigger
// opens its tab on Enter. Fields in the sidebar are in no panel.
function openTab(labels: string, tab: string): void {
    const tabPanel = Array.from(document.querySelectorAll(labels))
        .map((label) => label.closest('[role="tabpanel"]'))
        .find((panel) => panel !== null);
    const labelledBy = tabPanel?.getAttribute('aria-labelledby') ?? '';
    const trigger = labelledBy === '' ? null : document.getElementById(labelledBy.replace(/-trigger-.*$/, `-trigger-${tab}`));

    if (trigger !== null && trigger.getAttribute('data-state') !== 'active') {
        trigger.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true }));
    }
}

// A link is stored as typed: an entry or asset reference with Bard's `statamic://` prefix, and a path that the check
// made a URL on the domain of its site.
function storedForms(url: string): string[] {
    const forms = [url, `statamic://${url}`];

    if (URL.canParse(url) && /^https?:/.test(url)) {
        const { pathname, search, hash } = new URL(url);
        forms.push(`${pathname}${search}${hash}`);
    }

    return forms;
}

function findLink(field: HTMLElement, url: string): HTMLElement | null {
    const forms = storedForms(url);
    const anchor = Array.from(field.querySelectorAll<HTMLAnchorElement>('a[href]')).find((a) =>
        forms.includes(a.getAttribute('href') ?? ''),
    );
    const input = Array.from(field.querySelectorAll<HTMLInputElement | HTMLTextAreaElement>('input, textarea')).find(
        (element) => element.value.includes(url) || forms.includes(element.value),
    );

    return anchor ?? input ?? null;
}

// A collapsed Replicator or Bard set keeps its fields in the page, hidden with `display: none` next to the header whose
// button expands it. Expanding changes no value.
function expandSets(link: HTMLElement, field: HTMLElement): void {
    for (let element = link.parentElement; element !== null && element !== field; element = element.parentElement) {
        if (element.style.display === 'none') {
            element.parentElement?.querySelector<HTMLElement>(':scope > header > button.show-focus-within_target')?.click();
        }
    }
}

// Selects the link as the editor would, so Bard shows its toolbar for it. A selection changes no value.
function select(link: HTMLElement, url: string): void {
    if (link instanceof HTMLInputElement || link instanceof HTMLTextAreaElement) {
        const start = Math.max(link.value.indexOf(url), 0);
        link.focus({ preventScroll: true });
        link.setSelectionRange(start, link.value.includes(url) ? start + url.length : link.value.length);

        return;
    }

    link.closest<HTMLElement>('[contenteditable="true"]')?.focus({ preventScroll: true });
    const range = document.createRange();
    range.selectNodeContents(link);
    window.getSelection()?.removeAllRanges();
    window.getSelection()?.addRange(range);
}

function waitFor<T>(find: () => T | null, signal: AbortSignal, timeout = 10000): Promise<T | null> {
    return new Promise((resolve) => {
        const observer = new MutationObserver(check);
        const timer = setTimeout(() => finish(null), timeout);
        const abort = (): void => finish(null);

        function finish(found: T | null): void {
            observer.disconnect();
            clearTimeout(timer);
            signal.removeEventListener('abort', abort);
            resolve(found);
        }

        function check(): void {
            const found = find();

            if (found !== null) {
                finish(found);
            }
        }

        if (signal.aborted) {
            finish(null);

            return;
        }

        signal.addEventListener('abort', abort);
        observer.observe(document.body, { childList: true, subtree: true, attributes: true });
        check();
    });
}
