import test from 'node:test';
import assert from 'node:assert/strict';
import { maskTimeInput } from '../../resources/js/form-masks.js';

test('normalizes single-digit hour with colon paste', () => {
    assert.equal(maskTimeInput('7:30'), '07:30');
});

test('normalizes three digits when the first two exceed 23', () => {
    assert.equal(maskTimeInput('730'), '07:30');
    assert.equal(maskTimeInput('930'), '09:30');
});

test('keeps four-digit 24h input and mid-typing partial input', () => {
    assert.equal(maskTimeInput('0730'), '07:30');
    assert.equal(maskTimeInput('1230'), '12:30');
    assert.equal(maskTimeInput('123'), '12:3');
    assert.equal(maskTimeInput('12:30'), '12:30');
});

test('strips non-digits and caps at four digits', () => {
    assert.equal(maskTimeInput('ab'), '');
    assert.equal(maskTimeInput('07:45:99'), '07:45');
});
