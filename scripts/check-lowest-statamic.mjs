// Fails unless the locked `statamic/cms` is the floor of the constraint in `composer.json` (#79).
// The `Compatibility (lowest statamic/cms)` job runs this after its `--prefer-lowest` update: a
// package that pins an exact version leaves that update a no-op, and the job would still pass while
// testing the same version as every other job.
//
// Usage: node scripts/check-lowest-statamic.mjs [root]
// Exit 0: the locked version is the floor. Exit 1: it is not. Exit 2: the check could not judge.
import { readFileSync } from 'node:fs'
import { join } from 'node:path'

const PACKAGE = 'statamic/cms'
const root = process.argv[2] ?? '.'

/**
 * Report why the check could not judge, and stop.
 *
 * @param {string} reason What was missing or unreadable.
 * @returns {never} The process exits with status 2.
 */
function cannotJudge(reason) {
    console.error(`lowest-statamic check could not run: ${reason}`)
    process.exit(2)
}

let constraint
let locked
try {
    constraint = JSON.parse(readFileSync(join(root, 'composer.json'), 'utf8')).require?.[PACKAGE]
    const lock = JSON.parse(readFileSync(join(root, 'composer.lock'), 'utf8'))
    locked = [...(lock.packages ?? []), ...(lock['packages-dev'] ?? [])].find((entry) => entry.name === PACKAGE)?.version
} catch (error) {
    cannotJudge(error.message)
}

// Only a caret constraint has a floor this can read; any other form needs the script extended.
const caret = /^\^([1-9]\d*)\.(\d+)(?:\.(\d+))?$/.exec(constraint ?? '')
if (!caret) {
    cannotJudge(`the ${PACKAGE} constraint ${JSON.stringify(constraint)} is not a single caret constraint`)
}
if (!locked) {
    cannotJudge(`${PACKAGE} is not in composer.lock`)
}

const floor = `${caret[1]}.${caret[2]}.${caret[3] ?? '0'}`
const resolved = locked.replace(/^v/, '')

if (resolved !== floor) {
    console.error(`${PACKAGE} resolved to ${resolved}, not the ${floor} floor of ${constraint}`)
    process.exit(1)
}

console.log(`${PACKAGE} is at ${resolved}, the floor of ${constraint}`)
