<?php

declare(strict_types=1);

namespace App\Tests\E2E;

/**
 * Grille de cartes du fil : chaque carte reste dans la colonne de sa position, sous la précédente de cette colonne.
 */
final class MasonryTest extends E2ETestCase
{
    public function testCardsKeepReadingOrderColumnByColumn(): void
    {
        $this->logIn();
        $this->page->setViewportSize(2000, 1100);
        $this->page->goto('/');
        $this->expect($this->page->locator('[data-test="link-card"]')->nth(12))->toBeVisible();
        $this->assertColumnByColumn();

        // En rétrécissant, les colonnes en trop disparaissent au lieu de rester en colonnes implicites
        $this->page->setViewportSize(1100, 1100);
        $this->page->waitForFunction('1100 === innerWidth');
        $this->assertColumnByColumn();
    }
}
