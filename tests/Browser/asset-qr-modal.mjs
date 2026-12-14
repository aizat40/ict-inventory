import assert from 'node:assert/strict';

// The caller supplies an authenticated Chromium session pointed at isolated fixtures.
export async function assertInitiallyClosed(evaluate) {
    assert.deepEqual(await evaluate(`(() => {
        const dialog = document.getElementById('asset-qr-dialog');
        return {
            open: dialog.open,
            visible: dialog.getClientRects().length > 0,
            locked: getComputedStyle(document.body).overflow === 'hidden',
            count: document.querySelectorAll('#asset-qr-dialog').length,
            image: dialog.querySelector('[data-qr-image]').getAttribute('src'),
        };
    })()`), { open: false, visible: false, locked: false, count: 1, image: null });
}

export async function verifyAssetQrModal({ evaluate, wait, click, escape, capture }) {
    const closed = '!document.getElementById("asset-qr-dialog").open';
    const loaded = 'document.querySelector("#asset-qr-dialog:modal [data-qr-image]:not([hidden])")?.naturalWidth > 0';
    const clickTrigger = index => evaluate(`document.querySelectorAll('main tr [data-asset-qr-url]')[${index}].click()`);
    const closeButton = () => evaluate('document.querySelector("#asset-qr-dialog button[aria-label]").click()');
    const assertCleared = async index => {
        await wait(`${closed} && document.querySelector('#asset-qr-dialog [data-qr-field="serial"]').textContent === ''`);
        assert.equal(await evaluate(`document.activeElement === document.querySelectorAll('main tr [data-asset-qr-url]')[${index}]`), true);
        await assertInitiallyClosed(evaluate);
    };

    await assertInitiallyClosed(evaluate);
    await clickTrigger(0);
    await wait(loaded);
    assert.equal(await evaluate(`(() => {
        const trigger = document.querySelector('main tr [data-asset-qr-url]');
        const dialog = document.getElementById('asset-qr-dialog');
        return [...dialog.querySelectorAll('[data-qr-field]')].every(field =>
            field.textContent !== '' && field.textContent === trigger.dataset[field.dataset.qrField]
        ) && new URL(dialog.querySelector('img').src).pathname === trigger.dataset.assetQrUrl;
    })()`), true);
    assert.equal(await evaluate('getComputedStyle(document.body).overflow'), 'hidden');
    await capture?.('open');
    await closeButton();
    await assertCleared(0);
    await capture?.('closed');

    await clickTrigger(1);
    await wait(loaded);
    assert.equal(await evaluate(`(() => {
        const triggers = document.querySelectorAll('main tr [data-asset-qr-url]');
        const serial = document.querySelector('#asset-qr-dialog [data-qr-field="serial"]').textContent;
        return serial === triggers[1].dataset.serial && serial !== triggers[0].dataset.serial;
    })()`), true);
    await escape();
    await assertCleared(1);

    await evaluate(`(() => { const trigger = document.querySelector('main tr [data-asset-qr-url]'); trigger.click(); trigger.click(); })()`);
    await wait(loaded);
    const point = await evaluate(`(() => {
        const box = document.getElementById('asset-qr-dialog').getBoundingClientRect();
        return { x: box.left + box.width / 2, y: box.top + 10 };
    })()`);
    await click(point.x, point.y);
    assert.equal(await evaluate(closed), false);
    await click(2, 2);
    await assertCleared(0);
}
