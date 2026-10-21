/** Run from cua_repl: import this module, then runSecurityUi({tab, viewport}). */
import assert from 'node:assert/strict';

export async function runSecurityUi({ tab, viewport, base = 'http://localhost:8105' }) {
    const results = [];
    const paths = ['/', '/danh-muc-san-pham/xe-tai-van/', '/san-pham/kia-frontier-k200s/'];
    try {
        for (const width of [1440, 1280, 1100, 1024, 768, 390]) {
            await viewport.set({ width, height: 900 });
            for (const path of paths) {
                await tab.goto(base + path);
                await tab.getAXState({ emit: false });
                const row = await tab.playwright.evaluate(() => ({
                    width: innerWidth,
                    scrollWidth: document.documentElement.scrollWidth,
                    heading: document.querySelector('h1')?.textContent.trim(),
                    scripts: [...document.querySelectorAll('script[src]')].map((s) => s.src),
                    broken: [...document.images].filter((i) => i.complete && !i.naturalWidth).length,
                    mainCss: [...document.querySelectorAll('link[rel="stylesheet"]')].some((s) => /main-[^/]+\.css/.test(s.href)),
                }));
                assert.equal(row.width, width);
                assert.ok(row.heading, `Missing heading: ${path}`);
                assert.ok(row.scrollWidth <= width, `Horizontal overflow: ${path} at ${width}`);
                assert.equal(row.broken, 0, `Broken loaded image: ${path} at ${width}`);
                assert.ok(row.mainCss, 'Parent build CSS missing');
                for (const file of ['scroller.js', 'tabs.js']) {
                    assert.equal(row.scripts.some((src) => src.includes('/' + file + '?')), file === 'tabs.js' ? path === '/' : path !== paths[1], `${file}: ${path}`);
                }
                assert.ok(!row.scripts.some((src) => /\/assets\/dist\/assets\/.*\.js/.test(src)), 'Empty parent JS entry was enqueued');
                const errors = await tab.dev.logs({ levels: ['error'], limit: 10 });
                assert.equal(errors.length, 0, `Browser errors: ${JSON.stringify(errors)}`);
                results.push({ path, width, scrollWidth: row.scrollWidth, scripts: row.scripts.length });
            }
        }
    } finally {
        await viewport.reset();
    }
    return results;
}
