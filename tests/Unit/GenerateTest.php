<?php

declare(strict_types=1);

use Capibr\Core\Contracts\DocumentMeta;
use Capibr\Core\Support\Random;
use Capibr\LicensePlate\LicensePlate;

/**
 * Faz Random::randomInt() devolver $numbers em ordem e depois voltar a random_int().
 * Devolve a lista dos intervalos [min, max] pedidos.
 *
 * @param list<int> $numbers
 * @return ArrayObject<int, array{int, int}>
 */
function licensePlateDraw(array $numbers): ArrayObject
{
    /** @var ArrayObject<int, array{int, int}> $calls */
    $calls = new ArrayObject();
    Random::useSource(function (int $min, int $max) use ($numbers, $calls): int {
        $i = count($calls);
        $calls->append([$min, $max]);

        return $numbers[$i] ?? random_int($min, $max);
    });

    return $calls;
}

/**
 * O número sorteado para cada caractere de $plate: o índice em A-Z para uma letra e o
 * próprio valor para um dígito.
 *
 * @return list<int>
 */
function licensePlateDraws(string $plate): array
{
    return array_map(
        fn (string $c): int => ctype_digit($c) ? (int) $c : (int) strpos('ABCDEFGHIJKLMNOPQRSTUVWXYZ', $c),
        str_split($plate),
    );
}

afterEach(function () {
    Random::useSource(null);
});

describe('LicensePlate::generate()', function () {
    it('produces the LLLNLNN layout by default (1000 samples)', function () {
        for ($i = 0; $i < 1000; $i++) {
            $plate = LicensePlate::generate();
            expect($plate)->toMatch('/^[A-Z]{3}[0-9][A-Z][0-9]{2}$/')
                ->and(LicensePlate::validateValue($plate)->meta)->toEqual(new DocumentMeta(pattern: 'mercosul'));
        }
    });

    it('produces the old LLLNNNN layout when asked (1000 samples)', function () {
        for ($i = 0; $i < 1000; $i++) {
            $plate = LicensePlate::generate(false, true);
            expect($plate)->toMatch('/^[A-Z]{3}[0-9]{4}$/')
                ->and(LicensePlate::validateValue($plate)->meta)->toEqual(new DocumentMeta(pattern: 'old'));

            $formatted = LicensePlate::generate(true, true);
            expect($formatted)->toMatch('/^[A-Z]{3}-[0-9]{4}$/')
                ->and(LicensePlate::validateValue($formatted)->meta)->toEqual(new DocumentMeta(pattern: 'old'));
        }
    });

    it('draws the old layout in order, with a digit in the fifth position', function () {
        $calls = licensePlateDraw(licensePlateDraws('ABC1234'));

        expect(LicensePlate::generate(old: true))->toBe('ABC1234')
            ->and($calls->getArrayCopy())->toBe([[0, 25], [0, 25], [0, 25], [0, 9], [0, 9], [0, 9], [0, 9]]);

        licensePlateDraw(licensePlateDraws('ABC1234'));
        expect(LicensePlate::generate(true, true))->toBe('ABC-1234');
    });

    it('draws each position in order', function () {
        $calls = licensePlateDraw(licensePlateDraws('BRA1A23'));

        expect(LicensePlate::generate())->toBe('BRA1A23')
            ->and($calls->getArrayCopy())->toBe([[0, 25], [0, 25], [0, 25], [0, 9], [0, 25], [0, 9], [0, 9]]);
    });

    it('returns the same plate when asked for the formatted form (no separator)', function () {
        licensePlateDraw(licensePlateDraws('BRA1A23'));
        expect(LicensePlate::generate(true))->toBe('BRA1A23');

        licensePlateDraw(licensePlateDraws('BRA1A23'));
        expect(LicensePlate::generate(false))->toBe('BRA1A23');
    });

    it('reaches both ends of the alphabet and of the digits', function () {
        licensePlateDraw(licensePlateDraws('AAA0A00'));
        expect(LicensePlate::generate())->toBe('AAA0A00');

        licensePlateDraw(licensePlateDraws('ZZZ9Z99'));
        expect(LicensePlate::generate())->toBe('ZZZ9Z99');
    });
});
