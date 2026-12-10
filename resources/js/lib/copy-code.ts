/**
 * A "Copier" button on each code block of rendered Markdown (```…```), so
 * a learner copies a command or a snippet without selecting it by hand.
 * Used with {@attach copyCode} on the element holding the {@html …}; the
 * content may change (editor preview): new blocks get their button too.
 */
export function copyCode(node: HTMLElement): () => void {
    const addButtons = () => {
        for (const pre of node.querySelectorAll('pre')) {
            if (!pre.querySelector(':scope > .copy-code')) {
                pre.prepend(button(pre));
            }
        }
    };

    addButtons();

    const observer = new MutationObserver(addButtons);
    observer.observe(node, { childList: true, subtree: true });

    return () => observer.disconnect();
}

function button(pre: HTMLPreElement): HTMLButtonElement {
    const copy = document.createElement('button');
    copy.type = 'button';
    copy.className = 'copy-code';
    copy.textContent = 'Copier';
    copy.setAttribute('aria-label', 'Copier le code');

    let timer: ReturnType<typeof setTimeout> | undefined;

    copy.addEventListener('click', async () => {
        // The code only: Markdown ends it with a line break.
        const text = (pre.querySelector('code') ?? pre).textContent ?? '';
        const done = await writeText(text.replace(/\n$/, ''));

        copy.textContent = done ? 'Copié ✓' : 'Échec';
        copy.dataset.copied = String(done);
        clearTimeout(timer);
        timer = setTimeout(() => {
            copy.textContent = 'Copier';
            delete copy.dataset.copied;
        }, 2000);
    });

    return copy;
}

async function writeText(text: string): Promise<boolean> {
    try {
        await navigator.clipboard.writeText(text);

        return true;
    } catch {
        // Older browsers, or a page served without HTTPS.
        const area = document.createElement('textarea');
        area.value = text;
        area.setAttribute('readonly', '');
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.append(area);
        area.select();

        try {
            return document.execCommand('copy');
        } finally {
            area.remove();
        }
    }
}
