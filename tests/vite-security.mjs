import assert from 'node:assert/strict';
import { writeFileSync, unlinkSync } from 'node:fs';
import { spawnSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { createServer } from '../parent-theme/node_modules/vite/dist/node/index.js';

const server = await createServer({
    configFile: fileURLToPath(new URL('../parent-theme/vite.config.js', import.meta.url)),
    server: { port: 0, strictPort: false },
});
try {
    await server.listen();
    const { port, address } = server.httpServer.address();
    assert.equal(address, '127.0.0.1');
    for (const origin of ['http://localhost:8105', 'http://127.0.0.1:8105']) {
        const response = await fetch(`http://127.0.0.1:${port}/main.js`, { headers: { Origin: origin } });
        assert.equal(response.status, 200);
        assert.equal(response.headers.get('access-control-allow-origin'), origin);
    }
    for (const origin of ['https://attacker.invalid', 'http://localhost.attacker.invalid', 'null']) {
        const response = await fetch(`http://127.0.0.1:${port}/main.js`, { headers: { Origin: origin } });
        assert.equal(response.headers.get('access-control-allow-origin'), null);
    }
    console.log('PASS Vite binds loopback, allows local WordPress origins and rejects foreign origins');
} finally {
    await server.close();
}

const lint = spawnSync(process.execPath, ['tools/lint-css.mjs', '{'.repeat(10000)], {
    cwd: fileURLToPath(new URL('../parent-theme', import.meta.url)),
    encoding: 'utf8',
    timeout: 10000,
});
assert.equal(lint.status, 1);
assert.match(lint.stderr, /accepts no arguments or glob patterns/);
assert.ok(!lint.stderr.includes('RangeError'));
console.log('PASS CSS lint rejects untrusted glob patterns before invoking stylelint');

const badCss = fileURLToPath(new URL(`../parent-theme/assets/src/security-fixture-${process.pid}.css`, import.meta.url));
try {
    writeFileSync(badCss, 'a { unknown-security-property: 1; }\n');
    const invalid = spawnSync(process.execPath, ['tools/lint-css.mjs'], {
        cwd: fileURLToPath(new URL('../parent-theme', import.meta.url)),
        encoding: 'utf8',
        timeout: 10000,
    });
    assert.equal(invalid.status, 1);
    assert.match(invalid.stdout, /property-no-unknown/);
    console.log('PASS CSS lint still rejects invalid stylesheet content');
} finally {
    unlinkSync(badCss);
}
