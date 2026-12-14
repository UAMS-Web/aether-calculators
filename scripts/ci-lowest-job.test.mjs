import { describe, expect, it } from 'vitest';
import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import { parse } from 'yaml';

// While the locked `statamic/cms` is the declared floor, the floor check passes whether or not the
// leg lowers anything, so the lowering step itself is pinned here.
const workflow = parse(readFileSync(join(import.meta.dirname, '..', '.github', 'workflows', 'ci.yml'), 'utf8'));
const commands = workflow.jobs['compatibility-lowest'].steps.map((step) => step.run ?? '');

describe('the lowest statamic/cms job in ci.yml', () => {
    it('lowers statamic/cms, checks the floor, then analyzes and tests', () => {
        const order = [
            /composer update statamic\/cms .*--prefer-lowest --with-all-dependencies/,
            /node scripts\/check-lowest-statamic\.mjs/,
            /^composer stan$/,
            /^composer test$/,
        ].map((pattern) => commands.findIndex((command) => pattern.test(command)));

        expect(order).not.toContain(-1);
        expect(order).toEqual([...order].sort((a, b) => a - b));
    });
});
