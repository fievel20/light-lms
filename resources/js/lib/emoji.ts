const SYMBOL =
    '(?:[\\u{1F000}-\\u{1FAFF}\\u231A\\u231B\\u2328\\u23CF\\u23E9-\\u23F3\\u23F8-\\u23FA\\u2600-\\u27BF\\u2B05-\\u2B07\\u2B1B\\u2B1C\\u2B50\\u2B55]' +
    '|[\\u00A9\\u00AE\\u203C-\\u3299](?=\\uFE0F))' +
    '[\\uFE0E\\uFE0F]?[\\u{1F3FB}-\\u{1F3FF}]?[\\u{E0020}-\\u{E007F}]*';

/**
 * One emoji as read, whatever it is made of: a flag, a digit in a box, a
 * symbol with its skin tone, several joined into one. Same rule as the
 * server's (EmojiImages::PATTERN).
 */
const EMOJI = new RegExp(
    `([\\u{1F1E6}-\\u{1F1FF}]{2}|[0-9#*]\\uFE0F?\\u20E3|${SYMBOL}(?:\\u200D${SYMBOL})*)`,
    'u',
);

/** A text cut into plain parts and emojis. */
export function emojiParts(text: string): { text: string; emoji: boolean }[] {
    // Split on a capturing group: the emojis are the odd items.
    return text
        .split(EMOJI)
        .map((part, index) => ({ text: part, emoji: index % 2 === 1 }))
        .filter((part) => part.text !== '');
}

/** The name of an emoji's image on the server (EmojiImages::key). */
export function emojiKey(emoji: string): string {
    return Array.from(emoji)
        .map((character) => character.codePointAt(0)!.toString(16))
        .filter((code) => code !== 'fe0e' && code !== 'fe0f')
        .join('-');
}
