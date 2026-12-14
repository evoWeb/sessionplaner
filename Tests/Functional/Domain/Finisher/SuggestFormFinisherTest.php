<?php

declare(strict_types=1);

/*
 * This file is part of the package evoweb/sessionplaner.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Evoweb\Sessionplaner\Tests\Functional\Domain\Finisher;

use Evoweb\Sessionplaner\Domain\Finisher\SuggestFormFinisher;
use Evoweb\Sessionplaner\Domain\Model\Speaker;
use Evoweb\Sessionplaner\Domain\Repository\SessionRepository;
use Evoweb\Sessionplaner\Domain\Repository\SpeakerRepository;
use Evoweb\Sessionplaner\Domain\Repository\TagRepository;
use Evoweb\Sessionplaner\Event\BeforeSuggestionIsPersistedEvent;
use Evoweb\Sessionplaner\Tests\Functional\Domain\Finisher\Fixtures\ExtendedSpeaker;
use PHPUnit\Framework\Attributes\Test;
use Psr\EventDispatcher\EventDispatcherInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface;
use TYPO3\CMS\Extbase\Persistence\PersistenceManagerInterface;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class SuggestFormFinisherTest extends FunctionalTestCase
{
    private const FORM_VALUES = [
        'fullname' => 'Jane Speaker',
        'email' => 'jane@example.org',
        'title' => 'Build together',
        'description' => 'A talk about contributing.',
        'length' => '30',
        'session_type' => '2',
        'company' => 'Example Inc.',
    ];

    protected bool $initializeDatabase = false;

    /**
     * @var list<object>
     */
    private array $dispatchedEvents = [];

    protected function tearDown(): void
    {
        unset($GLOBALS['TYPO3_CONF_VARS']['SYS']['Objects'][Speaker::class]);
        GeneralUtility::flushInternalRuntimeCaches();
        parent::tearDown();
    }

    #[Test]
    public function createSessionDispatchesTheSessionItsSpeakerAndTheFormValues(): void
    {
        $session = $this->createFinisher(null)->createSession(1, self::FORM_VALUES);

        self::assertCount(1, $this->dispatchedEvents);
        $event = $this->dispatchedEvents[0];
        self::assertInstanceOf(BeforeSuggestionIsPersistedEvent::class, $event);
        self::assertSame($session, $event->session);
        self::assertTrue($session->getSpeakers()->contains($event->speaker));
        self::assertSame('jane@example.org', $event->speaker->getEmail());
        self::assertSame(self::FORM_VALUES, $event->formValues);
    }

    #[Test]
    public function createSessionTakesTheSessionTypeFromTheForm(): void
    {
        $session = $this->createFinisher(null)->createSession(1, self::FORM_VALUES);

        self::assertSame(2, $session->getType());
    }

    #[Test]
    public function listenerChangesReachTheSessionBeforeItIsPersisted(): void
    {
        $finisher = $this->createFinisher(
            null,
            static function (BeforeSuggestionIsPersistedEvent $event): void {
                $event->speaker->setCompany((string)$event->formValues['company']);
            }
        );

        $session = $finisher->createSession(1, self::FORM_VALUES);

        $speaker = $session->getSpeakers()->current();
        self::assertInstanceOf(Speaker::class, $speaker);
        self::assertSame('Example Inc.', $speaker->getCompany());
    }

    #[Test]
    public function createSessionHandsTheExistingSpeakerToTheEvent(): void
    {
        $existingSpeaker = new Speaker();
        $existingSpeaker->setEmail('jane@example.org');

        $this->createFinisher($existingSpeaker)->createSession(1, self::FORM_VALUES);

        $event = $this->dispatchedEvents[0];
        self::assertInstanceOf(BeforeSuggestionIsPersistedEvent::class, $event);
        self::assertSame($existingSpeaker, $event->speaker);
    }

    #[Test]
    public function createSessionBuildsANewSpeakerThroughTheClassOverride(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['SYS']['Objects'][Speaker::class] = ['className' => ExtendedSpeaker::class];
        GeneralUtility::flushInternalRuntimeCaches();

        $session = $this->createFinisher(null)->createSession(1, self::FORM_VALUES);

        self::assertInstanceOf(ExtendedSpeaker::class, $session->getSpeakers()->current());
    }

    #[Test]
    public function createSessionWorksWithoutAnInjectedEventDispatcher(): void
    {
        $finisher = new SuggestFormFinisher(
            $this->createMock(ConfigurationManagerInterface::class),
            $this->createMock(SpeakerRepository::class),
            $this->createMock(SessionRepository::class),
            $this->createMock(TagRepository::class),
            $this->createMock(PersistenceManagerInterface::class),
        );

        $session = $finisher->createSession(1, self::FORM_VALUES);

        self::assertSame('Build together', $session->getTopic());
    }

    /**
     * @param ?callable(BeforeSuggestionIsPersistedEvent): void $listener
     */
    private function createFinisher(?Speaker $existingSpeaker, ?callable $listener = null): SuggestFormFinisher
    {
        $speakerRepository = $this->createMock(SpeakerRepository::class);
        $speakerRepository->method('findOneByEmailIncludeHidden')->willReturn($existingSpeaker);

        $eventDispatcher = $this->createMock(EventDispatcherInterface::class);
        $eventDispatcher->method('dispatch')->willReturnCallback(
            function (object $event) use ($listener): object {
                $this->dispatchedEvents[] = $event;
                if ($listener !== null && $event instanceof BeforeSuggestionIsPersistedEvent) {
                    $listener($event);
                }
                return $event;
            }
        );

        $finisher = new SuggestFormFinisher(
            $this->createMock(ConfigurationManagerInterface::class),
            $speakerRepository,
            $this->createMock(SessionRepository::class),
            $this->createMock(TagRepository::class),
            $this->createMock(PersistenceManagerInterface::class),
        );
        $finisher->injectEventDispatcher($eventDispatcher);
        return $finisher;
    }
}
