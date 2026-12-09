<?php

declare(strict_types=1);

namespace App\Tests\Controller;

final class FeedTest extends LinkWebTestCase
{
    public function testLatestLinkOpensTheFeedWithoutDaySeparation(): void
    {
        $client = $this->loggedClient();
        $url = 'https://example.com/' . uniqid('fil-');
        $this->submit($client, ['url' => $url, 'categories' => [$this->categoryId('Agents')]]);

        $crawler = $client->request('GET', '/');

        self::assertSelectorNotExists('[data-test="link-list"] section');
        self::assertSelectorExists(sprintf('%s [data-test="link-open"][title="Ouvrir %s"]', self::FIRST_CARD, $url));
        $total = (int) $crawler->filter('[data-test="link-count"]')->text();
        self::assertGreaterThanOrEqual(count($crawler->filter('[data-test="link-card"]')), $total);
    }

    public function testCategoryShowsFiftyLinksAndMoreToCome(): void
    {
        $client = $this->loggedClient();
        $categoryId = $this->createCategory('Lots ' . uniqid());
        $this->createLinks(51, uniqid('lot'), $categoryId);

        $client->request('GET', '/categories/' . $categoryId);

        self::assertSelectorCount(50, '[data-test="link-card"]');
        self::assertSelectorTextContains('[data-test="link-count"]', '51 liens');
        self::assertSelectorExists('[data-test="feed-more"]');
        self::assertSelectorNotExists('[data-test="feed-end"]');
        self::assertSelectorNotExists('[data-test="pager"]');
    }

    public function testFeedEndsWhenEverythingFitsInOneLot(): void
    {
        $client = $this->loggedClient();
        $marker = uniqid('lot');
        $this->createLinks(3, $marker, $this->categoryId('Agents'));

        $client->request('GET', '/', ['q' => $marker]);

        self::assertSelectorCount(3, '[data-test="link-card"]');
        self::assertSelectorTextSame('[data-test="feed-end"]', 'Vous avez tout vu');
        self::assertSelectorNotExists('[data-test="feed-more"]');
    }

    public function testAnOldPageAddressShowsTheFirstLinksWithItsFilters(): void
    {
        $client = $this->loggedClient();
        $marker = uniqid('lot');
        $newest = $this->createLinks(51, $marker, $this->categoryId('Agents'))[0] ?? self::fail('Lien absent.');

        foreach (['3', '0'] as $page) {
            $client->request('GET', '/', ['q' => $marker, 'page' => $page]);

            self::assertResponseIsSuccessful();
            self::assertSelectorCount(50, '[data-test="link-card"]');
            self::assertSelectorExists(sprintf('#link-card-%d', $newest));
            self::assertSelectorTextContains('[data-test="link-count"]', '51 liens');
        }
    }
}
