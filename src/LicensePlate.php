<?php

declare(strict_types=1);

namespace Capibr\LicensePlate;

use Capibr\Core\Contracts\AbstractValidatableDocument;
use Capibr\Core\Contracts\DocumentMeta;
use Capibr\Core\Contracts\ReasonCode;
use Capibr\Core\Contracts\ValidationResult;
use Capibr\Core\Support\Random;

/**
 * Valida placas de veículos nos dois layouts em uso:
 *
 * - Mercosul: três letras, um dígito, uma letra e dois dígitos (LLLNLNN, como em BRA1A23),
 *   escrita sem separador.
 * - Antiga (a placa cinza, válida até o veículo trocar de placa): três letras e quatro
 *   dígitos (LLLNNNN), escrita com hífen (ABC-1234).
 *
 * meta->pattern diz qual delas uma placa válida usa: 'mercosul' ou 'old'.
 *
 * Use como objeto (`(new LicensePlate($value))->validate()`, com listas de permissão e de bloqueio)
 * ou pelos atalhos estáticos, que espelham os auxiliares do TypeScript:
 *
 * | PHP                          | TypeScript       |
 * | ---------------------------- | ---------------- |
 * | `LicensePlate::validateValue($v)`   | `validate(v)`    |
 * | `LicensePlate::isValidValue($v)`    | `isValid(v)`     |
 * | `LicensePlate::formatValue($v)`     | `format(v)`      |
 * | `LicensePlate::stripValue($v)`      | `strip(v)`       |
 * | `LicensePlate::generate($f, $old)`  | `generate(f, o)` |
 *
 * @api
 */
final class LicensePlate extends AbstractValidatableDocument
{
    /** Letras de onde a placa sorteia, na ordem em que o gerador as sorteia. */
    private const LETTERS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    /**
     * Layouts de uma placa de 7 caracteres. A validação e os metadados só testam um valor que
     * já tem 7 caracteres, então um padrão de 7 caracteres casa com o valor inteiro sem âncoras.
     */
    private const MERCOSUL = '/[A-Z]{3}\d[A-Z]\d{2}/';
    private const OLD = '/[A-Z]{3}\d{4}/';

    /** Valida $value e devolve o resultado completo (valid, reason, normalized, meta). */
    public static function validateValue(string $value): ValidationResult
    {
        return (new self($value))->validate();
    }

    /** True quando $value é uma placa válida (Mercosul ou antiga), com ou sem separadores. */
    public static function isValidValue(string $value): bool
    {
        return (new self($value))->isValid();
    }

    /**
     * Escreve a placa antiga com o hífen (ABC-1234); qualquer outro valor, placa Mercosul
     * inclusive, volta normalizado.
     */
    public static function formatValue(string $value): string
    {
        return (new self($value))->format();
    }

    /** Põe as letras em maiúsculas e remove todo caractere que não é A-Z ou 0-9. */
    public static function stripValue(string $value): string
    {
        return (new self($value))->strip();
    }

    /**
     * Gera uma placa válida.
     *
     * @param bool $formatted Quando true, a placa antiga vem com hífen (ABC-1234); a placa
     *                        Mercosul não tem separador, então sai igual em qualquer caso.
     * @param bool $old Quando true, a placa usa o layout antigo (LLLNNNN); senão, o
     *                  layout Mercosul (LLLNLNN).
     * @return string Uma placa que sempre passa em {@see validate()}.
     */
    public static function generate(bool $formatted = false, bool $old = false): string
    {
        $plate = self::letter() . self::letter() . self::letter() . self::digit()
            . ($old ? self::digit() : self::letter()) . self::digit() . self::digit();

        return $formatted ? (new self($plate))->format() : $plate;
    }

    protected function documentName(): string
    {
        return 'license-plate';
    }

    /**
     * A placa mantém suas letras, então não dá para reduzi-la a dígitos: põe as letras ASCII
     * em maiúsculas e remove todo caractere que não é A-Z ou 0-9 (separadores, espaços e
     * qualquer caractere não ASCII).
     */
    protected function sanitize(string $value): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper($value)) ?? '';
    }

    protected function doValidate(): ?ReasonCode
    {
        $value = $this->sanitize($this->raw());

        if (strlen($value) !== 7) {
            return ReasonCode::WrongLength;
        }

        // Layout Mercosul (LLLNLNN) ou antigo (LLLNNNN).
        if (preg_match(self::MERCOSUL, $value) !== 1 && preg_match(self::OLD, $value) !== 1) {
            return ReasonCode::InvalidFormat;
        }

        return null;
    }

    /** Layout de uma placa válida em meta->pattern: 'old' ou 'mercosul'. */
    protected function extractMeta(string $normalized): DocumentMeta
    {
        return new DocumentMeta(pattern: preg_match(self::OLD, $normalized) === 1 ? 'old' : 'mercosul');
    }

    /** A placa antiga é escrita com hífen (ABC-1234); a placa Mercosul não tem. */
    protected function mask(string $stripped): string
    {
        return preg_replace('/^([A-Z]{3})(\d{4})$/', '$1-$2', $stripped) ?? $stripped;
    }

    /** Uma letra de A a Z. */
    private static function letter(): string
    {
        return self::LETTERS[Random::randomInt(0, 25)];
    }

    /** Um dígito de 0 a 9. */
    private static function digit(): string
    {
        return (string) Random::randomInt(0, 9);
    }
}
