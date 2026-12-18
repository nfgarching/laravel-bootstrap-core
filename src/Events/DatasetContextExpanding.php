<?php

namespace Nfgarching\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Nfgarching\Core\Datasets\DatasetContext;

/**
 * Ein Kontext wird um die Bezüge ergänzt, die aus den vorhandenen folgen –
 * etwa die Akte eines Dokuments, wenn ein Text zum Dokument als Mail rausgeht.
 *
 * Welche Bezüge zusammenhängen, weiß nur die Anwendung
 * (App\Listeners\ExpandDatasetContext); sie ersetzt `$context` durch den
 * ergänzten. DatasetContext::expand() übernimmt daraus nur fehlende Bezüge,
 * ein Listener kann vorhandene also nicht überschreiben.
 */
class DatasetContextExpanding
{
    use Dispatchable;

    public function __construct(public DatasetContext $context) {}
}
