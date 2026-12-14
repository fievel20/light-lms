<script lang="ts">
    import { emojiFont } from '@/lib/emoji';
    import type { DrawnEmojis } from '@/lib/express';
    import { cn } from '@/lib/utils';

    // A text drawn by the server, shown at a fixed scale so that every text
    // has the same size (the images are as wide as their text). The server
    // has no colour emojis: it leaves their place blank, and the device
    // draws its own there.
    let {
        src,
        emojis = null,
        scale,
        class: className = '',
    }: {
        src: string;
        emojis?: DrawnEmojis | null;
        scale: number;
        class?: string;
    } = $props();

    let width: number | null = $state(null);
</script>

{#if emojis}
    <svg
        viewBox={`0 0 ${emojis.width} ${emojis.height}`}
        class={cn('block h-auto max-w-full', className)}
        style:width={`${emojis.width * scale}px`}
        aria-hidden="true"
    >
        <image href={src} width={emojis.width} height={emojis.height} />
        {#each emojis.items as item, index (index)}
            <!-- White backing: a black flag shows on the night tile too. -->
            <rect
                x={item.x + emojis.size * 0.05}
                y={item.y - emojis.size * 0.97}
                width={emojis.box - emojis.size * 0.1}
                height={emojis.size * 1.25}
                rx={emojis.size * 0.25}
                fill="#ffffff"
            />
            <text
                x={item.x + emojis.box / 2}
                y={item.y}
                text-anchor="middle"
                font-size={emojis.size}
                font-family={emojiFont(item.emoji)}
                fill="#0e0926">{item.emoji}</text
            >
        {/each}
    </svg>
{:else}
    <img
        {src}
        alt=""
        draggable="false"
        class={cn(
            'h-auto max-w-full',
            width === null && 'opacity-0',
            className,
        )}
        style:width={width === null ? undefined : `${width * scale}px`}
        onload={(event) =>
            (width = (event.currentTarget as HTMLImageElement).naturalWidth)}
    />
{/if}
