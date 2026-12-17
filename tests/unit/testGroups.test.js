import { test } from 'node:test';
import assert from 'node:assert/strict';
import { globToRegExp, selectGroups, filesFor, ungrouped } from '../../scripts/test-groups.mjs';

const manifest = {
    groups: {
        auth: { description: 'A', php: ['app/tests/Login*.php'], e2e: ['tests/e2e/auth.spec.js'] },
        store: { description: 'S', php: ['app/tests/Store.php', 'app/tests/Login*.php'] },
    },
};
const tree = ['app/tests/LoginTest.php', 'app/tests/LoginThrottleTest.php', 'app/tests/Store.php', 'tests/e2e/auth.spec.js'];

test('a glob matches inside one folder only', () => {
    assert.ok(globToRegExp('app/tests/Login*.php').test('app/tests/LoginTest.php'));
    assert.ok(!globToRegExp('app/tests/*.php').test('app/tests/deeper/X.php'));
    assert.ok(!globToRegExp('app/tests/Login*.php').test('app/tests/LoginTest.phpx'));
});

test('groups are selected by a comma list, "all", and unknown names fail with the valid ones', () => {
    assert.deepEqual(selectGroups(manifest, 'store, auth'), ['store', 'auth']);
    assert.deepEqual(selectGroups(manifest, 'all'), ['auth', 'store']);
    assert.deepEqual(selectGroups(manifest, ''), ['auth', 'store']);
    assert.throws(() => selectGroups(manifest, 'auth,nope'), /Unknown test group "nope".*auth, store/);
});

test('files of a kind are deduplicated across groups, in tree order', () => {
    assert.deepEqual(filesFor(manifest, ['store', 'auth'], 'php', tree), ['app/tests/LoginTest.php', 'app/tests/LoginThrottleTest.php', 'app/tests/Store.php']);
    assert.deepEqual(filesFor(manifest, ['store'], 'e2e', tree), []);
});

test('the check reports test files in no group and patterns that match nothing', () => {
    const result = ungrouped(manifest, [...tree, 'app/tests/Orphan.php']);
    assert.deepEqual(result.files, ['app/tests/Orphan.php']);
    assert.deepEqual(ungrouped({ groups: { x: { php: ['missing/*.php'] } } }, tree).patterns, ['x: missing/*.php']);
});
