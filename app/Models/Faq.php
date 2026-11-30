<?php

namespace App\Models;

use Database\Factories\FaqFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Spatie\Translatable\HasTranslations;

/**
 * @property int $id
 * @property string $question
 * @property string $answer
 * @property bool $is_active
 * @property int $sort_order
 */
class Faq extends Model
{
    /** @use HasFactory<FaqFactory> */
    use HasFactory;

    use HasTranslations;

    /** @var list<string> */
    public array $translatable = ['question', 'answer'];

    protected $fillable = ['question', 'answer', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * The answer for the website: plain text with Markdown links ("[storno podmienky](/storno-podmienky)")
     * and line breaks. Any HTML typed in the admin is escaped, unsafe links (javascript: …) are dropped.
     */
    public function answerHtml(): HtmlString
    {
        $html = Str::inlineMarkdown($this->answer, ['html_input' => 'escape', 'allow_unsafe_links' => false]);

        return new HtmlString(nl2br(trim($html)));
    }

    /**
     * The answer as plain text (structured data): the link texts stay, the addresses are dropped.
     */
    public function answerText(): string
    {
        return trim(html_entity_decode(strip_tags($this->answerHtml()->toHtml()), ENT_QUOTES | ENT_HTML5));
    }
}
