<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Ai;

use App\Domain\Blueprint\Exceptions\BlueprintGenerationException;
use App\Support\Ai\AiBlueprintResponseParser;
use Tests\TestCase;

final class AiBlueprintResponseParserTest extends TestCase
{
    public function test_parses_raw_json(): void
    {
        $parser = new AiBlueprintResponseParser;

        $result = $parser->parse($this->sampleBlueprintAiResponse());

        $this->assertCount(8, $result['systems']);
        $this->assertSame('routing', $result['systems'][0]['slug']);
    }

    public function test_parses_json_inside_markdown_fence(): void
    {
        $parser = new AiBlueprintResponseParser;
        $json = $this->sampleBlueprintAiResponse();

        $result = $parser->parse("```json\n{$json}\n```");

        $this->assertCount(8, $result['systems']);
    }

    public function test_throws_when_systems_missing(): void
    {
        $parser = new AiBlueprintResponseParser;

        $this->expectException(BlueprintGenerationException::class);

        $parser->parse('{"invalid": true}');
    }
}
