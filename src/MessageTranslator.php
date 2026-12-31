<?php

declare(strict_types=1);

/**
 * Derafu: Translation - Translation Library with Exception Support.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\Translation;

use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The translator of the messages of a package, with or without a translator of
 * the application.
 *
 * With a translator, a message is translated by it; without one, a message is
 * its own text, with its parameters formatted by ICU. Either way a message is
 * translated as a `TranslatableMessage`: one that the catalogue does not have
 * is its own text too, and a message inside a parameter is translated as well.
 *
 * The domain and the locale that it is given are the ones of the messages that
 * do not say theirs. A message that says its domain (an exception translated
 * with it) keeps it.
 *
 * A package keeps one, so it never asks whether there is a translator:
 *
 *     $this->translator = new MessageTranslator($translator, 'form+intl-icu', $locale);
 *     $this->translator->trans('Remove {value}', ['value' => $value]);
 */
final class MessageTranslator implements TranslatorInterface
{
    /**
     * The locale when neither the message, nor this translator, nor the one of
     * the application say one.
     */
    private const string DEFAULT_LOCALE = 'en';

    /**
     * @param TranslatorInterface|null $translator The translator of the
     * application, or `null` for the messages as they are written.
     * @param string|null $domain The domain of the messages that do not say
     * theirs, or `null` for the default one (`messages`).
     * @param string|null $locale The locale of the messages that do not say
     * theirs, or `null` for the one of the translator.
     */
    public function __construct(
        private readonly ?TranslatorInterface $translator = null,
        private readonly ?string $domain = null,
        private readonly ?string $locale = null
    ) {
    }

    /**
     * Translates a message.
     *
     * @param string $id The message, in ICU MessageFormat.
     * @param array<string, mixed> $parameters The values of its placeholders.
     * @param string|null $domain Its domain, or `null` for the one of this
     * translator.
     * @param string|null $locale Its locale, or `null` for the one of this
     * translator.
     * @return string The translated message.
     */
    public function trans(
        string $id,
        array $parameters = [],
        ?string $domain = null,
        ?string $locale = null
    ): string {
        // The locale of the message is the one that the translator uses too.
        $message = new TranslatableMessage($id, $parameters, $domain ?? $this->domain, $locale ?? $this->locale);

        return $this->translator !== null
            ? $message->trans($this->translator)
            : (string) $message
        ;
    }

    /**
     * The locale of the messages that do not say theirs: the one of this
     * translator, the one of the translator of the application, or English.
     *
     * @return string
     */
    public function getLocale(): string
    {
        return $this->locale ?? $this->translator?->getLocale() ?? self::DEFAULT_LOCALE;
    }
}
