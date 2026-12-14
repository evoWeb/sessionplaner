<?php

declare(strict_types=1);

/*
 * This file is part of the package evoweb/sessionplaner.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Evoweb\Sessionplaner\Tests\Functional\Domain\Factory;

use Evoweb\Sessionplaner\Domain\Factory\SuggestFormFactory;
use Evoweb\Sessionplaner\Domain\Finisher\SuggestFormFinisher;
use Evoweb\Sessionplaner\Domain\Repository\TagRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface;
use TYPO3\CMS\Extbase\Validation\ValidatorResolver;
use TYPO3\CMS\Form\Domain\Configuration\ConfigurationService;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class SuggestFormFactoryTest extends FunctionalTestCase
{
    protected bool $initializeDatabase = false;

    /**
     * @return array<string, array{string, array<int, string>}>
     */
    public static function lengthOptionsDataProvider(): array
    {
        return [
            'configured minutes' => ['15,30,45', [15 => '15 Minutes', 30 => '30 Minutes', 45 => '45 Minutes']],
            'blanks around the commas' => [' 15 , 30 ', [15 => '15 Minutes', 30 => '30 Minutes']],
            'nothing configured keeps the former lengths' => ['', [45 => '45 Minutes', 90 => '90 Minutes']],
            'entries that are no number are dropped' => ['abc,30,0', [30 => '30 Minutes']],
            'only invalid entries keep the former lengths' => ['abc', [45 => '45 Minutes', 90 => '90 Minutes']],
        ];
    }

    /**
     * @param array<int, string> $expected
     */
    #[Test]
    #[DataProvider('lengthOptionsDataProvider')]
    public function lengthOptionsFollowTheConfiguredMinutes(string $minutesList, array $expected): void
    {
        self::assertSame($expected, $this->createFactory()->lengthOptions($minutesList));
    }

    private function createFactory(): object
    {
        return new class (
            $this->createMock(ConfigurationManagerInterface::class),
            $this->createMock(ConfigurationService::class),
            $this->createMock(ValidatorResolver::class),
            $this->createMock(TagRepository::class),
            $this->createMock(SuggestFormFinisher::class),
        ) extends SuggestFormFactory {
            /**
             * @return array<int, string>
             */
            public function lengthOptions(string $minutesList): array
            {
                return $this->getLengthOptions($minutesList);
            }
        };
    }
}
