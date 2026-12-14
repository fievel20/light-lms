<script lang="ts">
    import { emojiFont, emojiParts } from '@/lib/emoji';

    // A question or an answer whose emojis stay readable on any tile: a
    // black flag on the night tile, a sun on the amber one…
    let { text }: { text: string } = $props();

    const parts = $derived(emojiParts(text));
</script>

<!-- prettier-ignore -->
{#each parts as part, index (index)}{#if part.emoji}<span
            class="mx-[0.05em] inline-block rounded-[0.25em] bg-white px-[0.15em] text-center leading-[1.25] font-normal whitespace-nowrap text-[#0e0926]"
            style:font-family={emojiFont(part.text)}>{part.text}</span
        >{:else}{part.text}{/if}{/each}
