<?php

namespace App\Tests;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Yaml\Yaml;

/**
 * The Bulgarian text is the translation key, so a text without English would quietly stay in Bulgarian.
 */
final class TranslationTest extends TestCase
{
    public function testEveryTextHasEnglish(): void
    {
        $english = $this->read('messages.en') + $this->read('validators.en');
        $files = (new Finder())->files()->in([$this->root() . '/src', $this->root() . '/templates'])
            ->name(['*.php', '*.twig'])->notPath('Command')->notName('InventorySearch.php');

        $missing = [];
        foreach ($files as $file) {
            $code = str_replace('Език / Language', '', $file->getContents());
            preg_match_all("/'([^'\n]*\p{Cyrillic}[^'\n]*)'/u", $code, $matches);
            foreach (array_diff($matches[1], array_keys($english)) as $text) {
                $missing[] = $file->getRelativePathname() . ': ' . $text;
            }
        }

        self::assertSame([], $missing);
    }

    public function testTemplatesHaveNoTextOutsideTranslations(): void
    {
        foreach ((new Finder())->files()->in($this->root() . '/templates')->name('*.twig') as $file) {
            $rest = preg_replace("/'[^'\n]*'\|trans/u", '', $file->getContents());
            // The names of the languages stay the same in every language.
            $rest = str_replace(['Език / Language', '>Български<'], '', $rest);

            self::assertDoesNotMatchRegularExpression('/\p{Cyrillic}/u', $rest, $file->getRelativePathname());
        }
    }

    public function testPlaceholdersAreKept(): void
    {
        foreach (['messages.en', 'validators.en'] as $catalogue) {
            foreach ($this->read($catalogue) as $bulgarian => $english) {
                if (!is_string($english)) {
                    continue;
                }

                self::assertSame($this->placeholders($bulgarian), $this->placeholders($english), $bulgarian);
            }
        }
    }

    public function testCountsExistInBothLanguages(): void
    {
        self::assertSame(
            array_keys($this->read('messages.bg')['count']),
            array_keys($this->read('messages.en')['count']),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function read(string $catalogue): array
    {
        return Yaml::parseFile($this->root() . '/translations/' . $catalogue . '.yaml');
    }

    /**
     * @return list<string>
     */
    private function placeholders(string $text): array
    {
        preg_match_all('/%\w+%|\{\{ \w+ \}\}/', $text, $matches);
        sort($matches[0]);

        return $matches[0];
    }

    private function root(): string
    {
        return dirname(__DIR__);
    }
}
