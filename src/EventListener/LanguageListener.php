<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;

/**
 * Uses the language chosen in this browser, see public/js/language.js. Bulgarian is the default.
 *
 * Runs before Symfony passes the locale of the request on to the translator.
 */
#[AsEventListener(priority: 20)]
final class LanguageListener
{
    public const LANGUAGES = ['bg', 'en'];

    public function __invoke(RequestEvent $event): void
    {
        $language = $event->getRequest()->cookies->get('language');
        if (in_array($language, self::LANGUAGES, true)) {
            $event->getRequest()->setLocale($language);
        }
    }
}
