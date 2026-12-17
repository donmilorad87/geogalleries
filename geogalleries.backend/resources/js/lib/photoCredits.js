/**
 * Groups a gallery's photo credits: one entry per author + licence, with every photo's source page in order.
 * @param {Array<{images?: Array<{credit?: {author: string, license: string, source: string}|null}>}>} places
 * @returns {Array<{author: string, license: string, sources: string[]}>}
 */
export function photoCredits(places) {
    const groups = new Map();
    for (const place of places) {
        for (const { credit } of place.images ?? []) {
            if (!credit) {
                continue;
            }
            const key = `${credit.author}\u0000${credit.license}`;
            if (!groups.has(key)) {
                groups.set(key, { author: credit.author, license: credit.license, sources: [] });
            }
            groups.get(key).sources.push(credit.source);
        }
    }
    return [...groups.values()];
}
