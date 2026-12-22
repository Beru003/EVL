// Match the same visible text across PDF text runs and presentation text nodes.
const normalized = (value) => String(value).normalize('NFKC').toLocaleLowerCase('id').replace(/[^\p{L}\p{N}]/gu, '');

const validCard = (value) => {
    const digits = value.replace(/\D/g, '');
    if (digits.length < 13 || digits.length > 19 || /^(\d)\1+$/.test(digits) || !/^(?:[456]|3[47]|2[2-7])/.test(digits)) return false;
    let sum = 0;
    let double = false;
    for (let i = digits.length - 1; i >= 0; i--) {
        let digit = Number(digits[i]);
        if (double) digit = digit * 2 > 9 ? digit * 2 - 9 : digit * 2;
        sum += digit;
        double = !double;
    }
    return sum % 10 === 0;
};

const sensitiveTargets = (text) => {
    const patterns = [
        /[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/g,
        /(?<![\d+])(?:\d{4}[ -]\d{6}[ -]\d{5}|\d{4}(?:[ -]\d{4}){2,3}(?:[ -]\d{1,3})?|\d{13,19})(?!\d)/g,
        /(?<!\d)[1-9]\d{15}(?!\d)/g,
        /(?<![\d+])(?:\+62|62|0)8\d{8,11}(?!\d)/g,
    ];
    return patterns.flatMap((pattern, index) => [...text.matchAll(pattern)]
        .filter((match) => index !== 1 || validCard(match[0]))
        .map((match) => ({ text: match[0], kind: 'pattern', type: ['email', 'credit_card', 'nik', 'phone'][index] })));
};

export function findHighlights(items, semantic = [], types = []) {
    const map = [];
    let combined = '';
    items.forEach((item, index) => {
        for (let offset = 0; offset < item.length;) {
            const char = String.fromCodePoint(item.codePointAt(offset));
            const clean = normalized(char);
            for (const unit of clean.split('')) {
                combined += unit;
                map.push({ index, offset, end: offset + char.length });
            }
            offset += char.length;
        }
    });
    const targets = [...sensitiveTargets(items.join(' ')).filter((target) => types.includes(target.type)), ...semantic.map((text) => ({ text, kind: 'context' }))];
    const ranges = [];
    let unmatched = false;
    for (const target of targets) {
        const needle = normalized(target.text);
        if (needle.length < 5) continue;
        let at = 0;
        let found = false;
        while ((at = combined.indexOf(needle, at)) !== -1) {
            found = true;
            const pieces = new Map();
            for (const entry of map.slice(at, at + needle.length)) {
                const piece = pieces.get(entry.index) ?? { index: entry.index, start: entry.offset, end: entry.end, kind: target.kind };
                piece.end = entry.end;
                pieces.set(entry.index, piece);
            }
            ranges.push(...pieces.values());
            at += needle.length;
        }
        if (!found && target.kind === 'context') unmatched = true;
    }
    return { ranges, unmatched };
}

export function previewTargets(page) {
    const script = document.querySelector('#result-highlight-targets');
    if (!script) return { semantic: [], types: [] };
    try {
        const data = JSON.parse(script.textContent);
        return { semantic: data.semantic[page] ?? [], types: data.types ?? [] };
    } catch { return { semantic: [], types: [] }; }
}

export function showHighlightWarning(unmatched) {
    const warning = document.querySelector('[data-highlight-warning]');
    if (warning && unmatched) warning.hidden = false;
}

export function addPdfHighlights(wrapper, svg, items, viewport, scale, page, transform) {
    const textItems = items.filter((item) => typeof item.str === 'string');
    const targets = previewTargets(page);
    const { ranges, unmatched } = findHighlights(textItems.map((item) => item.str), targets.semantic, targets.types);
    showHighlightWarning(unmatched);
    const ns = 'http://www.w3.org/2000/svg';
    svg.setAttribute('viewBox', `0 0 ${viewport.width} ${viewport.height}`);
    for (const range of ranges) {
        const item = textItems[range.index];
        const tx = transform(viewport.transform, item.transform);
        const height = Math.hypot(tx[2], tx[3]);
        const angle = Math.atan2(tx[1], tx[0]) * 180 / Math.PI;
        const width = item.width * scale;
        const length = Math.max(1, item.str.length);
        const rect = document.createElementNS(ns, 'rect');
        rect.setAttribute('x', String(width * range.start / length));
        rect.setAttribute('y', String(-height));
        rect.setAttribute('width', String(width * (range.end - range.start) / length));
        rect.setAttribute('height', String(height * 1.12));
        rect.setAttribute('transform', `translate(${tx[4]} ${tx[5]}) rotate(${angle})`);
        rect.setAttribute('class', `preview-highlight-${range.kind}`);
        svg.append(rect);
    }
    wrapper.append(svg);
}

export function addSvgHighlights(wrapper, page) {
    const svg = wrapper.querySelector('svg');
    if (!svg) return;
    const nodes = [];
    const positions = [];
    for (const text of svg.querySelectorAll('text')) {
        const walker = document.createTreeWalker(text, NodeFilter.SHOW_TEXT);
        let offset = 0;
        while (walker.nextNode()) {
            const node = walker.currentNode;
            nodes.push(node);
            positions.push({ text, offset });
            offset += node.textContent.length;
        }
    }
    const targets = previewTargets(page);
    const { ranges, unmatched } = findHighlights(nodes.map((node) => node.textContent), targets.semantic, targets.types);
    showHighlightWarning(unmatched);

    // SVG text nodes do not reliably expose HTML Range rectangles. Measure
    // characters using the SVG text API and project them into the preview.
    const paint = () => {
        wrapper.querySelectorAll('.preview-text-highlight').forEach((element) => element.remove());
        const bounds = wrapper.getBoundingClientRect();
        let painted = 0;
        for (const range of ranges) {
            const { text, offset } = positions[range.index];
            const matrix = text.getScreenCTM();
            if (!matrix || typeof text.getExtentOfChar !== 'function') continue;
            const points = [];
            const end = Math.min(offset + range.end, text.getNumberOfChars());
            for (let i = offset + range.start; i < end; i++) {
                try {
                    const box = text.getExtentOfChar(i);
                    if (!box.width || !box.height) continue;
                    for (const [x, y] of [[box.x, box.y], [box.x + box.width, box.y], [box.x, box.y + box.height], [box.x + box.width, box.y + box.height]]) {
                        points.push(new DOMPoint(x, y).matrixTransform(matrix));
                    }
                } catch {
                    // Some renderers omit non-rendered characters.
                }
            }
            if (!points.length) continue;
            const left = Math.min(...points.map((point) => point.x));
            const right = Math.max(...points.map((point) => point.x));
            const top = Math.min(...points.map((point) => point.y));
            const bottom = Math.max(...points.map((point) => point.y));
            if (right <= left || bottom <= top) continue;
            const highlight = document.createElement('span');
            highlight.className = `preview-text-highlight preview-highlight-${range.kind}`;
            highlight.setAttribute('aria-hidden', 'true');
            Object.assign(highlight.style, { left: `${left - bounds.left}px`, top: `${top - bounds.top}px`, width: `${right - left}px`, height: `${bottom - top}px` });
            wrapper.append(highlight);
            painted++;
        }
        if (ranges.length && !painted) showHighlightWarning(true);
    };
    paint();
    if (ranges.length && typeof ResizeObserver !== 'undefined') {
        const observer = new ResizeObserver(() => {
            if (!wrapper.isConnected) {
                observer.disconnect();
                return;
            }
            paint();
        });
        observer.observe(wrapper);
    }
}
