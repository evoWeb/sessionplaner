<?php

declare(strict_types=1);

/*
 * This file is part of the package evoweb/sessionplaner.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Evoweb\Sessionplaner\Event;

use Evoweb\Sessionplaner\Domain\Model\Session;
use Evoweb\Sessionplaner\Domain\Model\Speaker;

/**
 * Dispatched by the suggestion form after it built the session and its
 * speaker, before either is persisted.
 *
 * A listener adds what fields of its own collected: it reads them from the
 * form values and sets them on the session or the speaker. The speaker is an
 * existing record when one with the submitted email address was found, which
 * Speaker::_isNew() tells apart; whether a submission may change such a record
 * is the listener's decision.
 *
 * It is dispatched in SuggestFormFinisher::createSession(): a subclass that
 * overrides that method without calling the parent has to dispatch it itself.
 */
final readonly class BeforeSuggestionIsPersistedEvent
{
    /**
     * @param array<string, mixed> $formValues
     */
    public function __construct(
        public Session $session,
        public Speaker $speaker,
        public array $formValues,
    ) {}
}
