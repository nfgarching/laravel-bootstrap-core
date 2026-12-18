<?php

namespace Nfgarching\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Nfgarching\Core\Datasets\DatasetContext;

/**
 * Ein Package braucht die Werte zu einem Kontext – für die Platzhalter
 * {{ namespace.feld }} eines Textes, einer Mail, eines Textbausteins.
 *
 * Die Packages wissen, DASS sie Daten brauchen, aber nicht, WOHER sie kommen:
 * die Models liegen in der Anwendung. Beantwortet wird das Event dort
 * (App\Listeners\ProvideDataset), indem sie `$dataset` füllt.
 *
 * Der einzige Rückweg für Werte. Aufgerufen über DatasetContext::dataset().
 * Bewusst nicht in der Queue: das Ergebnis wird im laufenden Request gebraucht.
 */
class DatasetRequested
{
    use Dispatchable;

    /**
     * Namespace => Feld => Wert, vom Listener gefüllt.
     *
     * @var array<string, array<string, mixed>>
     */
    public array $dataset = [];

    public function __construct(public readonly DatasetContext $context) {}
}
