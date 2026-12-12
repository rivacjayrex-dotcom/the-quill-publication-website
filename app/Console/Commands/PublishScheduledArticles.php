<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\EditorialActivity;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PublishScheduledArticles extends Command
{
    protected $signature = 'articles:publish-scheduled';

    protected $description = 'Publish scheduled articles whose release time has arrived';

    public function handle(): int
    {
        $published = 0;

        Article::query()
            ->where('status', 'scheduled')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($articles) use (&$published): void {
                foreach ($articles as $article) {
                    DB::transaction(function () use ($article, &$published): void {
                        $article->status = 'published';
                        $article->save();

                        EditorialActivity::create([
                            'action' => 'auto_published',
                            'article_id' => $article->id,
                            'article_title' => $article->title,
                        ]);
                        $published++;
                    });
                }
            });

        $this->info(sprintf(
            'Published %d scheduled %s.',
            $published,
            $published === 1 ? 'article' : 'articles'
        ));

        return self::SUCCESS;
    }
}
