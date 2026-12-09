<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Entity\User;
use App\Enum\Type\LinkSort;
use App\Repository\LinkRepository;
use App\Repository\UserRepository;
use App\Service\LinkLiker;
use App\Tests\Controller\LinkWebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;
use Symfony\UX\LiveComponent\Test\TestLiveComponent;

/** Le fil charge ses cartes par lots de 50 : chaque lot recalcule la liste depuis le début, sans doublon ni trou. */
final class LinkListTest extends LinkWebTestCase
{
    use InteractsWithLiveComponents;

    public function testMoreAddsTheNextLotAfterTheFirstOne(): void
    {
        $marker = uniqid('lot');
        $component = $this->list(['q' => $marker]);
        $ids = $this->createLinks(51, $marker, $this->categoryId('Agents'));

        $first = $component->render()->crawler();
        self::assertSame(array_slice($ids, offset: 0, length: 50), $this->cardIds($first));
        self::assertCount(1, $first->filter('[data-test="feed-more"]'));

        $next = $component->call('more')->render()->crawler();
        self::assertSame($ids, $this->cardIds($next));
        self::assertSame('Vous avez tout vu', $next->filter('[data-test="feed-end"]')->text());
        self::assertCount(0, $next->filter('[data-test="feed-more"]'));
    }

    public function testAVoteBetweenTwoLotsNeitherDuplicatesNorLosesACard(): void
    {
        $marker = uniqid('lot');
        $component = $this->list(['q' => $marker, 'sort' => LinkSort::Liked]);
        $ids = $this->createLinks(51, $marker, $this->categoryId('Agents'));
        self::assertSame(array_slice($ids, offset: 0, length: 50), $this->cardIds($component->render()->crawler()));

        // Le plus ancien, encore hors du premier lot, passe en tête.
        $oldest = $ids[50] ?? self::fail('Lien absent.');
        $link = $this->service(LinkRepository::class)->find($oldest) ?? self::fail('Lien absent.');
        $this->service(LinkLiker::class)->like($link, $this->member('karim@example.com'));

        $cards = $this->cardIds($component->call('more')->render()->crawler());
        self::assertSame([$oldest, ...array_slice($ids, offset: 0, length: 50)], $cards);
    }

    public function testANewSearchStartsAgainFromTheFirstLot(): void
    {
        $marker = uniqid('lot');
        $component = $this->list(['q' => $marker]);
        $this->createLinks(51, $marker, $this->categoryId('Agents'));
        self::assertCount(51, $this->cardIds($component->call('more')->render()->crawler()));

        $crawler = $component
            ->set('q', $marker . ' ')
            ->render()
            ->crawler();

        self::assertCount(50, $this->cardIds($crawler));
        self::assertCount(1, $crawler->filter('[data-test="feed-more"]'));
    }

    /** @param array<string, mixed> $props */
    private function list(array $props): TestLiveComponent
    {
        return $this->createLiveComponent('LinkList', $props, self::createClient())->actingAs($this->member(
            'admin@example.com',
        ));
    }

    /** @return list<int> */
    private function cardIds(Crawler $crawler): array
    {
        return $crawler
            ->filter('[data-test="link-card"]')
            ->each(static fn(Crawler $card): int => (int) substr(
                (string) $card->attr('id'),
                offset: \strlen('link-card-'),
            ));
    }

    private function member(string $email): User
    {
        return $this->service(UserRepository::class)->findOneByEmail($email) ?? self::fail('Compte absent.');
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function service(string $class): object
    {
        $service = self::getContainer()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }
}
