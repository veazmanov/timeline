<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A work cited in a timeline: its Chicago short form and full citation, edited in one place. */
class Source extends Model
{
    protected $fillable = ['short', 'full', 'cover_url', 'position'];

    /** Everything that can cite a source. */
    public const USERS = [Location::class, Quote::class, Letter::class, LifeEvent::class, Publication::class, ArchiveDocument::class, Image::class, Extract::class];

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** "Knobloch, *Nova Stereometria*" + "p. 17" → "Knobloch, *Nova Stereometria*, p. 17". */
    public function cite(?string $locator): string
    {
        return $this->short.(filled($locator) ? ', '.trim($locator) : '');
    }

    /** How many entries cite it. */
    public function uses(): int
    {
        return collect(self::USERS)->sum(fn ($class) => $class::where('source_id', $this->id)->count());
    }

    /** Point everything that cites this at another source instead. */
    public function mergeInto(Source $other): void
    {
        foreach (self::USERS as $class) {
            $class::where('source_id', $this->id)->update(['source_id' => $other->id]);
        }
        $updates = [];
        if (! $other->full && $this->full) {
            $updates['full'] = $this->full;
        }
        if (! $other->cover_url && $this->cover_url) {
            $updates['cover_url'] = $this->cover_url;
        }
        $updates && $other->update($updates);
        $this->delete();
    }

    /** Find a work by its short form (ignoring italics, case and punctuation), or add it. */
    public static function findOrAdd(Subject $subject, string $short, ?string $full = null): self
    {
        $key = self::key($short);
        $found = $subject->sources()->get()->first(fn ($s) => self::key($s->short) === $key);
        if ($found) {
            if (! $found->full && filled($full)) {
                $found->update(['full' => $full]);
            }

            return $found;
        }

        return $subject->sources()->create(['short' => trim($short), 'full' => filled($full) ? trim($full) : null,
            'position' => (int) self::where('subject_id', $subject->id)->max('position') + 1]);
    }

    /** Split free text into work and page: "KGW 17, no. 669" → ["KGW 17", "no. 669"]. */
    public static function split(string $text): array
    {
        $t = rtrim(trim($text), '. ');
        if (preg_match('/^(.*?)[,\s]\s*((?:pp?\.|nos?\.|nr\.|fols?\.|ff?\.|ch\.|vol\.|letter)\s*\S.*|\d[\d\s\-–,]*[a-z]?)$/iu', $t, $m) && trim($m[1], ' ,') !== '') {
            return [trim($m[1], ' ,'), trim($m[2])];
        }

        return [trim($text), null];
    }

    public static function key(string $short): string
    {
        return mb_strtolower(preg_replace('/\s+/', ' ', trim(str_replace('*', '', $short), ' .,')));
    }
}
