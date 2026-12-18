<?php

namespace Nfgarching\Core\Datasets;

use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;
use Nfgarching\Core\Events\DatasetContextExpanding;
use Nfgarching\Core\Events\DatasetRequested;

/**
 * Der Bezug einer Übergabe zwischen den Packages: auf welche Datensätze sich ein
 * Text, ein Gespräch, eine Mail oder ein Dokument bezieht – als Kürzel => ID,
 * z. B. ['akte' => 123, 'dokument' => 456].
 *
 * Chatbot, Textbot, Mailer und die Anwendung geben untereinander nur diesen
 * Kontext weiter, nie die Werte selbst und nie Klassennamen. Die Werte
 * (Rubrum, Anschrift …) baut allein die Anwendung, wenn sie per
 * {@see dataset()} danach gefragt wird; welche Datensätze aus einem anderen
 * folgen (Dokument → Akte), weiß ebenfalls nur sie ({@see expand()}).
 *
 * Die Kürzel sind dieselben Schlüssel, die der Mailer als `context` führt. Die
 * Zuordnung Kürzel => Klasse meldet die Anwendung beim Booten an
 * ({@see alias()}); damit lassen sich die in den Sessions gespeicherten
 * `model_type`/`model_id` (Klassenname) in einen Kontext übersetzen
 * ({@see fromModel()}).
 *
 * Unveränderlich: with()/merge()/fill() liefern einen neuen Kontext.
 *
 * Ablauf und Teilnehmer: docs/Datasets.md der Anwendung.
 *
 * @implements Arrayable<string, int|string>
 */
final class DatasetContext implements Arrayable, JsonSerializable
{
    /** @var array<string, class-string> Kürzel => Klasse, in Anmelde-Reihenfolge */
    private static array $aliases = [];

    /**
     * @param  array<string, int|string>  $refs
     */
    private function __construct(private readonly array $refs) {}

    // -------------------------------------------------------------------------
    // Kürzel
    // -------------------------------------------------------------------------

    /**
     * Meldet ein Kürzel an (z. B. 'akte' => App\Models\Akte). Die Reihenfolge
     * der Anmeldung bestimmt die Reihenfolge in toArray().
     *
     * @param  class-string  $class
     */
    public static function alias(string $alias, string $class): void
    {
        self::$aliases[$alias] = $class;
    }

    /** @return array<string, class-string> */
    public static function aliases(): array
    {
        return self::$aliases;
    }

    /** Kürzel zu einer Klasse, oder null wenn sie nicht angemeldet ist. */
    public static function aliasFor(?string $class): ?string
    {
        if ($class === null || $class === '') {
            return null;
        }

        $alias = array_search($class, self::$aliases, true);

        return $alias === false ? null : $alias;
    }

    /** @return class-string|null */
    public static function classFor(string $alias): ?string
    {
        return self::$aliases[$alias] ?? null;
    }

    // -------------------------------------------------------------------------
    // Erzeugen
    // -------------------------------------------------------------------------

    public static function empty(): self
    {
        return new self([]);
    }

    /**
     * Aus einem Kontext-Array, wie es der Mailer führt oder eine URL liefert.
     * Leere und nicht-skalare Werte fallen weg; Ziffernfolgen ohne führende
     * Null werden zu int (aus URLs kommen IDs als String).
     *
     * @param  array<mixed>|null  $refs
     */
    public static function fromArray(?array $refs): self
    {
        $clean = [];

        foreach ($refs ?? [] as $alias => $id) {
            if (! is_string($alias) || $alias === '' || ($id = self::normalizeId($id)) === null) {
                continue;
            }

            $clean[$alias] = $id;
        }

        return new self($clean);
    }

    /**
     * Aus der Verknüpfung einer Session (model_type/model_id). Eine Klasse ohne
     * angemeldetes Kürzel ergibt einen leeren Kontext.
     */
    public static function fromModel(?string $type, int|string|null $id): self
    {
        $alias = self::aliasFor($type);

        return $alias === null ? self::empty() : self::empty()->with($alias, $id);
    }

