<?php

declare(strict_types=1);

namespace App\Tests\E2E;

/** S'appuie sur les fixtures : plus de deux lots de 50 cartes dans le fil par défaut. */
final class InfiniteScrollTest extends E2ETestCase
{
    private const int LOT = 50;

    public function testScrollingLoadsTheNextLotsUntilTheEnd(): void
    {
        $this->logIn();
        $this->page->setViewportSize(1400, 900);
        $cards = $this->page->locator('[data-test="link-card"]');
        $this->expect($cards)->toHaveCount(self::LOT);
        $total = (int) $this->page->locator('[data-test="link-count"]')->innerText();
        self::assertGreaterThan(2 * self::LOT, $total, 'Fixtures à recharger (make db-reset) : moins de trois lots.');

        $this->page->locator('[data-test="feed-more"]')->scrollIntoViewIfNeeded();
        $this->expect($cards)->toHaveCount(2 * self::LOT);
        $this->assertColumnByColumn();

        // Une carte du deuxième lot se vote comme les autres ; son état est rendu pour pouvoir relancer le test.
        $like = $cards->nth(self::LOT + 10)->locator('[data-test="link-like"]');
        $pressed = $like->getAttribute('aria-pressed');
        $like->click();
        $this->expect($like)->toHaveAttribute('aria-pressed', 'true' === $pressed ? 'false' : 'true');
        $like->click();
        $this->expect($like)->toHaveAttribute('aria-pressed', (string) $pressed);

        for ($shown = 2 * self::LOT; $shown < $total; $shown += self::LOT) {
            $this->page->evaluate('() => window.scrollTo(0, document.body.scrollHeight)');
            $this->expect($cards)->toHaveCount(min($shown + self::LOT, $total));
        }
        $this->expect($this->page->locator('[data-test="feed-end"]'))->toHaveText('Vous avez tout vu');
        $this->expect($this->page->locator('[data-test="feed-more"]'))->toHaveCount(0);
        self::assertTrue($this->page->evaluate(<<<'JS'
            () => {
                const ids = [...document.querySelectorAll('[data-test="link-card"]')].map((card) => card.id);

                return new Set(ids).size === ids.length;
            }
            JS));
    }
}
