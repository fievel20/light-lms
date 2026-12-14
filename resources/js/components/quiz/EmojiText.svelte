<script lang="ts">
    import { SvelteSet } from 'svelte/reactivity';
    import { emojiKey, emojiParts } from '@/lib/emoji';
    import { show } from '@/routes/emoji';

    // A question or an answer whose emojis are the server's images: the same
    // on every device. Their white backing keeps them readable on any tile:
    // a black flag on the night tile, a sun on the amber one…
    let { text }: { text: string } = $props();

    const parts = $derived(emojiParts(text));

    // No image (a very recent emoji): the device's own.
    const missing = new SvelteSet<string>();
</script>

<!-- prettier-ignore -->
{#each parts as part, index (index)}{#if part.emoji}<span
            class="mx-[0.05em] inline-block rounded-[0.25em] bg-white px-[0.15em] text-center align-baseline leading-[1.25] font-normal whitespace-nowrap text-[#0e0926]"
            >{#if missing.has(part.text)}{part.text}{:else}<img
                    src={show(emojiKey(part.text)).url}
                    alt={part.text}
                    draggable="false"
                    class="inline-block size-[1.1em] max-w-none align-[-0.2em]"
                    onerror={() => missing.add(part.text)}
                />{/if}</span
        >{:else}{part.text}{/if}{/each}
