/* Customer menu search: spelling-tolerant matching for Arabic and English.
 * Pure text helpers — no page, price or cart access.
 */
(function (window) {
    'use strict';

    // Every spelling of a word, and the one form that all of them become.
    const SYNONYMS = {
        'برجر': ['برغر', 'برقر', 'بركر', 'برگر', 'بيرجر', 'بيرغر', 'همبرجر', 'همبرغر', 'هامبرجر', 'هامبرغر', 'burger', 'burgers', 'hamburger'],
        'فرايز': ['بطاطا', 'بطاطس', 'بطاطه', 'فرايس', 'فريز', 'fries', 'fry', 'potato', 'potatoes', 'chips'],
    };

    function normalize(value) {
        return String(value ?? '')
            .toLowerCase()
            .normalize('NFKC')
            .replace(/[\u0610-\u061a\u064b-\u065f\u0670\u06d6-\u06ed\u0640\u200c-\u200f]/g, '')
            .replace(/[أإآٱ]/g, 'ا')
            .replace(/ؤ/g, 'و')
            .replace(/[ئىی]/g, 'ي')
            .replace(/ة/g, 'ه')
            .replace(/ک/g, 'ك')
            .replace(/ء/g, '')
            .replace(/[^\p{L}\p{N}گ]+/gu, ' ')
            .trim();
    }

    const aliases = new Map();
    Object.entries(SYNONYMS).forEach(function ([word, spellings]) {
        const target = normalize(word);
        [word].concat(spellings).forEach(spelling => aliases.set(normalize(spelling), target));
    });

    const withoutArticle = word => word.length > 4 && word.startsWith('ال') ? word.slice(2) : word;

    /** Product text prepared once: the words as written plus their common form. */
    function index(text) {
        const words = normalize(text).split(' ').filter(Boolean);
        const common = words.map(word => aliases.get(withoutArticle(word))).filter(Boolean);
        return ' ' + words.concat(common).join(' ') + ' ';
    }

    /** What one typed word may stand for, including a synonym still being typed. */
    function meanings(word) {
        const bare = withoutArticle(word);
        const found = new Set([word, bare]);
        aliases.forEach(function (target, spelling) {
            if (spelling === bare || (bare.length >= 3 && spelling.startsWith(bare))) found.add(target);
        });
        return Array.from(found);
    }

    function compile(query) {
        const words = normalize(query).split(' ').filter(Boolean).map(meanings);
        return indexed => words.every(options => options.some(option => indexed.includes(option)));
    }

    const cache = new WeakMap();

    /** Filter products by a typed query; an empty query keeps all of them. */
    function filter(products, query) {
        const matches = compile(query);
        return products.filter(function (product) {
            let text = cache.get(product);
            if (text === undefined) {
                text = index([product.name, product.searchText, product.description, product.category_name].join(' '));
                cache.set(product, text);
            }
            return matches(text);
        });
    }

    window.TishMenuSearch = { normalize, index, compile, filter };
})(window);
