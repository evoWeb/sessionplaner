.. include:: /Includes.rst.txt

..  _tutorial:

========
Tutorial
========

Preparation for planing
=======================

To be able to plan sessions you need to add the following:

* a folder for the planing data
* for each day of the event you need to add a "Session Planer Day"
    - the days need to get "Slots" added to it for each slot that is available on that day
* for each room in which you are having sessions a "Session Planer Room"
    - add the "Days" to the room on which that room is available
    - the rooms need to get "Slots" added to it for each slot that is available in that room
* edit each day and add the rooms that are available on that day
* in the "Session Planer" module, you should now have a grid comparable the screenshot

.. figure:: ../Images/sessionplaner-backend.png
   :alt: Example of the backend module of the sessionplaner

Configuring the frontend
========================

For the frontend you need at least one page with a plugin of type "Sessionplaner: Sessionplan".

For more complex needs you need to play with the other modules:

* "Sessionplaner: Session"
* "Sessionplaner: Tag"
* "Sessionplaner: Speakers"
* "Sessionplaner: Suggest Sessions"

Each plugin comes with it's own settings as plugin options and do not need to be configured in TypoScript.

TypoScript is only needed to override the templates, partials or layouts. These can be configured with constants:

* `plugin.tx_sessionplaner.view.templateRootPath`
* `plugin.tx_sessionplaner.view.partialRootPath`
* `plugin.tx_sessionplaner.view.layoutRootPath`

There is one exemption from this and that is the "Suggest Sessions" plugin. The form for that is configured
within the `plugin.tx_sessionplaner.settings.suggest` key. Take a deeper look into
Configuration/Sets/Sessionplaner/setup.typoscript

Session lengths
---------------

The form offers 45 and 90 minutes. Set other lengths as comma-separated minutes:

..  code-block:: typoscript

    plugin.tx_sessionplaner.settings.suggest.fields.length.options = 15,30,45

The backend offers the lengths the TCA column `length` of
`tx_sessionplaner_domain_model_session` lists, so add an item there for every
length beyond 45 and 90.

Storing fields of your own
--------------------------

Fields your project adds to the form, for example in a listener to the EXT:form
event `AfterFormIsBuiltEvent`, reach the session and the speaker through the
event `\Evoweb\Sessionplaner\Event\BeforeSuggestionIsPersistedEvent`. The
form dispatches it after it built both and before it persists them:

..  code-block:: php

    use Evoweb\Sessionplaner\Event\BeforeSuggestionIsPersistedEvent;
    use TYPO3\CMS\Core\Attribute\AsEventListener;

    final class StoreSpeakerCompany
    {
        #[AsEventListener]
        public function __invoke(BeforeSuggestionIsPersistedEvent $event): void
        {
            if ($event->speaker->_isNew()) {
                $event->speaker->setCompany((string)($event->formValues['company'] ?? ''));
            }
        }
    }

The speaker is an existing record when one with the submitted email address
exists. Anybody who knows that address can submit, so decide in the listener
whether a submission may change such a record.

Session and speaker are created with `GeneralUtility::makeInstance()`, so a
class override of either model applies to suggestions too. Extbase stores an
object in the table of its own class, though: map the override to the
sessionplaner table in the project's
`Configuration/Extbase/Persistence/Classes.php`, or it is written to a table
named after the override.

.. code-block:: php

    return [
        \Vendor\Project\Domain\Model\Speaker::class => [
            'tableName' => 'tx_sessionplaner_domain_model_speaker',
        ],
    ];
