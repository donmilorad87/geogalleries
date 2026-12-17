import { test } from 'node:test';
import assert from 'node:assert/strict';
import { photoCredits } from '../../geogalleries.backend/resources/js/lib/photoCredits.js';

const photo = (author, license, source) => ({ credit: { author, license, source } });

test('one line per author and licence, every photo source kept in order', () => {
    const places = [
        { images: [photo('Ana', 'CC BY-SA 4.0', 'https://c/1'), photo('Marko', 'CC BY 2.0', 'https://c/2')] },
        { images: [photo('Ana', 'CC BY-SA 4.0', 'https://c/3'), photo('Ana', 'CC0', 'https://c/4')] },
    ];
    assert.deepEqual(photoCredits(places), [
        { author: 'Ana', license: 'CC BY-SA 4.0', sources: ['https://c/1', 'https://c/3'] },
        { author: 'Marko', license: 'CC BY 2.0', sources: ['https://c/2'] },
        { author: 'Ana', license: 'CC0', sources: ['https://c/4'] },
    ]);
});

test('photos without a credit (uploaded by users) are skipped', () => {
    assert.deepEqual(photoCredits([{ images: [{ credit: null }, {}] }, { images: [] }, {}]), []);
});
