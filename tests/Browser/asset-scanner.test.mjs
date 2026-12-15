import test from 'node:test';
import assert from 'node:assert/strict';
import { assetDestination } from '../../resources/js/asset-scanner-payload.js';
import { cameraSession } from '../../resources/js/asset-scanner-camera.js';

const uuid = '2f92be3a-e886-4059-8061-551e7b94f92d';
for (const base of ['https://ict-inventory.test', 'https://ict-inventory-1.onrender.com']) {
    const prefix = base + '/assets/scan/';
    test('accepts only canonical asset destinations on ' + base, () => {
        assert.equal(assetDestination(prefix + uuid, prefix), prefix + uuid);
        assert.equal(assetDestination(uuid.toUpperCase(), prefix), prefix + uuid);
        for (const input of [
            prefix + uuid + '?a=b', prefix + uuid + '#', prefix + uuid + '?',
            prefix.replace('https://', 'http://') + uuid,
            prefix.replace('/assets/', ':444/assets/') + uuid,
            prefix.replace('https://', 'https://someone@') + uuid,
            prefix.replace('/scan/', '/other/../scan/') + uuid,
            'https://other.test/assets/scan/' + uuid,
            base + '.example/assets/scan/' + uuid,
            'javascript:alert(1)', 'invalid',
        ]) assert.equal(assetDestination(input, prefix), null, input);
    });
}

test('stopping before permission resolves disposes the obsolete stream', async () => {
    let resolve, stops = 0;
    const camera = cameraSession(() => new Promise(done => { resolve = done; }));
    const opening = camera.start({ facingMode: 'environment' });
    assert.equal(await camera.start({}), null);
    camera.stop();
    resolve({ getTracks: () => [{ stop: () => stops++ }] });
    assert.equal(await opening, null);
    assert.equal(stops, 1);
});
