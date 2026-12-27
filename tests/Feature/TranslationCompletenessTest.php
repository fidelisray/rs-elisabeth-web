<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class TranslationCompletenessTest extends TestCase
{
    public function test_every_text_in_the_source_code_is_translated_in_both_languages(): void
    {
        $indonesian = File::json(lang_path('id.json'));
        $english = File::json(lang_path('en.json'));

        $this->assertSame(array_keys($indonesian), array_keys($english));

        $missing = [];
        foreach ([app_path(), resource_path('views'), base_path('routes')] as $directory) {
            foreach (File::allFiles($directory) as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }

                $source = (string) preg_replace('/\{\{--.*?--\}\}/s', '', $file->getContents());
                preg_match_all('/(?:__|safeTrans)\(\s*(\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*")\s*[,)]/s', $source, $matches);

                foreach ($matches[1] as $literal) {
                    $key = stripslashes(substr($literal, 1, -1));
                    if (! isset($english[$key])) {
                        $missing[$key] = $file->getRelativePathname();
                    }
                }
            }
        }

        $this->assertSame([], $missing);
    }
}
