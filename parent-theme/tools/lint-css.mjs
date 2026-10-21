// P6.3 — lint source text directly; do not pass user-supplied glob patterns to braces/globby.
import { readdir, readFile } from 'node:fs/promises';
import { fileURLToPath } from 'node:url';
import path from 'node:path';
import stylelint from 'stylelint';

if (process.argv.length !== 2) {
    console.error('lint:css accepts no arguments or glob patterns.');
    process.exit(1);
}
const root = fileURLToPath(new URL('../', import.meta.url));
const config = JSON.parse(await readFile(path.join(root, '.stylelintrc.json'), 'utf8'));
// Only our enumerated source files enter the API; these CLI glob exclusions are unnecessary.
delete config.ignoreFiles;
async function lintDirectory(directory) {
    for (const entry of await readdir(directory, { withFileTypes: true })) {
        const filename = path.join(directory, entry.name);
        if (entry.isDirectory()) {
            await lintDirectory(filename);
        } else if (entry.isFile() && entry.name.endsWith('.css')) {
            const result = await stylelint.lint({
                code: await readFile(filename, 'utf8'),
                codeFilename: filename,
                config,
                formatter: 'string',
            });
            if (result.report) process.stdout.write(result.report);
            if (result.errored) process.exitCode = 1;
        }
    }
}
await lintDirectory(path.join(root, 'assets/src'));
