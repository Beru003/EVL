import test from 'node:test';
import assert from 'node:assert/strict';
import { findHighlights } from '../../resources/js/document-highlights.js';

test('matches meaning-based passages across text runs', () => {
    const { ranges, unmatched } = findHighlights(['Nomor rekening', 'pelanggan tercatat'], ['Nomor rekening pelanggan tercatat']);
    assert.equal(unmatched, false);
    assert.deepEqual(ranges.map(({ index, kind }) => [index, kind]), [[0, 'context'], [1, 'context']]);
});

test('only marks sensitive types present in the evaluation', () => {
    const items = ['NIK 3201012301010001 dan email demo@example.com'];
    const { ranges } = findHighlights(items, [], ['email']);
    assert.equal(ranges.length, 1);
    assert.equal(items[0].slice(ranges[0].start, ranges[0].end), 'demo@example.com');
});

test('reports semantic text that cannot be located', () => {
    assert.equal(findHighlights(['Isi dokumen'], ['Kalimat lain yang tidak tersedia']).unmatched, true);
});
