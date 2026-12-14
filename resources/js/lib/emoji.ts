const SYMBOL =
    '(?:[\\u{1F000}-\\u{1FAFF}\\u231A\\u231B\\u2328\\u23CF\\u23E9-\\u23F3\\u23F8-\\u23FA\\u2600-\\u27BF\\u2B05-\\u2B07\\u2B1B\\u2B1C\\u2B50\\u2B55]' +
    '|[\\u00A9\\u00AE\\u203C-\\u3299](?=\\uFE0F))' +
    '[\\uFE0E\\uFE0F]?[\\u{1F3FB}-\\u{1F3FF}]?[\\u{E0020}-\\u{E007F}]*';

/**
 * One emoji as read, whatever it is made of: a flag, a digit in a box, a
 * symbol with its skin tone, several joined into one. Same rule as the
 * server's (TextImage::EMOJI).
 */
const EMOJI = new RegExp(
    `([\\u{1F1E6}-\\u{1F1FF}]{2}|[0-9#*]\\uFE0F?\\u20E3|${SYMBOL}(?:\\u200D${SYMBOL})*)`,
    'u',
);

/** The emoji fonts of Apple, Windows and Android, before any text font. */
const DEVICE_FONTS =
    "'Apple Color Emoji', 'Segoe UI Emoji', 'Noto Color Emoji', sans-serif";

/** Two letters (France…), or a black flag and its tags (England…). */
const COUNTRY_FLAG =
    /^(?:[\u{1F1E6}-\u{1F1FF}]{2}|\u{1F3F4}[\u{E0020}-\u{E007F}]+)$/u;

/**
 * The fonts that draw an emoji: the device's, except for the country flags
 * Windows does not have (font in app.css).
 */
export function emojiFont(emoji: string): string {
    return COUNTRY_FLAG.test(emoji)
        ? `'Twemoji All Flags', ${DEVICE_FONTS}`
        : DEVICE_FONTS;
}

/** A text cut into plain parts and emojis. */
export function emojiParts(text: string): { text: string; emoji: boolean }[] {
    // Split on a capturing group: the emojis are the odd items.
    return text
        .split(EMOJI)
        .map((part, index) => ({ text: part, emoji: index % 2 === 1 }))
        .filter((part) => part.text !== '');
}
