<?php

declare(strict_types=1);

use Capibr\Core\Contracts\DocumentMeta;
use Capibr\Core\Contracts\ReasonCode;
use Capibr\Core\Exceptions\ValidationException;
use Capibr\LicensePlate\LicensePlate;

describe(LicensePlate::class, function () {

    it('validates Mercosul plate masked and unmasked', function () {
        expect((new LicensePlate('BRA1A23'))->isValid())->toBeTrue()
            ->and((new LicensePlate('bra-1a23'))->isValid())->toBeTrue()
            ->and((new LicensePlate('ABC3D45'))->isValid())->toBeTrue();
    });

    it('rejects wrong formats and lengths', function () {
        // 'ABC-1234' segue o layout antigo (LLL-NNNN), que continua válido.
        expect((new LicensePlate('ABC-1234'))->isValid())->toBeTrue()
            ->and((new LicensePlate('AB1CD23'))->isValid())->toBeFalse()
            ->and((new LicensePlate('ABCD123'))->isValid())->toBeFalse()
            ->and((new LicensePlate('BRA1A2'))->isValid())->toBeFalse()
            ->and((new LicensePlate('BRA1A234'))->isValid())->toBeFalse();
    });

    it('supports allowList() and denyList()', function () {
        expect((new LicensePlate('ABC1D23'))->allowList(['ABC1D23'])->isValid())->toBeTrue();

        $denied = (new LicensePlate('BRA1A23'))->denyList(['BRA1A23']);
        expect($denied->isValid())->toBeFalse()
            ->and(fn () => $denied->validateOrFail())->toThrow(ValidationException::class);
    });

    it('rejects all-digit 7-char string (correct length, wrong format)', function () {
        expect((new LicensePlate('1234567'))->isValid())->toBeFalse();
    });

    it('validates minimum boundary plate format', function () {
        expect((new LicensePlate('AAA0A00'))->isValid())->toBeTrue()
            ->and((new LicensePlate('ZZZ9Z99'))->isValid())->toBeTrue();
    });

    it('rejects empty string', function () {
        expect((new LicensePlate(''))->isValid())->toBeFalse();
    });

    it('distinguishes wrong_length from invalid_format', function () {
        expect((new LicensePlate('BRA1A2'))->validate()->reason)->toBe(ReasonCode::WrongLength)
            ->and((new LicensePlate('BRA1A234'))->validate()->reason)->toBe(ReasonCode::WrongLength)
            // 'ABC1234' é o layout antigo sem máscara, então é válido e não tem reason.
            ->and((new LicensePlate('ABC1234'))->validate()->reason)->toBeNull()
            ->and((new LicensePlate('ABCD234'))->validate()->reason)->toBe(ReasonCode::InvalidFormat)
            ->and((new LicensePlate('1234567'))->validate()->reason)->toBe(ReasonCode::InvalidFormat);
    });

    it('prefixes the thrown reason with the document name', function () {
        expect(fn () => (new LicensePlate('ABCD234'))->validateOrFail())
            ->toThrow(ValidationException::class, 'license-plate: invalid_format');
    });

    it('exposes the layout via meta->pattern', function () {
        expect((new LicensePlate('BRA1A23'))->validate()->meta?->pattern)->toBe('mercosul');
    });

    it('trims surrounding whitespace before validating', function () {
        expect((new LicensePlate('   BRA1A23   '))->isValid())->toBeTrue()
            ->and((new LicensePlate("\tBRA1A23\n"))->strip())->toBe('BRA1A23');
    });

    // Testes da Capibr.
    it('checks every position of the Mercosul layout', function () {
        foreach (['1RA1A23', 'B1A1A23', 'BR11A23', 'BRAAA23', 'BRA11A3', 'BRA1AA3', 'BRA1A2A'] as $value) {
            expect((new LicensePlate($value))->validate()->reason)->toBe(ReasonCode::InvalidFormat);
        }
    });

    it('accepts the old layout (LLLNNNN), with or without its hyphen', function () {
        $old = new DocumentMeta(pattern: 'old');
        $result = (new LicensePlate('ABC-1234'))->validate();
        expect($result->valid)->toBeTrue()
            ->and($result->reason)->toBeNull()
            ->and($result->normalized)->toBe('ABC1234')
            ->and($result->meta)->toEqual($old)
            ->and((new LicensePlate('abc1234'))->validate()->meta)->toEqual($old)
            ->and((new LicensePlate('AAA0000'))->validate()->meta)->toEqual($old)
            ->and((new LicensePlate('ZZZ9999'))->validate()->meta)->toEqual($old)
            ->and((new LicensePlate('BRA1A23'))->validate()->meta)->toEqual(new DocumentMeta(pattern: 'mercosul'));
    });

    it('checks every position of the old layout', function () {
        foreach (['1BC1234', 'A1C1234', 'AB11234', 'ABCA234', 'ABC12A4', 'ABC123A'] as $value) {
            expect((new LicensePlate($value))->validate()->reason)->toBe(ReasonCode::InvalidFormat);
        }
        expect((new LicensePlate('ABC-12345'))->validate()->reason)->toBe(ReasonCode::WrongLength);
    });

    it('accepts every letter and digit in each position', function () {
        foreach (str_split('ABCDEFGHIJKLMNOPQRSTUVWXYZ') as $c) {
            expect((new LicensePlate("{$c}{$c}{$c}0{$c}00"))->isValid())->toBeTrue();
        }
        foreach (str_split('0123456789') as $d) {
            expect((new LicensePlate("AAA{$d}A{$d}{$d}"))->isValid())->toBeTrue()
                ->and((new LicensePlate("AAA{$d}{$d}{$d}{$d}"))->validate()->meta?->pattern)->toBe('old');
        }
    });

    it('uppercases ASCII letters and removes every other character', function () {
        expect((new LicensePlate('b.r.a-1 a/2_3'))->strip())->toBe('BRA1A23')
            ->and((new LicensePlate('Bra1a23'))->validate()->normalized)->toBe('BRA1A23');
    });

    it('removes non-ASCII characters instead of uppercasing them', function () {
        expect((new LicensePlate('ßB1C23'))->strip())->toBe('B1C23')
            ->and((new LicensePlate('ßB1C23'))->validate()->reason)->toBe(ReasonCode::WrongLength)
            ->and((new LicensePlate('ıBC1D23'))->strip())->toBe('BC1D23')
            ->and((new LicensePlate('ſBC1D23'))->strip())->toBe('BC1D23')
            ->and((new LicensePlate("\u{FF21}BC1D23"))->strip())->toBe('BC1D23')
            ->and((new LicensePlate("ABC1D2\u{0663}"))->validate()->reason)->toBe(ReasonCode::WrongLength)
            ->and((new LicensePlate('BRA1A23é'))->validate()->reason)->toBeNull();
    });

    it('validate() returns a rich result with the layout', function () {
        $valid = (new LicensePlate('bra-1a23'))->validate();
        expect($valid->valid)->toBeTrue()
            ->and($valid->reason)->toBeNull()
            ->and($valid->normalized)->toBe('BRA1A23')
            ->and($valid->meta)->toEqual(new DocumentMeta(pattern: 'mercosul'));

        $invalid = (new LicensePlate('bra-1a2'))->validate();
        expect($invalid->valid)->toBeFalse()
            ->and($invalid->reason)->toBe(ReasonCode::WrongLength)
            ->and($invalid->normalized)->toBe('BRA1A2')
            ->and($invalid->meta)->toBeNull();
    });

    it('allowList()/denyList() match regardless of separators and letter case', function () {
        expect((new LicensePlate('BRA1A2'))->allowList(['bra-1a2'])->isValid())->toBeTrue()
            ->and((new LicensePlate('bra-1a23'))->denyList(['BRA1A23'])->validate()->reason)->toBe(ReasonCode::Denied);
    });

    it('allow-listed values are valid but carry no metadata', function () {
        $result = (new LicensePlate('BRA1A23'))->allowList(['BRA1A23'])->validate();
        expect($result->valid)->toBeTrue()
            ->and($result->meta)->toBeNull();
    });

    it('allowList() takes precedence over denyList()', function () {
        expect((new LicensePlate('BRA1A23'))->allowList(['BRA1A23'])->denyList(['BRA1A23'])->isValid())->toBeTrue();
    });

    it('validateOrFail() throws with structured context', function () {
        try {
            (new LicensePlate('abcd-234'))->validateOrFail();
            $this->fail('validateOrFail() did not throw');
        } catch (ValidationException $e) {
            expect($e->document)->toBe('license-plate')
                ->and($e->reason)->toBe(ReasonCode::InvalidFormat)
                ->and($e->normalized)->toBe('ABCD234');
        }
        (new LicensePlate('BRA1A23'))->validateOrFail();
    });

    it('exposes the raw value via raw()', function () {
        expect((new LicensePlate(' bra-1a23 '))->raw())->toBe(' bra-1a23 ');
    });

    it('format() writes the old plate with a hyphen and leaves the Mercosul plate as is', function () {
        expect((new LicensePlate('abc1234'))->format())->toBe('ABC-1234')
            ->and((new LicensePlate('ABC-1234'))->format())->toBe('ABC-1234')
            ->and((new LicensePlate('bra-1a23'))->format())->toBe('BRA1A23');
    });

    it('format() is best-effort: returns the normalized value when it does not fit', function () {
        foreach (['BR', 'ABC12345', 'XABC1234', 'ABCD234', 'AB11234', 'ABC123A'] as $value) {
            expect((new LicensePlate($value))->format())->toBe($value);
        }
    });

    it('answers a 1 MB input in linear time', function () {
        $mb = 1024 * 1024;
        foreach ([str_repeat('A', $mb), str_repeat('a1', $mb / 2), str_repeat('-', $mb)] as $value) {
            $licensePlate = (new LicensePlate($value))->denyList(['A'])->allowList(['B']);
            $result = $licensePlate->validate();
            expect($result->reason)->toBe(ReasonCode::WrongLength)
                ->and($licensePlate->format())->toBe($result->normalized);
        }
    });

    it('offers static shortcuts that mirror the TypeScript helpers', function () {
        expect(LicensePlate::isValidValue('bra-1a23'))->toBeTrue()
            ->and(LicensePlate::isValidValue('bra-1a2'))->toBeFalse()
            ->and(LicensePlate::validateValue('BRAAA23')->reason)->toBe(ReasonCode::InvalidFormat)
            ->and(LicensePlate::validateValue('bra-1a23')->meta)->toEqual(new DocumentMeta(pattern: 'mercosul'))
            ->and(LicensePlate::formatValue('bra-1a23'))->toBe('BRA1A23')
            ->and(LicensePlate::formatValue('abc1234'))->toBe('ABC-1234')
            ->and(LicensePlate::stripValue(' bra-1a23 '))->toBe('BRA1A23');
    });
});
