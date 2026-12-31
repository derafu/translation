<?php

declare(strict_types=1);

/**
 * Derafu: Translation - Translation Library with Exception Support.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsTranslation;

use Derafu\Translation\Exception\Core\TranslatableRuntimeException;
use Derafu\Translation\MessageTranslator;
use Derafu\Translation\Trait\TranslatableExceptionTrait;
use Derafu\Translation\TranslatableMessage;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\Loader\ArrayLoader;
use Symfony\Component\Translation\Translator;

/**
 * The translator of the messages of a package: with the translator of the
 * application it translates with it, and without one each message is its own
 * text, with its parameters formatted by ICU. The domain and the locale that
 * it is given are the ones of the messages that do not say theirs.
 */
#[CoversClass(MessageTranslator::class)]
#[UsesClass(TranslatableMessage::class)]
#[UsesClass(TranslatableRuntimeException::class)]
#[UsesTrait(TranslatableExceptionTrait::class)]
final class MessageTranslatorTest extends TestCase
{
    /**
     * A translator of the application, in Spanish, with the messages of a
     * package (`form+intl-icu`) and of the errors (`errors+intl-icu`).
     */
    private function spanish(): Translator
    {
        $translator = new Translator('es');
        $translator->addLoader('array', new ArrayLoader());
        $translator->addResource('array', ['Remove {value}' => 'Quitar {value}', 'Add row' => 'Agregar fila'], 'es', 'form+intl-icu');
        $translator->addResource('array', ['The value {value} is not valid.' => 'El valor {value} no es válido.'], 'es', 'errors+intl-icu');

        return $translator;
    }

    public function testWithoutATranslatorAMessageIsItsOwnTextWithItsParameters(): void
    {
        $translator = new MessageTranslator();

        $this->assertSame('Remove a & b', $translator->trans('Remove {value}', ['value' => 'a & b']));
        $this->assertSame('3 rows', $translator->trans('{n, plural, one {# row} other {# rows}}', ['n' => 3]));
        $this->assertSame('1 row', $translator->trans('{n, plural, one {# row} other {# rows}}', ['n' => 1]));
    }

    public function testWithoutATranslatorAMessageOfAnyDomainHasItsParameters(): void
    {
        // A domain without the suffix of ICU is formatted by ICU too: the
        // messages are written in ICU, whatever their domain is.
        $this->assertSame('Bad y', (new MessageTranslator())->trans('Bad {x}', ['x' => 'y'], 'errors'));
    }

    public function testWithoutATranslatorTheNumbersAreInTheLocaleThatIsAskedFor(): void
    {
        $message = '{n, number} rows';

        $this->assertSame('1,234.5 rows', (new MessageTranslator())->trans($message, ['n' => 1234.5]));
        $this->assertSame('1.234,5 rows', (new MessageTranslator())->trans($message, ['n' => 1234.5], null, 'es'));
        $this->assertSame('1.234,5 rows', (new MessageTranslator(null, null, 'es'))->trans($message, ['n' => 1234.5]));
        $this->assertSame('1,234.5 rows', (new MessageTranslator(null, null, 'es'))->trans($message, ['n' => 1234.5], null, 'en'));
    }

    public function testWithATranslatorAMessageOfItsDomainIsTranslated(): void
    {
        $translator = new MessageTranslator($this->spanish(), 'form+intl-icu');

        $this->assertSame('Quitar a & b', $translator->trans('Remove {value}', ['value' => 'a & b']));
        $this->assertSame('Agregar fila', $translator->trans('Add row'));
    }

    public function testTheDomainOfAMessageIsTheOneThatItSays(): void
    {
        $translator = new MessageTranslator($this->spanish(), 'form+intl-icu');

        $this->assertSame('El valor x no es válido.', $translator->trans('The value {value} is not valid.', ['value' => 'x'], 'errors+intl-icu'));
        $this->assertSame('Remove x', $translator->trans('Remove {value}', ['value' => 'x'], 'errors+intl-icu'));
    }

    public function testWithATranslatorAMessageThatItsCatalogueDoesNotHaveIsItsOwnText(): void
    {
        $translator = new MessageTranslator($this->spanish(), 'form+intl-icu');

        $this->assertSame('Search x', $translator->trans('Search {q}', ['q' => 'x']));
        $this->assertSame('3 rows', $translator->trans('{n, plural, one {# row} other {# rows}}', ['n' => 3]));
    }

    public function testTheLocaleOfAMessageIsTheOneThatIsAskedForThenItsOwn(): void
    {
        $english = new MessageTranslator($this->spanish(), 'form+intl-icu', 'en');

        $this->assertSame('Add row', $english->trans('Add row'));
        $this->assertSame('Agregar fila', $english->trans('Add row', [], null, 'es'));
        // Without a locale of its own, the one of the translator.
        $this->assertSame('Agregar fila', (new MessageTranslator($this->spanish(), 'form+intl-icu'))->trans('Add row'));
    }

    public function testAnExceptionKeepsItsDomain(): void
    {
        $exception = new TranslatableRuntimeException(['The value {value} is not valid.', 'value' => 'x']);

        $this->assertSame('El valor x no es válido.', $exception->trans(new MessageTranslator($this->spanish(), 'form+intl-icu')));
        $this->assertSame('The value x is not valid.', $exception->trans(new MessageTranslator(null, 'form+intl-icu')));
    }

    public function testAMessageInsideAParameterIsTranslatedToo(): void
    {
        $parameters = ['error' => new TranslatableRuntimeException(['The value {value} is not valid.', 'value' => 'x'])];

        $this->assertSame('No: El valor x no es válido.', (new MessageTranslator($this->spanish()))->trans('No: {error}', $parameters, 'errors+intl-icu'));
        $this->assertSame('No: The value x is not valid.', (new MessageTranslator())->trans('No: {error}', $parameters, 'errors+intl-icu'));
    }

    public function testItsLocaleIsItsOwnThenTheOneOfItsTranslatorThenEnglish(): void
    {
        $this->assertSame('fr', (new MessageTranslator($this->spanish(), null, 'fr'))->getLocale());
        $this->assertSame('es', (new MessageTranslator($this->spanish()))->getLocale());
        $this->assertSame('en', (new MessageTranslator())->getLocale());
    }
}