    // -------------------------------------------------------------------------
    // Verändern (liefert jeweils einen neuen Kontext)
    // -------------------------------------------------------------------------

    /** Setzt einen Bezug; eine leere ID lässt den Kontext unverändert. */
    public function with(string $alias, int|string|null $id): self
    {
        $id = self::normalizeId($id);

        if ($alias === '' || $id === null) {
            return $this;
        }

        return new self([...$this->refs, $alias => $id]);
    }

    /** Ohne diesen Bezug. */
    public function without(string $alias): self
    {
        $refs = $this->refs;
        unset($refs[$alias]);

        return new self($refs);
    }

    /**
     * Führt einen anderen Kontext ein; dessen Bezüge gewinnen.
     *
     * @param  self|array<mixed>  $other
     */
    public function merge(self|array $other): self
    {
        $other = $other instanceof self ? $other : self::fromArray($other);

        return new self([...$this->refs, ...$other->refs]);
    }

    /**
     * Ergänzt nur die Bezüge, die hier noch fehlen.
     *
     * @param  self|array<mixed>  $other
     */
    public function fill(self|array $other): self
    {
        $other = $other instanceof self ? $other : self::fromArray($other);

        return new self([...$other->refs, ...$this->refs]);
    }

    // -------------------------------------------------------------------------
    // Lesen
    // -------------------------------------------------------------------------

    public function get(string $alias): int|string|null
    {
        return $this->refs[$alias] ?? null;
    }

    public function has(string $alias): bool
    {
        return isset($this->refs[$alias]);
    }

    public function isEmpty(): bool
    {
        return $this->refs === [];
    }

    /**
     * Die Bezüge, angemeldete Kürzel in Anmelde-Reihenfolge vorn. Die
     * Reihenfolge ist fest, weil der Mailer den ersten Schlüssel als
     * Gruppierung der Entwürfe nimmt (SentMail::contextKey()).
     *
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        $sorted = [];

        foreach (array_keys(self::$aliases) as $alias) {
            if (isset($this->refs[$alias])) {
                $sorted[$alias] = $this->refs[$alias];
            }
        }

        return [...$sorted, ...array_diff_key($this->refs, $sorted)];
    }

    /** @return array<string, int|string> */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    // -------------------------------------------------------------------------
    // Fragen an die Anwendung
    // -------------------------------------------------------------------------

    /**
     * Ergänzt die Bezüge, die aus den vorhandenen folgen (z. B. die Akte eines
     * Dokuments). Vorhandene Bezüge bleiben unangetastet. Ohne Listener bleibt
     * der Kontext, wie er ist.
     */
    public function expand(): self
    {
        if ($this->isEmpty()) {
            return $this;
        }

        $event = new DatasetContextExpanding($this);
        event($event);

        return $this->fill($event->context);
    }

    /**
     * Die Werte zu diesem Kontext (Namespace => Feld => Wert), gebaut von der
     * Anwendung. Leer, wenn niemand antwortet oder der Kontext leer ist.
     *
     * @return array<string, array<string, mixed>>
     */
    public function dataset(): array
    {
        if ($this->isEmpty()) {
            return [];
        }

        $event = new DatasetRequested($this);
        event($event);

        return $event->dataset;
    }

    private static function normalizeId(mixed $id): int|string|null
    {
        if (is_int($id)) {
            return $id > 0 ? $id : null;
        }

        if (! is_string($id) || ($id = trim($id)) === '') {
            return null;
        }

        // '123' → 123, aber '00001' und '00185-nf' bleiben Strings.
        if (ctype_digit($id) && (string) (int) $id === $id) {
            return (int) $id > 0 ? (int) $id : null;
        }

        return $id;
    }
}
