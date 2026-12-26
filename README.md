<p align="center">
  <a href="https://capibr.github.io/bibliotecas/license-plate"><img src="https://raw.githubusercontent.com/capibr/.github/main/assets/brand/logo.svg" width="96" alt="Capi, a capivara da Capibr"></a>
</p>

<h1 align="center">capibr/license-plate</h1>

<p align="center">
  <strong>Validação, formatação e geração de placas de veículos, no padrão Mercosul e no padrão antigo, para PHP.</strong><br>
  Offline, sem dependências de terceiros e com a mesma API em TypeScript, Python e Java.
</p>

<p align="center">
  <a href="https://packagist.org/packages/capibr/license-plate"><img src="https://img.shields.io/packagist/v/capibr/license-plate?style=flat-square&color=1F9D55&label=packagist" alt="Versão no Packagist"></a>
  <a href="https://github.com/capibr/br/actions/workflows/ci.yml"><img src="https://img.shields.io/github/actions/workflow/status/capibr/br/ci.yml?branch=main&style=flat-square&label=CI" alt="CI"></a>
  <a href="https://github.com/capibr/br/actions/workflows/ci.yml"><img src="https://img.shields.io/badge/cobertura-100%25-1F9D55?style=flat-square" alt="Cobertura 100%"></a>
  <a href="https://www.php.net"><img src="https://img.shields.io/packagist/dependency-v/capibr/license-plate/php?style=flat-square&color=15402A&label=php" alt="PHP"></a>
  <a href="https://github.com/capibr/br/blob/main/packages/php/license-plate/LICENSE"><img src="https://img.shields.io/badge/licen%C3%A7a-MIT-0E2A1B?style=flat-square" alt="Licença MIT"></a>
</p>

<p align="center">
  <a href="https://capibr.github.io/bibliotecas/license-plate"><b>Documentação</b></a> ·
  <a href="https://capibr.github.io/ferramentas/#license-plate">Testar no navegador</a> ·
  <a href="https://github.com/capibr/br/tree/main/packages/js/license-plate">TypeScript</a> ·
  <a href="https://github.com/capibr/br/tree/main/packages/python/license-plate">Python</a> ·
  <a href="https://github.com/capibr/br/tree/main/packages/java/license-plate">Java</a>
</p>

<br>

Confere o tamanho (7 caracteres) e o padrão, Mercosul (três letras, um número, uma letra e dois
números, como `BRA1A23`) ou antigo (três letras e quatro números, como `ABC-1234`), e informa qual
dos dois a placa usa.

## Instalação

```sh
composer require capibr/license-plate
```

PHP 8.3 ou mais recente. Sem dependências além de
[`capibr/core`](https://github.com/capibr/br/tree/main/packages/php/core).

## Uso

Atalhos estáticos, os mesmos helpers do pacote TypeScript com o sufixo `Value`:

```php
use Capibr\LicensePlate\LicensePlate;

LicensePlate::isValidValue('BRA1A23');  // true
LicensePlate::isValidValue('bra-1a23'); // true
LicensePlate::isValidValue('ABC-1234'); // true (padrão antigo)
LicensePlate::isValidValue('BRA1AA3');  // false
LicensePlate::stripValue('abc-1234');   // 'ABC1234'
LicensePlate::formatValue('abc1234');   // 'ABC-1234' (a placa antiga leva hífen)
LicensePlate::formatValue('bra-1a23');  // 'BRA1A23' (a placa Mercosul não tem separador)
LicensePlate::generate();               // uma placa Mercosul válida
LicensePlate::generate(true, true);     // uma placa antiga válida, com hífen

LicensePlate::validateValue('bra-1a23')->meta?->pattern; // 'mercosul'
LicensePlate::validateValue('ABC-1234')->meta?->pattern; // 'old'

$result = LicensePlate::validateValue('BRA1AA3');
$result->valid;          // false
$result->reason?->value; // 'invalid_format'
```

Com o objeto você tem listas de permissão e de bloqueio e a versão que lança exceção:

```php
use Capibr\Core\Exceptions\ValidationException;
use Capibr\LicensePlate\LicensePlate;

(new LicensePlate('BRA1A23'))->denyList(['bra-1a23'])->validate()->reason; // ReasonCode::Denied
(new LicensePlate('BRA1AA3'))->allowList(['BRA1AA3'])->isValid();          // true

try {
    (new LicensePlate('BRA1AA3'))->validateOrFail();
} catch (ValidationException $e) {
    $e->reason; // ReasonCode::InvalidFormat
}
```

As listas comparam o valor normalizado: `'bra-1a23'` e `'BRA1A23'` são o mesmo valor. A lista de
permissão vence tudo, e um valor aceito por ela não traz `meta`.

## API

| PHP                                | TypeScript            | O que faz                                                                                |
| ---------------------------------- | --------------------- | ---------------------------------------------------------------------------------------- |
| `LicensePlate::isValidValue($v)`   | `isValid(v)`          | `true` quando é uma placa válida, com ou sem separadores                                 |
| `LicensePlate::validateValue($v)`  | `validate(v)`         | `ValidationResult` com `valid`, `reason`, `normalized` e `meta`                          |
| `LicensePlate::formatValue($v)`    | `format(v)`           | Põe o hífen na placa antiga (`ABC-1234`); o resto, Mercosul inclusive, volta normalizado |
| `LicensePlate::stripValue($v)`     | `strip(v)`            | Passa as letras para maiúsculas e tira tudo o que não é `A-Z` ou `0-9`                   |
| `LicensePlate::generate($f, $old)` | `generate(f, o)`      | Uma placa válida para teste: Mercosul, ou antiga com `$old`; `$f` põe o hífen            |
| `new LicensePlate($v)`             | `new LicensePlate(v)` | Mesmo comportamento, com `allowList()`, `denyList()`, `validateOrFail()` e `raw()`       |

### Motivos de rejeição

Os valores de `Capibr\Core\Contracts\ReasonCode`, na ordem em que são verificados (as listas vêm
antes do padrão):

| `reason`         | Quando                                                |
| ---------------- | ----------------------------------------------------- |
| `denied`         | O valor está na lista de bloqueio                     |
| `wrong_length`   | Não sobram 7 letras e números depois de tirar o resto |
| `invalid_format` | Os 7 caracteres não seguem nenhum dos dois padrões    |

`meta->pattern` traz o padrão da placa válida: `'mercosul'` ou `'old'` (padrão antigo).

Só as letras sem acento (`a-z`) viram maiúsculas; qualquer outro caractere, inclusive letras com
acento e caracteres fora do ASCII, é descartado, do mesmo jeito em todas as linguagens.

`generate()` serve para dados de teste: as placas passam na validação, mas são aleatórias e
podem coincidir com a placa de um veículo real.

O padrão antigo segue valendo: a Resolução CONTRAN nº 969/2022 descreve a placa anterior como três
letras e quatro números no formato `AAA-1111` e deixa os veículos circularem com ela até trocarem de
placa.

## Licença

[MIT](https://github.com/capibr/br/blob/main/packages/php/license-plate/LICENSE) · Parte da
[Capibr](https://github.com/capibr), ferramentas abertas para o que só existe no Brasil.
