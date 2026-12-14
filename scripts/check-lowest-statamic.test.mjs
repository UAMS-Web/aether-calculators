import { spawnSync } from 'node:child_process'
import { mkdtempSync, rmSync, writeFileSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { join } from 'node:path'
import { afterEach, describe, expect, it } from 'vitest'

// The guard behind the `Compatibility (lowest statamic/cms)` job (#79).
const SCRIPT = join(import.meta.dirname, 'check-lowest-statamic.mjs')
const roots = []

/**
 * Run the guard over a repository holding only the two files it reads.
 *
 * @param {string} constraint The `statamic/cms` constraint in `composer.json`.
 * @param {string|null} version The locked `statamic/cms` version, or null to leave it out.
 * @returns {number|null} The guard's exit status.
 */
function statusFor(constraint, version) {
    const root = mkdtempSync(join(tmpdir(), 'lowest-statamic-'))
    roots.push(root)
    writeFileSync(join(root, 'composer.json'), JSON.stringify({ require: { 'statamic/cms': constraint } }))
    const packages = version === null ? [] : [{ name: 'statamic/cms', version }]
    writeFileSync(join(root, 'composer.lock'), JSON.stringify({ packages }))

    return spawnSync(process.execPath, [SCRIPT, root]).status
}

afterEach(() => {
    roots.splice(0).forEach((root) => rmSync(root, { recursive: true, force: true }))
})

describe('check-lowest-statamic', () => {
    it.each([
        ['^6.35', 'v6.35.0'],
        ['^6.35.1', 'v6.35.1'],
    ])('passes when %s is locked at %s', (constraint, version) => {
        expect(statusFor(constraint, version)).toBe(0)
    })

    it.each([
        ['^6.35', 'v6.43.2'],
        ['^6.35.1', 'v6.35.0'],
    ])('fails when %s is locked at %s', (constraint, version) => {
        expect(statusFor(constraint, version)).toBe(1)
    })

    it.each([
        ['^6.35 || ^7.0', 'v6.35.0'],
        ['^6.35', null],
    ])('cannot judge %s locked at %s', (constraint, version) => {
        expect(statusFor(constraint, version)).toBe(2)
    })
})
